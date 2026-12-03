<?php

namespace App\Http\Controllers;

use App\Mail\AccountStatusMail;
use App\Mail\NewUserWelcomeMail;
use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class StudentController extends Controller
{
    /**
     * Get available classes with faculty information.
     */
    private function classes()
    {
        return ClassModel::with('faculty')
            ->where('status', 0)
            ->get()
            ->sortBy(fn ($c) => ($c->faculty->name ?? '') .
                str_pad((string) $c->semester, 3, '0', STR_PAD_LEFT))
            ->values();
    }

    /**
     * Display all students with filters.
     */
    public function list(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculty,id'],
            'semester' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'graduated', 'all'])],
            'enrolled_year' => [
                'nullable',
                'integer',
                'min:2000',
                'max:' . (date('Y') + 1),
            ],
        ]);

        $search = trim($filters['search'] ?? '');
        $facultyId = $filters['faculty_id'] ?? null;
        $semester = $filters['semester'] ?? null;
        $enrolledYear = $filters['enrolled_year'] ?? null;
        $status = $filters['status'] ?? 'active';

        // Get academic classes and faculty options.
        $academicClasses = ClassModel::with('faculty')->get();

        $faculties = $academicClasses
            ->pluck('faculty')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        // Build semester options for each faculty.
        $semesterMap = $academicClasses
            ->groupBy('faculty_id')
            ->map(function ($classes) {
                return $classes
                    ->pluck('semester')
                    ->filter(fn ($value) => $value !== null && $value !== '')
                    ->unique()
                    ->sort()
                    ->values();
            })
            ->toArray();

        $semesterOptions = $facultyId
            ? collect($semesterMap[$facultyId] ?? [])
            : $academicClasses
                ->pluck('semester')
                ->filter(fn ($value) => $value !== null && $value !== '')
                ->unique()
                ->sort()
                ->values();

        // Get available enrolled years.
        $enrolledYearOptions = User::where('role', 'student')
            ->whereNotNull('enrolled_year')
            ->distinct()
            ->orderByDesc('enrolled_year')
            ->pluck('enrolled_year');

        // Build student query.
        $students = User::with('classroom.faculty')
            ->where('role', 'student')
            ->when(
                $status !== 'all',
                fn ($query) => $query->where('status', $status)
            )

            // Search by symbol number, name, email, phone or enrolled year.
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('symbol_number', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('enrolled_year', 'like', "%{$search}%");
                });
            })

            // Filter by faculty and/or current semester.
            ->when($facultyId || $semester, function ($query) use ($facultyId, $semester) {
                $query->whereHas('classroom', function ($classQuery) use ($facultyId, $semester) {
                    if ($facultyId) {
                        $classQuery->where('faculty_id', $facultyId);
                    }

                    if ($semester) {
                        $classQuery->where('semester', $semester);
                    }
                });
            })

            // Filter by original enrolled year.
            ->when($enrolledYear !== null, function ($query) use ($enrolledYear) {
                $query->where('enrolled_year', $enrolledYear);
            })

            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.student.list', compact(
            'students',
            'search',
            'faculties',
            'semesterOptions',
            'semesterMap',
            'facultyId',
            'semester',
            'enrolledYear',
            'enrolledYearOptions',
            'status'
        ));
    }

    /**
     * Show the add student form.
     */
    public function add()
    {
        $classes = $this->classes();

        // The add form uses a faculty dropdown and loads semesters from this map.
        $faculties = $classes
            ->pluck('faculty')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $semesterMap = $classes
            ->groupBy('faculty_id')
            ->map(function ($facultyClasses) {
                return $facultyClasses
                    ->pluck('semester')
                    ->filter(fn ($value) => $value !== null && $value !== '')
                    ->unique()
                    ->sort()
                    ->values();
            })
            ->toArray();

        return view('admin.student.add', compact(
            'classes',
            'faculties',
            'semesterMap'
        ));
    }

    /**
     * Insert a new student and send welcome email.
     */
    public function insert(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',

            'symbol_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'symbol_number')
                    ->where(fn ($query) => $query->where('role', 'student')),
            ],

            'email' => 'required|email|unique:users,email',

            'password' => 'required|min:8|confirmed',

            'phone' => [
                'required',
                'regex:/^(97|98)[0-9]{8}$/',
                'unique:users,phone_number',
            ],

            'enrolled_year' => 'required|integer|between:2000,' . date('Y'),

            'faculty_id' => [
                'required',
                'integer',
                Rule::exists('faculty', 'id'),
            ],

            'semester' => ['required', 'integer', 'min:1', 'max:8'],

            'profile_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',

        ], [
            'faculty_id.required' => 'Please choose a faculty.',
            'semester.required' => 'Please choose a semester.',
        ]);

        // Resolve the selected faculty + semester to the existing class record.
        $selectedClass = ClassModel::where('faculty_id', $request->faculty_id)
            ->where('semester', $request->semester)
            ->where('status', 0)
            ->first();

        if (! $selectedClass) {
            return back()
                ->withInput()
                ->withErrors([
                    'semester' => 'The selected semester is not available for this faculty.',
                ]);
        }

        $user = new User();

        $user->name = trim($request->name);
        $user->symbol_number = trim($request->symbol_number);
        $user->email = trim($request->email);
        $user->password = Hash::make($request->password);
        $user->phone_number = trim($request->phone);
        $user->enrolled_year = $request->enrolled_year;
        $user->class_id = $selectedClass->id;
        $user->role = 'student';
        $user->status = User::STATUS_ACTIVE;

        // Upload profile image.
        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');

            $filename = time() . '_' . uniqid() . '.' .
                $file->getClientOriginalExtension();

            $file->move(
                public_path('uploads/profile'),
                $filename
            );

            $user->photo = $filename;
        }

        // Save student account.
        $user->save();

        // Send welcome email.
        try {
            Mail::to($user->email)->send(
                new NewUserWelcomeMail($user, $request->password)
            );
        } catch (Throwable $exception) {
            Log::error('Student welcome email failed.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('student.list')
                ->with('success', 'New Student Added Successfully')
                ->with(
                    'warning',
                    'Student account created, but welcome email could not be sent.'
                );
        }

        return redirect()
            ->route('student.list')
            ->with('success', 'New Student Added Successfully')
            ->with('email_sent', true);
    }

    /**
     * Show the edit student form.
     */
    public function edit($id)
    {
        $student = User::where('role', 'student')
            ->findOrFail($id);

        // Include all classes so existing assignments remain selectable,
        // including classes that may no longer be active for new enrollment.
        $classes = ClassModel::with('faculty')
            ->get()
            ->sortBy(fn ($c) => ($c->faculty->name ?? '') .
                str_pad((string) $c->semester, 3, '0', STR_PAD_LEFT))
            ->values();

        // The edit form uses the same faculty/semester selectors as the add form.
        $faculties = $classes
            ->pluck('faculty')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $semesterMap = $classes
            ->groupBy('faculty_id')
            ->map(function ($facultyClasses) {
                return $facultyClasses
                    ->pluck('semester')
                    ->filter(fn ($value) => $value !== null && $value !== '')
                    ->unique()
                    ->sort()
                    ->values();
            })
            ->toArray();

        return view('admin.student.edit', compact(
            'student',
            'classes',
            'faculties',
            'semesterMap'
        ));
    }

    /**
     * Update an existing student.
     */
    public function update(Request $request, $id)
    {
        $student = User::where('role', 'student')
            ->findOrFail($id);

        // Capture the original status BEFORE changing any student data.
        $oldStatus = $student->status;

        $request->validate([
            'name' => 'required|string|max:255',

            'symbol_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'symbol_number')
                    ->where(fn ($query) => $query->where('role', 'student'))
                    ->ignore($student->id),
            ],

            'email' => 'required|email|unique:users,email,' . $id,

            'phone' => [
                'required',
                'regex:/^(97|98)[0-9]{8}$/',
                'unique:users,phone_number,' . $id,
            ],

            'faculty_id' => ['nullable', 'integer', Rule::exists('faculty', 'id')],
            'semester' => ['nullable', 'integer', 'min:1', 'max:8', 'required_with:faculty_id'],

            // Administrators may change a student's status in either direction.
            'status' => [
                'required',
                Rule::in([
                    User::STATUS_ACTIVE,
                    User::STATUS_INACTIVE,
                    User::STATUS_GRADUATED,
                ]),
            ],

            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $previousClassId = $student->class_id;

        // Preserve the current class unless BOTH replacement values are submitted.
        $newClassId = $student->class_id;

        if ($request->filled('faculty_id') && $request->filled('semester')) {
            $selectedClass = ClassModel::where('faculty_id', $request->faculty_id)
                ->where('semester', $request->semester)
                ->first();

            if (! $selectedClass) {
                return back()->withInput()->withErrors([
                    'semester' => 'The selected semester is not available for this faculty.',
                ]);
            }

            $newClassId = $selectedClass->id;
        }

        $student->symbol_number = trim($request->symbol_number);

        $isPromoted = (string) $previousClassId !== (string) $newClassId;

        $student->name = trim($request->name);
        $student->email = trim($request->email);
        $student->phone_number = trim($request->phone);

        // Status is editable for every student, including graduated students.
        $student->status = $request->input('status');

        // Upload new profile image.
        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');

            $filename = time() . '_' . uniqid() . '.' .
                $file->getClientOriginalExtension();

            $file->move(
                public_path('uploads/profile'),
                $filename
            );

            // Delete old image after new image is uploaded.
            if (
                $student->photo &&
                file_exists(public_path('uploads/profile/' . $student->photo))
            ) {
                unlink(public_path('uploads/profile/' . $student->photo));
            }

            $student->photo = $filename;
        }

        // Update current academic class.
        $student->class_id = $newClassId;

        // Previous attendance and assignment records remain untouched.
        $student->save();

        // Send an email only when the student's status changes.
        if (
            $oldStatus !== $student->status &&
            filter_var($student->email, FILTER_VALIDATE_EMAIL)
        ) {
            try {
                Mail::to($student->email)->send(
                    new AccountStatusMail($student, $student->status)
                );
            } catch (Throwable $exception) {
                Log::error('Student status notification email failed.', [
                    'user_id' => $student->id,
                    'email' => $student->email,
                    'old_status' => $oldStatus,
                    'new_status' => $student->status,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($isPromoted) {
            return redirect()
                ->route('student.list')
                ->with(
                    'success',
                    'Student academic class updated successfully. Previous attendance and assignment records have been preserved. The student will now see the new class records.'
                );
        }

        return redirect()
            ->route('student.list')
            ->with('success', 'Student updated successfully.');
    }

    /**
     * Delete a student.
     */
    public function delete($id)
    {
        $student = User::where('role', 'student')
            ->findOrFail($id);

        // Delete profile image.
        if (
            $student->photo &&
            file_exists(public_path('uploads/profile/' . $student->photo))
        ) {
            unlink(
                public_path('uploads/profile/' . $student->photo)
            );
        }

        $student->delete();

        return redirect()
            ->route('student.list')
            ->with('success', 'Student deleted successfully.');
    }
}
