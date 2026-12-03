<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TeacherAssignmentController extends Controller
{
    /**
     * Subjects assigned to the logged-in teacher.
     */
    private function subjects()
    {
        return Subject::with('classroom.faculty')
            ->where('teacher_id', Auth::id())
            ->orderBy('name')
            ->get();
    }

    /**
     * Return the available enrollment years for the teacher's subjects.
     * Only batches with at least one active student can receive new work.
     */
    private function batchOptions(
        $subjects,
        ?int $includeClassId = null,
        ?int $includeYear = null
    ) {
        $classIds = $subjects->pluck('class_id')->unique()->values();

        if ($includeClassId && ! $classIds->contains($includeClassId)) {
            $classIds->push($includeClassId);
        }

        $options = User::query()
            ->where('role', 'student')
            ->where('status', User::STATUS_ACTIVE)
            ->whereIn('class_id', $classIds)
            ->whereNotNull('enrolled_year')
            ->select('class_id', 'enrolled_year')
            ->distinct()
            ->orderBy('class_id')
            ->orderByDesc('enrolled_year')
            ->get();

        // Keep the saved batch selectable when editing an older assignment,
        // even if that batch no longer has active students.
        if (
            $includeClassId &&
            $includeYear &&
            ! $options->contains(function ($row) use (
                $includeClassId,
                $includeYear
            ) {
                return (int) $row->class_id === $includeClassId
                    && (int) $row->enrolled_year === $includeYear;
            })
        ) {
            $options->push((object) [
                'class_id' => $includeClassId,
                'enrolled_year' => $includeYear,
            ]);
        }

        return $options;
    }

    /**
     * Ensure the selected batch belongs to the selected subject's class.
     */
    private function validateBatchForClass(
        int $classId,
        int $batchYear
    ): void {
        $exists = User::query()
            ->where('role', 'student')
            ->where('status', User::STATUS_ACTIVE)
            ->where('class_id', $classId)
            ->where('enrolled_year', $batchYear)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'batch_year' => 'The selected batch has no active students in this subject class.',
            ]);
        }
    }

    /**
     * Validation rules.
     */
    private function rules(): array
    {
        return [
            'subject_id' => [
                'required',
                Rule::exists('subject', 'id')
                    ->where('teacher_id', Auth::id()),
            ],

            'batch_year' => 'required|integer|min:1900|max:2200',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',

            'due_date' => 'required|date_format:Y-m-d',
            'due_hour' => ['required', 'regex:/^(0[1-9]|1[0-2])$/'],
            'due_minute' => ['required', 'regex:/^[0-5][0-9]$/'],
            'due_meridiem' => ['required', Rule::in(['AM', 'PM'])],

            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip|max:10240',
        ];
    }

    /**
     * Custom validation messages.
     */
    private function messages(): array
    {
        return [
            'subject_id.required' => 'Please choose a subject.',
            'subject_id.exists' => 'You can only create assignments for subjects you teach.',

            'due_date.required' => 'Please set a due date.',
            'due_date.date_format' => 'Please choose a valid due date.',

            'due_hour.required' => 'Please choose the hour.',
            'due_hour.regex' => 'Please choose a valid hour.',

            'due_minute.required' => 'Please choose the minute.',
            'due_minute.regex' => 'Please choose a valid minute.',

            'due_meridiem.required' => 'Please choose AM or PM.',

            'attachment.max' => 'The file must be 10 MB or smaller.',
        ];
    }

    /**
     * Build the assignment due date.
     */
    private function dueAt(array $data): Carbon
    {
        return Carbon::createFromFormat(
            'Y-m-d h:i A',
            $data['due_date'] . ' ' .
            $data['due_hour'] . ':' .
            $data['due_minute'] . ' ' .
            $data['due_meridiem']
        );
    }

    /**
     * Find an assignment owned by the logged-in teacher.
     */
    private function mine($id): Assignment
    {
        return Assignment::where('teacher_id', Auth::id())
            ->findOrFail($id);
    }

    /**
     * Assignment list.
     */
    public function list(Request $request)
    {
        $teacherId = Auth::id();

        $subjects = $this->subjects();

        $subjectId = $request->input('subject_id');
        $search = $request->input('search');

        $allowedSubjectIds = $subjects->pluck('id');

        $assignments = Assignment::with([
                'subject',
                'classroom.faculty',
            ])
            ->withCount('submissions')
            ->where('teacher_id', $teacherId)

            ->when($search, function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%");
            })

            ->when($subjectId, function ($query) use (
                $subjectId,
                $allowedSubjectIds
            ) {
                if ($allowedSubjectIds->contains((int) $subjectId)) {
                    $query->where('subject_id', $subjectId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })

            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('assignments.list', [
            'assignments' => $assignments,
            'mode' => 'teacher',
            'subjects' => $subjects,
            'subjectId' => $subjectId,
            'search' => $search,
        ]);
    }

    /**
     * Show add assignment form.
     */
    public function add()
    {
        $subjects = $this->subjects();

        return view('assignments.add', [
            'subjects' => $subjects,
            'batchOptions' => $this->batchOptions($subjects),
        ]);
    }

    /**
     * Store a new assignment.
     */
    public function store(Request $request)
    {
        $data = $request->validate(
            $this->rules(),
            $this->messages()
        );

        $subject = Subject::where('teacher_id', Auth::id())
            ->findOrFail($data['subject_id']);

        $batchYear = (int) $data['batch_year'];

        $this->validateBatchForClass(
            (int) $subject->class_id,
            $batchYear
        );

        $payload = [
            'subject_id' => $subject->id,
            'class_id' => $subject->class_id,
            'batch_year' => $batchYear,
            'teacher_id' => Auth::id(),
            'title' => trim($data['title']),
            'description' => isset($data['description'])
                ? trim($data['description'])
                : null,
            'due_at' => $this->dueAt($data),
        ];

        $uploadedFile = null;

        try {
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                $uploadedFile = $file->store(
                    'assignments/files',
                    'local'
                );

                $payload['attachment'] = $uploadedFile;
                $payload['attachment_name'] =
                    $file->getClientOriginalName();
            }

            Assignment::create($payload);
        } catch (Throwable $exception) {
            if ($uploadedFile) {
                Storage::disk('local')->delete($uploadedFile);
            }

            throw $exception;
        }

        return redirect()
            ->route('teacher.assignment.list')
            ->with('success', 'Assignment created successfully.');
    }

    /**
     * Show edit assignment form.
     */
    public function edit($id)
    {
        $assignment = $this->mine($id);
        $subjects = $this->subjects();

        return view('assignments.edit', [
            'assignment' => $assignment,
            'subjects' => $subjects,
            'batchOptions' => $this->batchOptions(
                $subjects,
                (int) $assignment->class_id,
                (int) $assignment->batch_year
            ),
        ]);
    }

    /**
     * Update an assignment.
     */
    public function update(Request $request, $id)
    {
        $assignment = $this->mine($id);

        $data = $request->validate(
            $this->rules(),
            $this->messages()
        );

        $subject = Subject::where('teacher_id', Auth::id())
            ->findOrFail($data['subject_id']);

        $batchYear = (int) $data['batch_year'];

        $this->validateBatchForClass(
            (int) $subject->class_id,
            $batchYear
        );

        $payload = [
            'subject_id' => $subject->id,
            'class_id' => $subject->class_id,
            'batch_year' => $batchYear,
            'title' => trim($data['title']),
            'description' => isset($data['description'])
                ? trim($data['description'])
                : null,
            'due_at' => $this->dueAt($data),
        ];

        $oldAttachment = $assignment->attachment;
        $newAttachment = null;

        try {
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                $newAttachment = $file->store(
                    'assignments/files',
                    'local'
                );

                $payload['attachment'] = $newAttachment;
                $payload['attachment_name'] =
                    $file->getClientOriginalName();
            } elseif ($request->boolean('remove_attachment')) {
                $payload['attachment'] = null;
                $payload['attachment_name'] = null;
            }

            $assignment->update($payload);
        } catch (Throwable $exception) {
            if ($newAttachment) {
                Storage::disk('local')->delete($newAttachment);
            }

            throw $exception;
        }

        // Delete the old file only after the database update succeeds.
        if (
            $oldAttachment &&
            ($newAttachment || $request->boolean('remove_attachment'))
        ) {
            Storage::disk('local')->delete($oldAttachment);
        }

        return redirect()
            ->route('teacher.assignment.list')
            ->with('success', 'Assignment updated successfully.');
    }

    /**
     * Delete an assignment.
     */
    public function delete($id)
    {
        AdminAssignmentController::destroyWithFiles(
            $this->mine($id)
        );

        return redirect()
            ->route('teacher.assignment.list')
            ->with('success', 'Assignment deleted successfully.');
    }

    /**
     * View assignment submissions.
     */
    public function submissions($id)
    {
        $assignment = $this->mine($id)
            ->load(['subject', 'classroom.faculty']);

        return view(
            'assignments.submissions',
            AdminAssignmentController::submissionData($assignment)
                + ['mode' => 'teacher']
        );
    }

    /**
     * Teacher marks a submission On time / Late / Auto.
     */
    public function updateStatus(Request $request, $id)
    {
        $submission = AssignmentSubmission::with('assignment')
            ->findOrFail($id);

        abort_unless(
            $submission->assignment &&
            (int) $submission->assignment->teacher_id === (int) Auth::id(),
            403
        );

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in(['auto', 'on_time', 'late']),
            ],
        ]);

        $submission->update([
            'status_override' => $data['status'] === 'auto'
                ? null
                : $data['status'],
        ]);

        // Return to the same assignment's submissions page without old pagination.
        return redirect()
            ->route('teacher.assignment.submissions', [
                'id' => $submission->assignment->id,
            ])
            ->with('success', 'Submission status updated.');
    }

    /**
     * Add or update feedback for a student's submitted assignment.
     */
    public function saveRemark(Request $request, $id)
    {
        $submission = AssignmentSubmission::with('assignment')
            ->findOrFail($id);

        // Only the teacher who owns the assignment may add or edit its remark.
        abort_unless(
            $submission->assignment &&
            (int) $submission->assignment->teacher_id === (int) Auth::id(),
            403
        );

        $data = $request->validate([
            'teacher_remark' => [
                'required',
                'string',
                'max:5000',
            ],
        ], [
            'teacher_remark.required' => 'Please enter a remark before saving.',
            'teacher_remark.max' => 'The remark cannot exceed 5000 characters.',
        ]);

        $submission->update([
            'teacher_remark' => trim($data['teacher_remark']),
            'remarked_at' => now(),
        ]);

        // Return to the same assignment's submissions page without old pagination.
        return redirect()
            ->route('teacher.assignment.submissions', [
                'id' => $submission->assignment->id,
            ])
            ->with('success', 'Assignment remark saved successfully.');
    }
}
