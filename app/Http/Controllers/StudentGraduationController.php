<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentGraduationController extends Controller
{
    /** Show students from every semester and batch within the selected cohort/faculty. */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'enrolled_year' => ['nullable', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'faculty_id' => ['nullable', 'integer', 'exists:faculty,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $enrolledYear = $filters['enrolled_year'] ?? null;
        $facultyId = $filters['faculty_id'] ?? null;
        $search = trim($filters['search'] ?? '');

        $faculties = Faculty::query()->orderBy('name')->get();

        $enrolledYears = User::query()
            ->where('role', 'student')
            ->whereNotNull('enrolled_year')
            ->whereHas('classroom')
            ->distinct()
            ->orderByDesc('enrolled_year')
            ->pluck('enrolled_year');

        $students = collect();

        if ($enrolledYear !== null && $facultyId !== null) {
            $students = User::query()
                ->with(['classroom.faculty'])
                ->where('role', 'student')
                ->whereIn('status', [User::STATUS_ACTIVE, User::STATUS_INACTIVE])
                ->where('enrolled_year', $enrolledYear)
                ->whereHas('classroom', function ($query) use ($facultyId) {
                    $query->where('faculty_id', $facultyId);
                })
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($studentQuery) use ($search) {
                        $studentQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('symbol_number', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                        if (ctype_digit($search)) {
                            $studentQuery->orWhere('id', (int) $search);
                        }
                    });
                })
                ->orderBy('name')
                ->orderBy('symbol_number')
                ->get();
        }

        return view('admin.graduation.index', compact(
            'faculties',
            'enrolledYears',
            'enrolledYear',
            'facultyId',
            'search',
            'students'
        ));
    }

    /** Graduate selected eligible students without changing or deleting academic records. */
    public function graduate(Request $request)
    {
        $data = $request->validate([
            'enrolled_year' => ['required', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'faculty_id' => ['required', 'integer', 'exists:faculty,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'confirmation' => ['accepted'],
        ], [
            'student_ids.required' => 'Select at least one student to graduate.',
            'student_ids.min' => 'Select at least one student to graduate.',
            'confirmation.accepted' => 'Please confirm that you want to graduate the selected students.',
        ]);

        $ids = collect($data['student_ids'])->map(fn ($id) => (int) $id)->unique()->values();

        $graduatedCount = DB::transaction(function () use ($data, $ids) {
            $students = User::query()
                ->whereIn('id', $ids)
                ->where('role', 'student')
                ->whereIn('status', [User::STATUS_ACTIVE, User::STATUS_INACTIVE])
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

            return User::query()
                ->whereIn('id', $students->pluck('id'))
                ->update([
                    'status' => User::STATUS_GRADUATED,
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('admin.graduation.index', [
                'enrolled_year' => $data['enrolled_year'],
                'faculty_id' => $data['faculty_id'],
            ])
            ->with('success', "Successfully graduated {$graduatedCount} student(s). Their academic history has been preserved.");
    }
}
