<?php

namespace App\Http\Controllers;

use App\Mail\NewUserWelcomeMail;
use App\Models\ClassModel;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use ZipArchive;

class UserImportController extends Controller
{
    private const HEADERS = [
        'admin' => [
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
            'profile_photo',
        ],
        'teacher' => [
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
            'profile_photo',
        ],
        'student' => [
            'name',
            'email',
            'phone',
            'symbol_number',
            'password',
            'password_confirmation',
            'profile_photo',
        ],
    ];

    private const ALLOWED_EXTENSIONS = ['csv', 'txt', 'xlsx', 'xls'];

    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function index()
    {
        $columns = Schema::getColumnListing('faculty');

        $nameColumn = collect(['name', 'faculty_name', 'title'])
            ->first(fn ($column) => in_array($column, $columns, true));

        $faculties = DB::table('faculty')
            ->select(['id', ...($nameColumn ? [$nameColumn] : [])])
            ->orderBy($nameColumn ?: 'id')
            ->get()
            ->map(fn ($faculty) => [
                'id' => $faculty->id,
                'name' => $nameColumn
                    ? $faculty->{$nameColumn}
                    : 'Faculty #' . $faculty->id,
            ]);

        session()->forget('user_import_form');

        return view('admin.users.import', compact('faculties'));
    }

    public function semesters(Request $request)
    {
        $request->validate([
            'faculty_id' => ['required', 'integer', 'exists:faculty,id'],
        ]);

        $semesters = ClassModel::where('faculty_id', $request->integer('faculty_id'))
            ->where('status', 0)
            ->distinct()
            ->orderBy('semester')
            ->pluck('semester')
            ->values();

        return response()->json($semesters);
    }

    public function template(string $role)
    {
        abort_unless(isset(self::HEADERS[$role]), 404);

        $filename = $role . '-users-template.csv';
        $headers = self::HEADERS[$role];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'role' => ['required', Rule::in(array_keys(self::HEADERS))],
            'csv_file' => [
                'required',
                'file',
                'mimes:csv,txt,xlsx,xls',
                'max:5120',
            ],
            'profile_photos_zip' => [
                'nullable',
                'file',
                'max:20480',
            ],
        ], [
            'csv_file.mimes' => 'Please upload a CSV, XLSX, or XLS file.',
            'csv_file.max' => 'The spreadsheet must not exceed 5 MB.',
            'profile_photos_zip.max' => 'The profile photo ZIP must not exceed 20 MB.',
        ]);

        $role = $request->input('role');

        if ($request->hasFile('profile_photos_zip')) {
            $zipExtension = strtolower(
                $request->file('profile_photos_zip')->getClientOriginalExtension()
            );

            if ($zipExtension !== 'zip') {
                return back()
                    ->withErrors([
                        'profile_photos_zip' => 'Please upload a ZIP file for profile photos.',
                    ])
                    ->withInput();
            }
        }

        if ($role === 'student') {
            $request->validate([
                'faculty_id' => ['required', 'integer', 'exists:faculty,id'],
                'semester' => ['required', 'integer', 'min:1', 'max:8'],
                'enrolled_year' => [
                    'required',
                    'integer',
                    'between:2000,' . date('Y'),
                ],
            ]);

            $classExists = ClassModel::where('faculty_id', $request->integer('faculty_id'))
                ->where('semester', $request->integer('semester'))
                ->where('status', 0)
                ->exists();

            if (! $classExists) {
                return back()
                    ->withErrors([
                        'semester' => 'No active class exists for the selected faculty and semester.',
                    ])
                    ->withInput();
            }
        }

        $extension = strtolower(
            $request->file('csv_file')->getClientOriginalExtension()
        );

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return back()
                ->withErrors([
                    'csv_file' => 'Unsupported file type. Upload CSV, XLSX, or XLS.',
                ])
                ->withInput();
        }

        $directory = storage_path('app/private/user-imports');

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            return back()
                ->withErrors([
                    'csv_file' => 'Unable to create the temporary import directory.',
                ])
                ->withInput();
        }

        $this->clearPreviousFile();

        $filename = Str::uuid() . '.' . $extension;

        $request->file('csv_file')->move($directory, $filename);

        $relativePath = 'user-imports/' . $filename;
        $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;

        $parsed = $this->readImportFile($absolutePath, self::HEADERS[$role]);

        if ($parsed['fatal']) {
            @unlink($absolutePath);

            return back()
                ->withErrors(['csv_file' => $parsed['fatal']])
                ->withInput();
        }

        $photoResult = [
            'fatal' => null,
            'directory' => null,
            'photos' => [],
            'duplicates' => [],
        ];

        if ($request->hasFile('profile_photos_zip')) {
            $photoResult = $this->extractProfilePhotos(
                $request->file('profile_photos_zip')
            );

            if ($photoResult['fatal']) {
                @unlink($absolutePath);

                return back()
                    ->withErrors([
                        'profile_photos_zip' => $photoResult['fatal'],
                    ])
                    ->withInput();
            }
        }

        $selectedAcademic = null;

        if ($role === 'student') {
            $faculty = Faculty::findOrFail($request->integer('faculty_id'));

            $selectedAcademic = [
                'faculty_id' => (int) $faculty->id,
                'faculty_name' => $faculty->name,
                'semester' => $request->integer('semester'),
                'enrolled_year' => $request->integer('enrolled_year'),
            ];
        }

        $errors = $this->validateRows(
            $role,
            $parsed['rows'],
            $selectedAcademic,
            $photoResult['photos'],
            $photoResult['duplicates'],
            $photoResult['directory']
        );

        session([
            'user_import_path' => $relativePath,
            'user_import_role' => $role,
            'user_import_errors' => $errors,
            'user_import_row_count' => count($parsed['rows']),
            'user_import_academic' => $selectedAcademic,
            'user_import_rows' => $parsed['rows'],
            'user_import_photo_directory' => $photoResult['directory'],
            'user_import_photos' => $photoResult['photos'],
            'user_import_photo_duplicates' => $photoResult['duplicates'],
        ]);

        return view('admin.users.import-preview', [
            'role' => $role,
            'rows' => $parsed['rows'],
            'errors' => $errors,
            'rowCount' => count($parsed['rows']),
            'validCount' => max(0, count($parsed['rows']) - count($errors)),
            'headers' => self::HEADERS[$role],
            'selectedAcademic' => $selectedAcademic,
            'photoCount' => count($photoResult['photos']),
            'hasPhotoZip' => $request->hasFile('profile_photos_zip'),
        ]);
    }

    public function returnToUpload()
    {
        $defaults = $this->importFormInput();

        $this->clearPreviousFile();

        return redirect()
            ->route('admin.users.import')
            ->withInput($defaults)
            ->with(
                'info',
                'Your selected account type and student placement have been kept. Upload the corrected spreadsheet and optional photo ZIP again.'
            );
    }

    public function downloadErrors()
    {
        $errors = session('user_import_errors', []);
        $rows = collect(session('user_import_rows', []))->keyBy('_csv_row');

        abort_if(empty($errors), 404);

        return response()->streamDownload(function () use ($errors, $rows) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['File Row', 'Name', 'Email', 'Field', 'Problem']);

            foreach ($errors as $rowNumber => $fields) {
                $row = $rows->get($rowNumber, []);

                foreach ($fields as $field => $messages) {
                    foreach ($messages as $message) {
                        fputcsv($out, [
                            $rowNumber,
                            $row['name'] ?? '',
                            $row['email'] ?? '',
                            $field,
                            $message,
                        ]);
                    }
                }
            }

            fclose($out);
        }, 'user-import-errors.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function confirm(Request $request)
    {
        $role = session('user_import_role');
        $relativePath = session('user_import_path');

        abort_unless(
            $role && isset(self::HEADERS[$role]) && $relativePath,
            419
        );

        $absolutePath = storage_path('app/private/' . $relativePath);

        abort_unless(is_file($absolutePath), 419);

        $photoDirectory = session('user_import_photo_directory');
        $photos = session('user_import_photos', []);
        $photoDuplicates = session('user_import_photo_duplicates', []);

        $parsed = $this->readImportFile(
            $absolutePath,
            self::HEADERS[$role]
        );

        if ($parsed['fatal']) {
            return redirect()
                ->route('admin.users.import')
                ->withErrors(['csv_file' => $parsed['fatal']])
                ->withInput($this->importFormInput($role));
        }

        $selectedAcademic = session('user_import_academic');

        if ($role === 'student') {
            $validAcademicPlacement = is_array($selectedAcademic)
                && isset($selectedAcademic['enrolled_year'])
                && (int) $selectedAcademic['enrolled_year'] >= 2000
                && (int) $selectedAcademic['enrolled_year'] <= (int) date('Y')
                && ClassModel::where(
                    'faculty_id',
                    (int) ($selectedAcademic['faculty_id'] ?? 0)
                )
                    ->where(
                        'semester',
                        (int) ($selectedAcademic['semester'] ?? 0)
                    )
                    ->where('status', 0)
                    ->exists();

            if (! $validAcademicPlacement) {
                return redirect()
                    ->route('admin.users.import')
                    ->withErrors([
                        'semester' => 'The selected student placement or enrolled year is no longer valid. Please select them again.',
                    ])
                    ->withInput($this->importFormInput($role));
            }
        }

        $errors = $this->validateRows(
            $role,
            $parsed['rows'],
            $selectedAcademic,
            $photos,
            $photoDuplicates,
            $photoDirectory
        );

        if ($errors) {
            session(['user_import_errors' => $errors]);

            return redirect()
                ->route('admin.users.import')
                ->withErrors([
                    'csv_file' => 'The spreadsheet or photo ZIP data has changed or is no longer valid. Please upload them again and correct the errors.',
                ])
                ->withInput($this->importFormInput($role));
        }

        $profileDirectory = public_path('uploads/profile');

        if (! is_dir($profileDirectory) &&
            ! mkdir($profileDirectory, 0755, true) &&
            ! is_dir($profileDirectory)) {
            return redirect()
                ->route('admin.users.import')
                ->withErrors([
                    'csv_file' => 'Unable to create the profile photo storage directory.',
                ])
                ->withInput($this->importFormInput($role));
        }

        $savedPhotoFiles = [];
        $photoAssignments = [];

        try {
            foreach ($parsed['rows'] as $row) {
                $photoName = trim($row['profile_photo'] ?? '');

                if ($photoName === '') {
                    continue;
                }

                $photo = $photos[$photoName] ?? null;

                if (! $photo) {
                    throw new \RuntimeException(
                        "Profile photo {$photoName} is no longer available."
                    );
                }

                $sourcePath = $photoDirectory
                    . DIRECTORY_SEPARATOR
                    . $photo['stored_name'];

                if (! is_file($sourcePath)) {
                    throw new \RuntimeException(
                        "Profile photo {$photoName} is missing from temporary storage."
                    );
                }

                $newFilename = Str::uuid() . '.' . $photo['extension'];
                $destinationPath = $profileDirectory
                    . DIRECTORY_SEPARATOR
                    . $newFilename;

                if (! copy($sourcePath, $destinationPath)) {
                    throw new \RuntimeException(
                        "Unable to save profile photo {$photoName}."
                    );
                }

                $savedPhotoFiles[] = $destinationPath;
                $photoAssignments[$row['_csv_row']] = $newFilename;
            }

            $createdUsers = DB::transaction(function () use (
                $role,
                $parsed,
                $selectedAcademic,
                $photoAssignments
            ) {
                $created = [];

                $studentClass = null;

                if ($role === 'student') {
                    $studentClass = ClassModel::where(
                        'faculty_id',
                        (int) $selectedAcademic['faculty_id']
                    )
                        ->where(
                            'semester',
                            (int) $selectedAcademic['semester']
                        )
                        ->where('status', 0)
                        ->firstOrFail();
                }

                foreach ($parsed['rows'] as $row) {
                    $user = new User();

                    $user->name = trim($row['name']);
                    $user->email = trim($row['email']);
                    $user->phone_number = trim($row['phone']);
                    $user->password = Hash::make($row['password']);
                    $user->role = $role;
                    $user->status = User::STATUS_ACTIVE;

                    if (isset($photoAssignments[$row['_csv_row']])) {
                        $user->photo = $photoAssignments[$row['_csv_row']];
                    }

                    if ($role === 'student') {
                        $user->symbol_number = trim($row['symbol_number']);
                        $user->enrolled_year = (int) $selectedAcademic['enrolled_year'];
                        $user->class_id = $studentClass->id;
                    }

                    $user->save();

                    $created[] = [
                        'user' => $user,
                        'password' => $row['password'],
                    ];
                }

                return $created;
            });
        } catch (\Throwable $exception) {
            foreach ($savedPhotoFiles as $photoFile) {
                if (is_file($photoFile)) {
                    @unlink($photoFile);
                }
            }

            Log::error('Bulk user import failed.', [
                'role' => $role,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('admin.users.import')
                ->withErrors([
                    'csv_file' => 'The import could not be completed. No accounts were imported. Please check the data and try again.',
                ])
                ->withInput($this->importFormInput($role));
        }

        foreach ($createdUsers as $created) {
            try {
                Mail::to($created['user']->email)->send(
                    new NewUserWelcomeMail(
                        $created['user'],
                        $created['password']
                    )
                );
            } catch (\Throwable $exception) {
                Log::warning('Bulk user welcome email failed.', [
                    'user_id' => $created['user']->id,
                    'role' => $role,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $count = count($createdUsers);

        $this->clearPreviousFile();

        return redirect()
            ->route(match ($role) {
                'admin' => 'admin.list',
                'teacher' => 'teacher.list',
                default => 'student.list',
            })
            ->with(
                'success',
                "{$count} {$role} account(s) imported successfully."
            );
    }

    private function readImportFile(string $path, array $expectedHeaders): array
    {
        try {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (in_array($extension, ['csv', 'txt'], true)) {
                $reader = new Csv();
                $reader->setDelimiter(',');
                $reader->setEnclosure('"');
                $reader->setInputEncoding('UTF-8');
            } else {
                $reader = IOFactory::createReaderForFile($path);
            }

            $reader->setReadDataOnly(true);

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $data = $sheet->toArray(null, true, true, false);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if (empty($data) || ! isset($data[0])) {
                return [
                    'fatal' => 'The uploaded file is empty.',
                    'rows' => [],
                ];
            }

            $headers = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                $data[0]
            );

            if (isset($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }

            while ($headers && end($headers) === '') {
                array_pop($headers);
            }

            if ($headers !== $expectedHeaders) {
                return [
                    'fatal' => 'The file columns do not match the selected role template. Download the correct template and do not rename, remove, or reorder its columns.',
                    'rows' => [],
                ];
            }

            $rows = [];

            foreach ($data as $rowIndex => $values) {
                if ($rowIndex === 0) {
                    continue;
                }

                $values = array_slice($values, 0, count($headers));
                $values = array_pad($values, count($headers), '');

                $hasContent = collect($values)->contains(
                    fn ($value) => trim((string) ($value ?? '')) !== ''
                );

                if (! $hasContent) {
                    continue;
                }

                $row = [];

                foreach ($headers as $index => $header) {
                    $cell = (string) ($values[$index] ?? '');

                    $row[$header] = in_array(
                        $header,
                        ['password', 'password_confirmation'],
                        true
                    )
                        ? $cell
                        : trim($cell);
                }

                $row['_csv_row'] = $rowIndex + 1;

                $rows[] = $row;
            }

            if (! $rows) {
                return [
                    'fatal' => 'The file contains headings but no user records.',
                    'rows' => [],
                ];
            }

            return [
                'fatal' => null,
                'rows' => $rows,
            ];
        } catch (\Throwable $exception) {
            Log::warning('User import file could not be read.', [
                'file' => basename($path),
                'message' => $exception->getMessage(),
            ]);

            return [
                'fatal' => 'Unable to read this file. Make sure it is a valid CSV, XLSX, or XLS spreadsheet and try again.',
                'rows' => [],
            ];
        }
    }

    private function validateRows(
        string $role,
        array $rows,
        ?array $selectedAcademic = null,
        array $photos = [],
        array $photoDuplicates = [],
        ?string $photoDirectory = null
    ): array {
        $errors = [];

        $seen = [
            'email' => [],
            'phone' => [],
            'symbol_number' => [],
        ];

        foreach ($rows as $row) {
            $line = $row['_csv_row'];
            $data = $row;

            $rules = [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'same:password_confirmation',
                ],
                'password_confirmation' => ['required', 'string'],
                'phone' => [
                    'required',
                    'regex:/^(97|98)[0-9]{8}$/',
                    'unique:users,phone_number',
                ],
            ];

            if ($role === 'student') {
                $rules['symbol_number'] = [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('users', 'symbol_number')
                        ->where(fn ($query) => $query->where('role', 'student')),
                ];
            }

            $validator = Validator::make($data, $rules, [
                'password.same' => 'Password and confirm password do not match.',
                'phone.regex' => 'Phone must be a valid 10-digit Nepali mobile number beginning with 97 or 98.',
                'email.unique' => 'This email address is already registered.',
                'phone.unique' => 'This phone number is already registered.',
                'symbol_number.unique' => 'This symbol number is already registered for a student.',
            ]);

            if ($validator->fails()) {
                $errors[$line] = $validator->errors()->toArray();
            }

            $photoName = trim($row['profile_photo'] ?? '');

            if ($photoName !== '') {
                if (
                    basename($photoName) !== $photoName ||
                    str_contains($photoName, '/') ||
                    str_contains($photoName, '\\')
                ) {
                    $errors[$line]['profile_photo'][] =
                        'Enter only the image filename, not a folder path.';
                } elseif (in_array($photoName, $photoDuplicates, true)) {
                    $errors[$line]['profile_photo'][] =
                        'This filename appears more than once in the ZIP. Rename the duplicate images and try again.';
                } elseif (! isset($photos[$photoName])) {
                    $errors[$line]['profile_photo'][] =
                        $photoDirectory
                            ? 'This image was not found in the uploaded ZIP, or it is not a supported valid image.'
                            : 'You entered a profile photo filename but did not upload a profile photo ZIP.';
                } else {
                    $photoPath = $photoDirectory
                        ? $photoDirectory . DIRECTORY_SEPARATOR . $photos[$photoName]['stored_name']
                        : null;

                    if (! $photoPath || ! is_file($photoPath)) {
                        $errors[$line]['profile_photo'][] =
                            'The selected profile photo is no longer available. Upload the ZIP again.';
                    }
                }
            }

            foreach (['email', 'phone'] as $field) {
                $value = strtolower(trim($row[$field] ?? ''));

                if ($value === '') {
                    continue;
                }

                if (isset($seen[$field][$value])) {
                    $errors[$line][$field][] =
                        "Duplicate {$field} also appears in file row {$seen[$field][$value]}.";
                } else {
                    $seen[$field][$value] = $line;
                }
            }

            if ($role === 'student') {
                $value = strtolower(trim($row['symbol_number'] ?? ''));

                if ($value !== '') {
                    if (isset($seen['symbol_number'][$value])) {
                        $errors[$line]['symbol_number'][] =
                            "Duplicate symbol number also appears in file row {$seen['symbol_number'][$value]}.";
                    } else {
                        $seen['symbol_number'][$value] = $line;
                    }
                }
            }
        }

        foreach ($errors as &$fields) {
            foreach ($fields as &$messages) {
                $messages = array_values(array_unique($messages));
            }
        }

        unset($fields, $messages);

        return $errors;
    }

    /**
     * Extract supported images from a ZIP, including nested folders.
     *
     * Example supported structure:
     *
     * profile-photos.zip
     * ├── profile-photos/
     * │   └── pp.jpg
     * └── __MACOSX/
     *     └── profile-photos/
     *         └── ._pp.jpg
     *
     * The real image is matched using its filename (pp.jpg).
     * macOS metadata files and directories are ignored.
     */
    private function extractProfilePhotos($zipFile): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [
                'fatal' => 'The PHP ZIP extension is not enabled on this server.',
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        if (! $zipFile || ! $zipFile->isValid()) {
            return [
                'fatal' => 'The uploaded profile photo ZIP is invalid.',
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        if ($zipFile->getSize() > 20 * 1024 * 1024) {
            return [
                'fatal' => 'The profile photo ZIP must not exceed 20 MB.',
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        $directory = storage_path(
            'app/private/user-imports/photos-' . Str::uuid()
        );

        if (! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            return [
                'fatal' => 'Unable to create temporary photo storage.',
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        $archive = new ZipArchive();

        if ($archive->open($zipFile->getRealPath()) !== true) {
            $this->deleteDirectory($directory);

            return [
                'fatal' => 'The uploaded ZIP is corrupted or cannot be opened.',
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        $photos = [];
        $duplicates = [];
        $totalUncompressedSize = 0;
        $imageCount = 0;

        try {
            if ($archive->numFiles > 1000) {
                throw new \RuntimeException(
                    'The ZIP contains too many files. Maximum: 1000 entries.'
                );
            }

            for ($i = 0; $i < $archive->numFiles; $i++) {
                $entry = $archive->statIndex($i);

                if (! $entry || ! isset($entry['name'])) {
                    continue;
                }

                $entryName = $entry['name'];

                // Ignore empty names and directory entries.
                if (
                    $entryName === '' ||
                    str_ends_with($entryName, '/')
                ) {
                    continue;
                }

                // Reject unsafe paths and malformed archive names.
                if (
                    str_contains($entryName, "\0") ||
                    str_starts_with($entryName, '/') ||
                    str_contains($entryName, '\\') ||
                    preg_match('/^[A-Za-z]:/', $entryName) ||
                    in_array('..', explode('/', $entryName), true)
                ) {
                    continue;
                }

                // Split the ZIP path into its directory and filename parts.
                $pathParts = explode('/', $entryName);

                // Ignore macOS metadata directories.
                $isMacMetadata = false;

                foreach ($pathParts as $part) {
                    if (
                        $part === '__MACOSX' ||
                        $part === '.DS_Store' ||
                        str_starts_with($part, '._')
                    ) {
                        $isMacMetadata = true;
                        break;
                    }
                }

                if ($isMacMetadata) {
                    continue;
                }

                // Use only the actual filename for spreadsheet matching.
                $filename = basename($entryName);

                if ($filename === '' || $filename === '.' || $filename === '..') {
                    continue;
                }

                $extension = strtolower(
                    pathinfo($filename, PATHINFO_EXTENSION)
                );

                if (! in_array(
                    $extension,
                    self::ALLOWED_IMAGE_EXTENSIONS,
                    true
                )) {
                    continue;
                }

                $uncompressedSize = (int) ($entry['size'] ?? 0);

                if (
                    $uncompressedSize < 1 ||
                    $uncompressedSize > 5 * 1024 * 1024
                ) {
                    continue;
                }

                $totalUncompressedSize += $uncompressedSize;

                if ($totalUncompressedSize > 50 * 1024 * 1024) {
                    throw new \RuntimeException(
                        'The total uncompressed image size exceeds 50 MB.'
                    );
                }

                $imageCount++;

                if ($imageCount > 500) {
                    throw new \RuntimeException(
                        'Maximum 500 profile photos are allowed in one ZIP.'
                    );
                }

                $content = $archive->getFromIndex($i);

                if (
                    $content === false ||
                    strlen($content) !== $uncompressedSize
                ) {
                    continue;
                }

                // Validate the actual image bytes, not just the extension.
                $imageInfo = @getimagesizefromstring($content);

                if (! $imageInfo || ! isset($imageInfo['mime'])) {
                    continue;
                }

                if (! in_array(
                    $imageInfo['mime'],
                    self::ALLOWED_IMAGE_MIMES,
                    true
                )) {
                    continue;
                }

                // Ensure the filename extension agrees with the real image.
                $extensionMatchesMime = match ($imageInfo['mime']) {
                    'image/jpeg' => in_array($extension, ['jpg', 'jpeg'], true),
                    'image/png' => $extension === 'png',
                    'image/webp' => $extension === 'webp',
                    default => false,
                };

                if (! $extensionMatchesMime) {
                    continue;
                }

                $width = (int) ($imageInfo[0] ?? 0);
                $height = (int) ($imageInfo[1] ?? 0);

                if (
                    $width < 1 ||
                    $height < 1 ||
                    $width > 5000 ||
                    $height > 5000
                ) {
                    continue;
                }

                // Detect duplicate filenames even when they are in different folders.
                if (
                    isset($photos[$filename]) ||
                    in_array($filename, $duplicates, true)
                ) {
                    unset($photos[$filename]);

                    if (! in_array($filename, $duplicates, true)) {
                        $duplicates[] = $filename;
                    }

                    continue;
                }

                $storedName = Str::uuid() . '.' . $extension;
                $storedPath = $directory . DIRECTORY_SEPARATOR . $storedName;

                if (file_put_contents($storedPath, $content, LOCK_EX) === false) {
                    continue;
                }

                $photos[$filename] = [
                    'stored_name' => $storedName,
                    'extension' => $extension,
                    'mime' => $imageInfo['mime'],
                ];
            }
        } catch (\Throwable $exception) {
            $archive->close();
            $this->deleteDirectory($directory);

            return [
                'fatal' => $exception->getMessage(),
                'directory' => null,
                'photos' => [],
                'duplicates' => [],
            ];
        }

        $archive->close();

        return [
            'fatal' => null,
            'directory' => $directory,
            'photos' => $photos,
            'duplicates' => $duplicates,
        ];
    }

    private function deleteDirectory(?string $directory): void
    {
        if (! $directory || ! is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $file;

            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }

    private function clearPreviousFile(): void
    {
        $relativePath = session('user_import_path');

        if ($relativePath) {
            $absolutePath = storage_path('app/private/' . $relativePath);

            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }

        $photoDirectory = session('user_import_photo_directory');

        if ($photoDirectory) {
            $this->deleteDirectory($photoDirectory);
        }

        $this->forgetPreviewSession();
    }

    private function forgetPreviewSession(): void
    {
        session()->forget([
            'user_import_path',
            'user_import_role',
            'user_import_errors',
            'user_import_row_count',
            'user_import_academic',
            'user_import_rows',
            'user_import_photo_directory',
            'user_import_photos',
            'user_import_photo_duplicates',
        ]);
    }

    private function importFormInput(?string $role = null): array
    {
        $academic = session('user_import_academic', []);
        $academic = is_array($academic) ? $academic : [];

        return [
            'role' => $role ?? session('user_import_role', ''),
            'faculty_id' => $academic['faculty_id'] ?? '',
            'semester' => $academic['semester'] ?? '',
            'enrolled_year' => $academic['enrolled_year'] ?? date('Y'),
        ];
    }

    private function forgetImportSession(): void
    {
        $this->clearPreviousFile();
        session()->forget('user_import_form');
    }
}
