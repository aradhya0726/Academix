<?php

namespace App\Http\Controllers;
use App\Mail\AccountStatusMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;
use App\Models\ClassModel;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentGraduationController extends Controller
{
    /**
     * Display students filtered by enrollment year and faculty.
     * Semester is detected from the students selected for promotion.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'enrolled_year' => [
                'nullable',
                'integer',
                'min:2000',
                'max:' . (date('Y') + 1),
            ],
            'faculty_id' => [
                'nullable',
                'integer',
                'exists:faculty,id',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $enrolledYear = $filters['enrolled_year'] ?? null;
        $facultyId = $filters['faculty_id'] ?? null;
        $search = trim($filters['search'] ?? '');

        $faculties = Faculty::orderBy('name')->get();

        $enrolledYears = User::query()
            ->where('role', 'student')
            ->whereNotNull('enrolled_year')
            ->whereHas('classroom')
            ->distinct()
            ->orderByDesc('enrolled_year')
            ->pluck('enrolled_year');

        $students = collect();
        $activeNextSemesters = collect();

        if ($enrolledYear !== null && $facultyId !== null) {
            $students = User::query()
                ->with(['classroom.faculty'])
                ->where('role', 'student')
                ->whereIn('status', [
                    User::STATUS_ACTIVE,
                    User::STATUS_INACTIVE,
                ])
                ->where('enrolled_year', $enrolledYear)
                ->whereHas('classroom', function ($query) use ($facultyId) {
                    $query->where('faculty_id', $facultyId);
                })
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('symbol_number', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                        if (ctype_digit($search)) {
                            $q->orWhere('id', (int) $search);
                        }
                    });
                })
                ->orderBy('name')
                ->orderBy('symbol_number')
                ->get();

            $activeNextSemesters = ClassModel::query()
                ->where('faculty_id', $facultyId)
                ->where('status', 0)
                ->pluck('semester')
                ->map(fn ($semester) => (int) $semester)
                ->values();
        }

        return view('admin.graduation.index', compact(
            'faculties',
            'enrolledYears',
            'enrolledYear',
            'facultyId',
            'search',
            'students',
            'activeNextSemesters'
        ));
    }

    /**
     * Promote selected students to the next semester.
     */
    public function promote(Request $request)
    {
        $data = $request->validate([
            'enrolled_year' => [
                'required',
                'integer',
                'min:2000',
                'max:' . (date('Y') + 1),
            ],
            'faculty_id' => [
                'required',
                'integer',
                'exists:faculty,id',
            ],
            'student_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:users,id',
            ],
            'confirmation' => [
                'accepted',
            ],
        ], [
            'student_ids.required' => 'Select at least one student to promote.',
            'student_ids.min' => 'Select at least one student to promote.',
            'confirmation.accepted' => 'Please confirm the promotion.',
        ]);

        $ids = collect($data['student_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $result = DB::transaction(function () use ($data, $ids) {
            $students = User::query()
                ->with('classroom')
                ->whereIn('id', $ids)
                ->where('role', 'student')
                ->whereIn('status', [
                    User::STATUS_ACTIVE,
                    User::STATUS_INACTIVE,
                ])
                ->where('enrolled_year', $data['enrolled_year'])
                ->whereHas('classroom', function ($query) use ($data) {
                    $query->where('faculty_id', $data['faculty_id']);
                })
                ->lockForUpdate()
                ->get();

            if ($students->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'student_ids' => 'One or more selected students are no longer eligible. Refresh the list and try again.',
                ]);
            }

            $currentSemesters = $students
                ->map(fn ($student) => (int) $student->classroom->semester)
                ->unique()
                ->values();

            if ($currentSemesters->count() !== 1) {
                throw ValidationException::withMessages([
                    'student_ids' => 'You selected students from different semesters. Please select students from one semester at a time.',
                ]);
            }

            $currentSemester = (int) $currentSemesters->first();
            $nextSemester = $currentSemester + 1;

            if (! in_array($nextSemester, ClassModel::SEMESTERS, true)) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Students in the final semester cannot be promoted further. Graduate them instead.',
                ]);
            }

            $targetClass = ClassModel::query()
                ->where('faculty_id', $data['faculty_id'])
                ->where('semester', $nextSemester)
                ->where('status', 0)
                ->first();

            if (! $targetClass) {
                throw ValidationException::withMessages([
                    'student_ids' => "The active Semester {$nextSemester} class does not exist for this faculty. Create or activate that class first.",
                ]);
            }

            $promotedCount = User::query()
                ->whereIn('id', $students->pluck('id'))
                ->update([
                    'class_id' => $targetClass->id,
                    'updated_at' => now(),
                ]);

            return [
                'count' => $promotedCount,
                'current_semester' => $currentSemester,
                'next_semester' => $nextSemester,
            ];
        });

        // Redirect to a completely fresh promotion/graduation page.
        return redirect()
            ->route('admin.graduation.index')
            ->with(
                'success',
                "Successfully promoted {$result['count']} student(s) from Semester {$result['current_semester']} to Semester {$result['next_semester']}."
            );
    }

    /**
     * Graduate selected students without deleting academic records.
     */

public function graduate(Request $request)
{
    $data = $request->validate([
        'enrolled_year' => [
            'required',
            'integer',
            'min:2000',
            'max:' . (date('Y') + 1),
        ],
        'faculty_id' => [
            'required',
            'integer',
            'exists:faculty,id',
        ],
        'current_semester' => [
            'nullable',
            'integer',
            'in:' . implode(',', ClassModel::SEMESTERS),
        ],
        'student_ids' => [
            'required',
            'array',
            'min:1',
        ],
        'student_ids.*' => [
            'required',
            'integer',
            'distinct',
            'exists:users,id',
        ],
        'confirmation' => [
            'accepted',
        ],
    ], [
        'student_ids.required' => 'Select at least one student to graduate.',
        'student_ids.min' => 'Select at least one student to graduate.',
        'confirmation.accepted' => 'Please confirm graduation of the selected students.',
    ]);

    $ids = collect($data['student_ids'])
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();

    [$students, $graduatedCount] = DB::transaction(function () use ($data, $ids) {
        $students = User::query()
            ->whereIn('id', $ids)
            ->where('role', 'student')
            ->whereIn('status', [
                User::STATUS_ACTIVE,
                User::STATUS_INACTIVE,
            ])
            ->where('enrolled_year', $data['enrolled_year'])
            ->whereHas('classroom', function ($query) use ($data) {
                $query->where('faculty_id', $data['faculty_id'])
                    ->when(
                        ! empty($data['current_semester']),
                        fn ($q) => $q->where(
                            'semester',
                            $data['current_semester']
                        )
                    );
            })
            ->lockForUpdate()
            ->get();

        if ($students->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'student_ids' => 'One or more selected students are no longer eligible. Refresh the list and try again.',
            ]);
        }

        $count = User::query()
            ->whereIn('id', $students->pluck('id'))
            ->update([
                'status' => User::STATUS_GRADUATED,
                'updated_at' => now(),
            ]);

        return [$students, $count];
    });

    // Send graduation emails after the transaction commits.
    foreach ($students as $student) {
        if (! filter_var($student->email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        try {
            // Update the in-memory model to reflect its new status.
            $student->status = User::STATUS_GRADUATED;

            Mail::to($student->email)->send(
                new AccountStatusMail($student, 'graduated')
            );
        } catch (Throwable $exception) {
            Log::error('Graduation notification email failed.', [
                'user_id' => $student->id,
                'email' => $student->email,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    return redirect()
        ->route('admin.graduation.index')
        ->with(
            'success',
            "Successfully graduated {$graduatedCount} student(s). Their academic history has been preserved."
        );
}

}
