<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesNoticeFiles;
use App\Models\ClassModel;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminNoticeController extends Controller
{
    use HandlesNoticeFiles;

    /**
     * Display notices.
     */
    public function list(Request $request)
    {
        $notices = Notice::with(['author', 'classroom.faculty'])
            ->when($request->boolean('mine'), function ($query) {
                $query->where('user_id', auth()->id());
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.notice.list', compact('notices'));
    }

    /**
     * Show create notice form.
     */
    public function add()
    {
        $classes = ClassModel::with('faculty')
            ->orderBy('faculty_id')
            ->orderBy('semester')
            ->get();

        return view('admin.notice.add', compact('classes'));
    }

    /**
     * Create a notice.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        $uploadedFiles = [];

        try {
            $fileData = $this->applyFiles($request);

            $uploadedFiles = array_filter([
                $fileData['image'] ?? null,
                $fileData['attachment'] ?? null,
            ]);

            unset(
                $data['image'],
                $data['attachment'],
                $data['remove_image'],
                $data['remove_attachment']
            );

            $data = array_merge($data, $fileData);

            $data['user_id'] = auth()->id();

            Notice::create($data);

        } catch (Throwable $exception) {
            $this->deletePrivateFiles($uploadedFiles);

            throw $exception;
        }

        return redirect()
            ->route('admin.notice.list')
            ->with('success', 'Notice posted successfully.');
    }

    /**
     * Show edit notice form.
     */
    public function edit($id)
    {
        $notice = Notice::findOrFail($id);

        $classes = ClassModel::with('faculty')
            ->orderBy('faculty_id')
            ->orderBy('semester')
            ->get();

        return view('admin.notice.edit', compact(
            'notice',
            'classes'
        ));
    }

    /**
     * Update an existing notice.
     */
    public function update(Request $request, $id)
    {
        $notice = Notice::findOrFail($id);

        $data = $this->validated($request, $notice);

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

            unset(
                $data['image'],
                $data['attachment'],
                $data['remove_image'],
                $data['remove_attachment']
            );

            $data = array_merge($data, $fileData);

            // Save database changes before deleting old files.
            $notice->update($data);

        } catch (Throwable $exception) {
            $this->deletePrivateFiles($newFiles);

            throw $exception;
        }

        // Remove replaced or deleted old files after successful update.
        $this->deletePrivateFiles([
            $notice->image !== $oldImage ? $oldImage : null,
            $notice->attachment !== $oldAttachment ? $oldAttachment : null,
        ]);

        return redirect()
            ->route('admin.notice.list')
            ->with('success', 'Notice updated successfully.');
    }

    /**
     * Delete a notice.
     */
    public function delete($id)
    {
        $notice = Notice::findOrFail($id);

        $image = $notice->image;
        $attachment = $notice->attachment;

        $notice->delete();

        $this->deletePrivateFiles([
            $image,
            $attachment,
        ]);

        return redirect()
            ->route('admin.notice.list')
            ->with('success', 'Notice deleted.');
    }

    /**
     * Validate notice input and assign its batch year.
     */
    private function validated(
        Request $request,
        ?Notice $notice = null
    ): array {
        $data = $request->validate([
            'title' => 'required|string|max:255',

            'message' => 'required|string',

            'audience' => 'required|in:all,teachers,students,class',

            'class_id' => [
                'nullable',
                'required_if:audience,class',
                'exists:class,id',
            ],

            'link' => 'nullable|url|max:2048',

            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',

            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',

            'remove_image' => 'nullable|boolean',

            'remove_attachment' => 'nullable|boolean',
        ]);

        // Only class notices require a class and batch.
        if ($data['audience'] !== 'class') {
            $data['class_id'] = null;
            $data['batch_year'] = null;

            return $data;
        }

        $classId = (int) $data['class_id'];

        // Find the latest enrolled batch currently in this class.
        $batchYear = User::where('role', 'student')
            ->where('class_id', $classId)
            ->whereNotNull('enrolled_year')
            ->max('enrolled_year');

        // Preserve the existing batch when editing if no students remain.
        if (
            !$batchYear &&
            $notice &&
            (int) $notice->class_id === $classId
        ) {
            $batchYear = $notice->batch_year;
        }

        if (!$batchYear) {
            throw ValidationException::withMessages([
                'class_id' => 'No enrolled student batch was found for this class. Enroll students before posting a class notice.',
            ]);
        }

        $data['batch_year'] = (int) $batchYear;

        return $data;
    }
}
