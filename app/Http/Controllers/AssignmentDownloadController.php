<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AssignmentDownloadController extends Controller
{
    private const PREVIEWABLE = ['pdf', 'jpg', 'jpeg', 'png'];

    public static function canPreview(?string $fileName): bool
    {
        return $fileName
            && in_array(
                strtolower(pathinfo($fileName, PATHINFO_EXTENSION)),
                self::PREVIEWABLE,
                true
            );
    }

    /**
     * Serve a private file as either an inline preview or a download.
     */
    private function serve(string $path, ?string $name, bool $inline)
    {
        abort_unless(
            Storage::disk('local')->exists($path),
            404,
            'File not found.'
        );

        $name = $name ?: basename($path);

        if ($inline) {
            abort_unless(
                self::canPreview($name),
                404,
                'This file type cannot be previewed.'
            );

            return response()->file(
                Storage::disk('local')->path($path),
                [
                    'Content-Disposition' => 'inline; filename="' . addslashes($name) . '"',
                ]
            );
        }

        return Storage::disk('local')->download($path, $name);
    }

    /**
     * Check whether a student belongs to the assignment's academic cohort.
     *
     * Previous-semester assignments remain accessible for viewing,
     * previewing and downloading after promotion.
     *
     * The current class semester determines the maximum accessible
     * semester. Assignments from later semesters are not accessible.
     */
    private function studentCanAccessAssignment(
        Assignment $assignment,
        $user
    ): bool {
        if (
            !$user->class_id ||
            !$user->enrolled_year ||
            !$user->created_at
        ) {
            return false;
        }

        if (
            (int) $assignment->batch_year !==
            (int) $user->enrolled_year
        ) {
            return false;
        }

        if (
            $assignment->created_at &&
            $assignment->created_at->lt($user->created_at)
        ) {
            return false;
        }

        $currentClass = ClassModel::find($user->class_id);
        $assignmentClass = $assignment->classroom;

        if (!$currentClass || !$assignmentClass) {
            return false;
        }

        return
            (int) $currentClass->faculty_id ===
                (int) $assignmentClass->faculty_id
            &&
            (int) $assignmentClass->semester <=
                (int) $currentClass->semester;
    }

    /**
     * Check permission to view an assignment attachment.
     */
    private function canSeeAttachment(Assignment $assignment): bool
    {
        $user = Auth::user();

        return match ($user->role) {
            'admin' => true,

            'teacher' =>
                (int) $assignment->teacher_id === (int) $user->id,

            'student' =>
                $this->studentCanAccessAssignment($assignment, $user),

            default => false,
        };
    }

    /**
     * Check permission to view a submitted file.
     *
     * Students can access only their own submissions.
     * Teachers can access submissions for their own assignments.
     */
    private function canSeeSubmission(
        AssignmentSubmission $submission
    ): bool {
        $user = Auth::user();
        $assignment = $submission->assignment;

        return match ($user->role) {
            'admin' => true,

            'teacher' =>
                $assignment &&
                (int) $assignment->teacher_id === (int) $user->id,

            'student' =>
                (int) $submission->student_id === (int) $user->id
                &&
                $assignment
                &&
                $this->studentCanAccessAssignment($assignment, $user),

            default => false,
        };
    }

    /**
     * Download an assignment attachment.
     */
    public function attachment($id, bool $inline = false)
    {
        $assignment = Assignment::with('classroom')->findOrFail($id);

        abort_unless(
            $this->canSeeAttachment($assignment),
            403
        );

        abort_unless(
            $assignment->attachment,
            404,
            'File not found.'
        );

        return $this->serve(
            $assignment->attachment,
            $assignment->attachment_name,
            $inline
        );
    }

    /**
     * Preview an assignment attachment.
     */
    public function attachmentPreview($id)
    {
        return $this->attachment($id, true);
    }

    /**
     * Download a student's submitted file.
     */
    public function submission($id, bool $inline = false)
    {
        $submission = AssignmentSubmission::with(
            'assignment.classroom'
        )->findOrFail($id);

        abort_unless(
            $this->canSeeSubmission($submission),
            403
        );

        return $this->serve(
            $submission->file,
            $submission->file_name,
            $inline
        );
    }

    /**
     * Preview a student's submitted file.
     */
    public function submissionPreview($id)
    {
        return $this->submission($id, true);
    }
}