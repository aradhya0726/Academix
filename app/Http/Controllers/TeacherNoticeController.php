<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesNoticeFiles;
use App\Models\ClassModel;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TeacherNoticeController extends Controller
{
    use HandlesNoticeFiles;

    /**
     * IDs of classes this teacher teaches.
     */
    private function myClassIds(): array
    {
        return Subject::where('teacher_id', Auth::id())
            ->pluck('class_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Classes assigned to this teacher.
     */
    private function classes()
    {
        return ClassModel::with('faculty')
            ->whereIn('id', $this->myClassIds())
            ->get()
            ->sortBy(function ($class) {
                return ($class->faculty->name ?? '') .
                    str_pad(
                        (string) $class->semester,
                        3,
                        '0',
                        STR_PAD_LEFT
                    );
            })
            ->values();
    }

    /**
     * Find the latest enrolled batch in a class.
     */
    private function batchYearForClass(int $classId): int
    {
        $batchYear = User::where('role', 'student')
            ->where('class_id', $classId)
            ->whereNotNull('enrolled_year')
            ->max('enrolled_year');

        if (!$batchYear) {
            throw ValidationException::withMessages([
                'class_id' => 'No enrolled student batch was found in this class. Please check student enrollment details.',
            ]);
        }

        return (int) $batchYear;
    }

    /**
     * Validation rules.
     */
    private function rules(): array
    {
        return array_merge([
            'title' => 'required|string|max:255',

            'message' => 'required|string',

            'class_id' => [
                'required',
                'integer',
                Rule::in($this->myClassIds()),
            ],
        ], $this->fileRules());
    }

    /**
     * Validation messages.
     */
    private function messages(): array
    {
        return [
            'title.required' => 'Please enter a notice title.',
            'message.required' => 'Please enter the notice message.',
            'class_id.required' => 'Please choose a class.',
            'class_id.in' => 'You can only post notices to classes you teach.',
            'image.max' => 'The photo must be 4 MB or smaller.',
            'attachment.max' => 'The file must be 10 MB or smaller.',
        ];
    }

    /**
     * Find a notice owned by this teacher.
     */
    private function mine($id): Notice
    {
        return Notice::where('user_id', Auth::id())
            ->findOrFail($id);
    }

    /**
     * Display teacher-created notices.
     */
    public function list(Request $request)
    {
        $notices = Notice::with('classroom.faculty')
            ->where('user_id', Auth::id())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.teacher.notice.list',
            compact('notices')
        );
    }

    /**
     * Show the create notice form.
     */
    public function add()
    {
        $classes = $this->classes();

        return view(
            'admin.teacher.notice.add',
            compact('classes')
        );
    }

    /**
     * Create a batch-specific class notice.
     */
    public function store(Request $request)
    {
        $data = $request->validate(
            $this->rules(),
            $this->messages()
        );

        $classId = (int) $data['class_id'];

        $batchYear = $this->batchYearForClass($classId);

        $uploadedFiles = [];

        try {
            $fileData = $this->applyFiles($request);

            $uploadedFiles = array_filter([
                $fileData['image'] ?? null,
                $fileData['attachment'] ?? null,
            ]);

            $noticeData = array_merge([
                'user_id' => Auth::id(),
                'title' => trim($data['title']),
                'message' => trim($data['message']),
                'audience' => 'class',
                'class_id' => $classId,
                'batch_year' => $batchYear,
            ], $fileData);

            Notice::create($noticeData);

        } catch (Throwable $exception) {
            $this->deletePrivateFiles($uploadedFiles);

            throw $exception;
        }

        return redirect()
            ->route('teacher.notice.list')
            ->with('success', 'Notice posted successfully.');
    }

    /**
     * Show the edit notice form.
     */
    public function edit($id)
    {
        $notice = $this->mine($id);

        $classes = $this->classes();

        return view(
            'admin.teacher.notice.edit',
            compact('notice', 'classes')
        );
    }

    /**
     * Update a teacher-created notice.
     */
    public function update(Request $request, $id)
    {
        $notice = $this->mine($id);

        $data = $request->validate(
            $this->rules(),
            $this->messages()
        );

        $classId = (int) $data['class_id'];

        $batchYear = $this->batchYearForClass($classId);

        $oldImage = $notice->image;
        $oldAttachment = $notice->attachment;

        $newFiles = [];

        try {
            $fileData = $this->applyFiles($request, $notice);

            $newFiles = array_filter([
                isset($fileData['image']) && $fileData['image'] !== $oldImage
                    ? $fileData['image']
                    : null,

                isset($fileData['attachment']) && $fileData['attachment'] !== $oldAttachment
                    ? $fileData['attachment']
                    : null,
            ]);

            $noticeData = array_merge([
                'title' => trim($data['title']),
                'message' => trim($data['message']),
                'audience' => 'class',
                'class_id' => $classId,
                'batch_year' => $batchYear,
            ], $fileData);

            // Update the database before deleting previous files.
            $notice->update($noticeData);

        } catch (Throwable $exception) {
            $this->deletePrivateFiles($newFiles);

            throw $exception;
        }

        // Delete replaced or removed files after a successful update.
        $this->deletePrivateFiles([
            $notice->image !== $oldImage ? $oldImage : null,
            $notice->attachment !== $oldAttachment ? $oldAttachment : null,
        ]);

        return redirect()
            ->route('teacher.notice.list')
            ->with('success', 'Notice updated successfully.');
    }

    /**
     * Delete a teacher-created notice.
     */
    public function delete($id)
    {
        $notice = $this->mine($id);

        $image = $notice->image;
        $attachment = $notice->attachment;

        $notice->delete();

        $this->deletePrivateFiles([
            $image,
            $attachment,
        ]);

        return redirect()
            ->route('teacher.notice.list')
            ->with('success', 'Notice deleted successfully.');
    }
}
