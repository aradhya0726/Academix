<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminNoticeController extends Controller
{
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
     * Show the create notice form.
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
            if ($request->hasFile('image')) {
                $image = $request->file('image');

                $uploadedFiles[] = $data['image'] = $image->store(
                    'notices/images',
                    'public'
                );
            }

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                $uploadedFiles[] = $data['attachment'] = $file->store(
                    'notices/files',
                    'public'
                );

                $data['attachment_name'] = $file->getClientOriginalName();
            }

            $data['user_id'] = auth()->id();

            Notice::create($data);
        } catch (Throwable $exception) {
            // Remove uploaded files if notice creation fails.
            foreach ($uploadedFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.notice.list')
            ->with('success', 'Notice posted successfully.');
    }

    /**
     * Show the edit notice form.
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

        $data = $this->validated(
            $request,
            $notice
        );

        $oldImage = $notice->image;
        $oldAttachment = $notice->attachment;

        $newFiles = [];

        try {
            // Remove image if requested.
            if ($request->boolean('remove_image')) {
                $data['image'] = null;
            }

            // Upload replacement image.
            if ($request->hasFile('image')) {
                $image = $request->file('image');

                $newFiles[] = $data['image'] = $image->store(
                    'notices/images',
                    'public'
                );
            }

            // Remove attachment if requested.
            if ($request->boolean('remove_attachment')) {
                $data['attachment'] = null;
                $data['attachment_name'] = null;
            }

            // Upload replacement attachment.
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                $newFiles[] = $data['attachment'] = $file->store(
                    'notices/files',
                    'public'
                );

                $data['attachment_name'] = $file->getClientOriginalName();
            }

            // Save database changes first.
            $notice->update($data);

        } catch (Throwable $exception) {
            // Keep old files intact if updating fails.
            foreach ($newFiles as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        // Delete old image only after successful update.
        if (
            $oldImage &&
            $notice->image !== $oldImage
        ) {
            Storage::disk('public')->delete($oldImage);
        }

        // Delete old attachment only after successful update.
        if (
            $oldAttachment &&
            $notice->attachment !== $oldAttachment
        ) {
            Storage::disk('public')->delete($oldAttachment);
        }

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

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        if ($attachment) {
            Storage::disk('public')->delete($attachment);
        }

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

            'image' => 'nullable|image|max:5120',

            'attachment' => 'nullable|file|max:10240',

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

        // When editing an existing notice, preserve its batch
        // if the class currently has no enrolled students.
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
