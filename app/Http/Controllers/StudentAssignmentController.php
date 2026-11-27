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
     * Classes this student has reached in their current faculty.
     * enrolled_year is the student's original enrollment batch and does
     * not change when they are promoted to another semester.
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

    /** Base assignment scope for the student's own batch and academic path. */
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

    /** Resolve an assignment only if it belongs to the student's batch and academic path. */
    private function forMyClass($id): Assignment
    {
        $student = Auth::user();

        return Assignment::with(['subject', 'teacher', 'classroom.faculty'])
            ->whereIn('id', $this->assignmentsForStudent($student)->select('id'))
            ->findOrFail($id);
    }

    /** Display current and previous-semester assignments for this student's batch. */
    public function index(Request $request)
    {
        $me = Auth::user();
        $visibleAssignments = $this->assignmentsForStudent($me);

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
            ->whereIn('id', (clone $visibleAssignments)->select('id'))
            ->when($subjectId, function ($query) use ($subjectId, $subjects) {
                if ($subjects->contains('id', (int) $subjectId)) {
                    $query->where('subject_id', $subjectId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('due_at')
            ->paginate(10)
            ->withQueryString();

        return view('assignments.student_list', compact(
            'assignments',
            'subjects',
            'subjectId'
        ));
    }

    /** Display one current or historical assignment belonging to this batch. */
    public function show($id)
    {
        $assignment = $this->forMyClass($id);
        $currentClass = ClassModel::find(Auth::user()->class_id);
        $currentSemester = $currentClass?->semester;

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', Auth::id())
            ->first();

        return view('assignments.student_show', compact('assignment', 'submission', 'currentSemester'));
    }

    /**
     * Students may submit or replace work only for their current class.
     * Previous-semester assignments remain readable as academic history.
     */
    public function submit(Request $request, $id)
    {
        $student = Auth::user();
        $assignment = $this->forMyClass($id);

        // Enforce this on the server as well as hiding the form in the view.
        // A promoted student must not replace or newly submit work for an old class.
        if ((int) $assignment->class_id !== (int) $student->class_id) {
            return redirect()
                ->route('student.assignment.list')
                ->with('error', 'This assignment belongs to a previous semester. Previous-semester submissions are read-only.');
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
            ->where('student_id', Auth::id())
            ->first();

        $file = $request->file('file');
        $newPath = $file->store('assignments/submissions', 'local');

        try {
            AssignmentSubmission::updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'student_id' => Auth::id(),
                ],
                [
                    'file' => $newPath,
                    'file_name' => $file->getClientOriginalName(),
                    'note' => $request->input('note'),
                    'submitted_at' => now(),
                    'status_override' => null,
                ]
            );
        } catch (Throwable $exception) {
           Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        if ($existing && $existing->file && $existing->file !== $newPath) {
            Storage::disk('local')->delete($existing->file);
        }

        $message = $existing
            ? 'Your assignment submission has been updated successfully.'
            : 'Your assignment has been submitted successfully.';

        return redirect()
            ->route('student.assignment.list', ['subject_id' => $assignment->subject_id])
            ->with('success', $message);
    }
}
