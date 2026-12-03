<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use App\Models\Subject;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StudentAssignmentController extends Controller
{
    /**
     * Return all classes in the student's current faculty up to
     * and including the student's current semester.
     *
     * This keeps previous-semester assignments available as
     * read-only academic history after promotion.
     */
    private function eligibleClassIds($student): array
    {
        if (!$student->class_id || !$student->enrolled_year || !$student->created_at) {
            return [];
        }

        $currentClass = ClassModel::find($student->class_id);

        if (!$currentClass) {
            return [];
        }

        return ClassModel::where('faculty_id', $currentClass->faculty_id)
            ->where('semester', '<=', $currentClass->semester)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Base assignment scope for the student's own batch
     * and academic path.
     */
    private function assignmentsForStudent($student)
    {
        $classIds = $this->eligibleClassIds($student);

        if (!$classIds) {
            return Assignment::whereRaw('1 = 0');
        }

        return Assignment::whereIn('class_id', $classIds)
            ->where('batch_year', $student->enrolled_year)
            ->where('created_at', '>=', $student->created_at);
    }

    /**
     * Resolve an assignment only if it belongs to the student's
     * batch and academic path.
     *
     * Previous-semester assignments remain accessible for viewing.
     */
    private function forMyClass($id): Assignment
    {
        $student = Auth::user();

        return Assignment::with([
                'subject',
                'teacher',
                'classroom.faculty',
            ])
            ->whereIn(
                'id',
                $this->assignmentsForStudent($student)->select('id')
            )
            ->findOrFail($id);
    }

    /**
     * Display current and previous-semester assignments.
     */
    public function index(Request $request)
    {
        $me = Auth::user();

        $currentClass = $me->class_id
            ? ClassModel::with('faculty')->find($me->class_id)
            : null;

        $currentSemester = $currentClass?->semester;

        $visibleAssignments = $this->assignmentsForStudent($me);

        // Subjects are limited to assignments belonging to this student's
        // own batch and academic path.
        $subjects = Subject::whereIn(
                'id',
                (clone $visibleAssignments)->select('subject_id')
            )
            ->orderBy('name')
            ->get();

        $subjectId = $request->input('subject_id');

        $assignments = Assignment::with([
                'subject',
                'teacher',
                'classroom.faculty',
                'submissions' => function ($query) use ($me) {
                    $query->where('student_id', $me->id);
                },
            ])
            ->whereIn(
                'id',
                (clone $visibleAssignments)->select('id')
            )
            ->when($subjectId, function ($query) use ($subjectId, $subjects) {
                if ($subjects->contains('id', (int) $subjectId)) {
                    $query->where('subject_id', $subjectId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('class_id')
            ->orderByDesc('due_at')
            ->paginate(10)
            ->withQueryString();

        return view('assignments.student_list', compact(
            'assignments',
            'subjects',
            'subjectId',
            'currentClass',
            'currentSemester'
        ));
    }

    /**
     * Display assignment details and the student's submission.
     *
     * Both current and previous-semester assignments are viewable.
     */
    public function show($id)
    {
        $student = Auth::user();

        $assignment = $this->forMyClass($id);

        $currentClass = $student->class_id
            ? ClassModel::find($student->class_id)
            : null;

        $currentSemester = $currentClass?->semester;

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        return view('assignments.student_show', compact(
            'assignment',
            'submission',
            'currentSemester'
        ));
    }

    /**
     * Students may submit or replace work only for their current class.
     *
     * Previous-semester assignments remain viewable, but submissions
     * cannot be created or replaced after promotion.
     */
    public function submit(Request $request, $id)
    {
        $student = Auth::user();

        $assignment = $this->forMyClass($id);

        // Server-side restriction: never rely only on hiding the form.
        if ((int) $assignment->class_id !== (int) $student->class_id) {
            return redirect()
                ->route('student.assignment.show', $assignment->id)
                ->with(
                    'error',
                    'This assignment belongs to a previous semester. You can view your existing submission, but you cannot submit or replace it after promotion.'
                );
        }

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip',
                'max:10240',
            ],
            'note' => 'nullable|string|max:1000',
        ], [
            'file.required' => 'Please choose a file to submit.',
            'file.max' => 'The file must be 10 MB or smaller.',
        ]);

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $file = $request->file('file');

        $newPath = $file->store('assignments/submissions', 'local');

        try {
            AssignmentSubmission::updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                ],
                [
                    'file' => $newPath,
                    'file_name' => $file->getClientOriginalName(),
                    'note' => $request->input('note'),
                    'submitted_at' => now(),
                    'status_override' => null,
                    'teacher_remark' => null,
                    'remarked_at' => null,
                ]
            );
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);

            throw $exception;
        }

        // Delete the previous uploaded file only after the new submission
        // has been saved successfully.
        if ($existing && $existing->file && $existing->file !== $newPath) {
            Storage::disk('local')->delete($existing->file);
        }

        $message = $existing
            ? 'Your assignment submission has been updated successfully.'
            : 'Your assignment has been submitted successfully.';

        return redirect()
            ->route('student.assignment.list', [
                'subject_id' => $assignment->subject_id,
            ])
            ->with('success', $message);
    }
}