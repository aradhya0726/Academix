<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private const WINDOW_DAYS = 30;
    private const TREND_POINTS = 14;
    private const LIST_LIMIT = 6;

    public function dashboard()
    {
        return match (Auth::user()->role) {
            'admin'   => $this->admin(),
            'teacher' => $this->teacher(),
            'student' => $this->student(),
            default   => redirect('/'),
        };
    }

    // ==========================================
    // ADMIN DASHBOARD
    // ==========================================

    private function admin()
    {
        $today = Carbon::today();

        // User statistics
        $totalUsers = User::count();

        $totalStudents = User::where('role', 'student')->count();

        $totalTeachers = User::where('role', 'teacher')->count();

        $totalAdmins = User::where('role', 'admin')->count();

        // Attendance sessions from the last 30 days
        $sessions = AttendanceSession::with([
            'records',
            'subject',
            'classroom.faculty',
            'teacher'
        ])
            ->whereDate(
                'attendance_date',
                '>=',
                $today->copy()->subDays(self::WINDOW_DAYS - 1)->toDateString()
            )
            ->whereDate(
                'attendance_date',
                '<=',
                $today->toDateString()
            )
            ->get();

        // Attendance statistics
        $allRecords = $sessions->flatMap->records;

        $stats = AttendanceRecord::tally($allRecords);

        $sessionsToday = $sessions
            ->filter(fn ($s) => $s->attendance_date->isSameDay($today))
            ->count();

        // Students below attendance threshold
        [$atRiskCount, $atRisk] = $this->atRisk($allRecords);

        /*
        |--------------------------------------------------------------------------
        | ATTENDANCE BY FACULTY AND SEMESTER
        |--------------------------------------------------------------------------
        | Uses actual attendance records from the last 30 days.
        | Late attendance is counted as attended through AttendanceRecord::tally().
        */

        $facultySemesterGroups = $sessions
            ->filter(fn ($session) =>
                $session->classroom?->faculty &&
                $session->classroom?->semester
            )
            ->groupBy(fn ($session) =>
                $session->classroom->faculty_id . ':' .
                $session->classroom->semester
            );

        // Get faculties that have attendance records
        $attendanceFaculties = $facultySemesterGroups
            ->map(fn ($group) => $group->first()->classroom->faculty)
            ->unique('id')
            ->sortBy('name')
            ->values();

        $attendanceFacultyLabels = $attendanceFaculties
            ->pluck('name')
            ->all();

        // Create datasets for each semester
        $attendanceSemesterDatasets = collect(ClassModel::SEMESTERS)
            ->map(function ($semester) use (
                $attendanceFaculties,
                $facultySemesterGroups
            ) {

                $values = $attendanceFaculties
                    ->map(function ($faculty) use (
                        $semester,
                        $facultySemesterGroups
                    ) {

                        $group = $facultySemesterGroups->get(
                            $faculty->id . ':' . $semester
                        );

                        if (!$group) {
                            return null;
                        }

                        return AttendanceRecord::tally(
                            $group->flatMap->records
                        )['rate'];

                    })
                    ->all();

                $suffix = match ($semester) {
                    1 => 'st',
                    2 => 'nd',
                    3 => 'rd',
                    default => 'th',
                };

                return [
                    'label' => $semester . $suffix . ' Semester',
                    'data' => $values,
                ];

            })
            ->all();

        // Check weekly holiday
        $isHoliday = AttendanceSession::isHoliday($today);

        // Subjects already marked today
        $markedToday = $sessions
            ->filter(fn ($s) => $s->attendance_date->isSameDay($today))
            ->pluck('subject_id')
            ->all();

        // Subjects whose attendance has not been submitted
        $pendingAll = $isHoliday
            ? collect()
            : Subject::with([
                'teacher',
                'classroom.faculty'
            ])
                ->where('status', 0)
                ->whereNotIn('id', $markedToday)
                ->get();

        $pending = $pendingAll
            ->take(self::LIST_LIMIT)
            ->map(fn ($s) => [
                'subject' => $s->name,
                'class' => $this->classLabel($s->classroom),
                'teacher' => $s->teacher?->name ?? '—',
            ])
            ->values();

        // Students grouped by faculty
        $classes = ClassModel::with('faculty')
            ->get()
            ->keyBy('id');

        $perClass = User::where('role', 'student')
            ->selectRaw('class_id, COUNT(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        $byFaculty = [];

        foreach ($perClass as $classId => $total) {

            $name = $classes->get($classId)?->faculty?->name
                ?? 'No class assigned';

            $byFaculty[$name] = ($byFaculty[$name] ?? 0)
                + (int) $total;
        }

        arsort($byFaculty);

        // Latest attendance sessions
        $recent = AttendanceSession::with([
            'subject',
            'classroom.faculty',
            'teacher',
            'records'
        ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn ($s) => [
                'date' => $s->attendance_date,
                'subject' => $s->subject?->name ?? '—',
                'class' => $this->classLabel($s->classroom),
                'teacher' => $s->teacher?->name ?? '—',
                'rate' => AttendanceRecord::tally($s->records)['rate'],
            ]);

        return view('admin.dashboard', [

            'greeting' => $this->greeting(),

            'threshold' => AttendanceRecord::threshold(),

            'minSessions' => AttendanceRecord::minSessionsForRisk(),

            'holidayLabel' => AttendanceSession::weekendLabel(),

            'isHoliday' => $isHoliday,

            'totalUsers' => $totalUsers,

            'totalStudents' => $totalStudents,

            'totalTeachers' => $totalTeachers,

            'totalAdmins' => $totalAdmins,

            'stats' => $stats,

            'rate30' => $stats['rate'],

            'sessionsToday' => $sessionsToday,

            'counts' => [
                'present' => $stats['present'],
                'late' => $stats['late'],
                'absent' => $stats['absent'],
            ],

            'attendanceFacultyLabels' => $attendanceFacultyLabels,

            'attendanceSemesterDatasets' => $attendanceSemesterDatasets,

            'facultyLabels' => array_keys($byFaculty),

            'facultyValues' => array_values($byFaculty),

            'atRiskCount' => $atRiskCount,

            'atRisk' => $atRisk,

            'pendingCount' => $pendingAll->count(),

            'pending' => $pending,

            'recent' => $recent,

        ]);
    }

    // ==========================================
    // TEACHER DASHBOARD
    // ==========================================

    private function teacher()
    {
        $teacher = Auth::user();

        $teacherId = $teacher->id;

        // Assigned classes
        $assignedSubjects = Subject::query()
            ->with(['classroom.faculty'])
            ->where('teacher_id', $teacherId)
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        $assignedClasses = $assignedSubjects
            ->groupBy('class_id')
            ->map(function ($classSubjects, $classId) {

                $classroom = $classSubjects->first()?->classroom;

                return [
                    'class_id' => (int) $classId,

                    'faculty' => $classroom?->faculty?->name ?? '—',

                    'semester' => $classroom?->semester,

                    'subjects' => $classSubjects
                        ->pluck('name')
                        ->filter()
                        ->unique()
                        ->values(),
                ];

            })
            ->values();

        // Teacher assignments
        $assignments = Assignment::query()
            ->with([
                'subject',
                'classroom.faculty',
            ])
            ->withCount('submissions')
            ->where('teacher_id', $teacherId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(6, ['*'], 'assignments_page');

        // Total notices authored by this teacher (independent of the recent feed limit).
        $noticeCreatedCount = Notice::where('user_id', $teacherId)->count();

        // Notices visible to teacher
        $notices = Notice::query()
            ->with(['author', 'classroom.faculty'])
            ->visibleTo($teacher)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // Recent attendance sessions
        $recentSessions = AttendanceSession::query()
            ->with([
                'subject',
                'classroom.faculty',
            ])
            ->withCount([

                'records as present_count' =>
                    fn ($query) => $query->where('status', 'present'),

                'records as absent_count' =>
                    fn ($query) => $query->where('status', 'absent'),

                'records as late_count' =>
                    fn ($query) => $query->where('status', 'late'),

            ])
            ->where('teacher_id', $teacherId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('teacher.dashboard', [

            'greeting' => $this->greeting(),

            'assignedClasses' => $assignedClasses,

            'assignments' => $assignments,

            'notices' => $notices,

            'noticeCreatedCount' => $noticeCreatedCount,

            'recentSessions' => $recentSessions,

        ]);
    }

    // ==========================================
    // STUDENT DASHBOARD
    // ==========================================

    private function student()
    {
        $student = Auth::user();

        $today = Carbon::today();

        $sessions = AttendanceSession::with([
            'subject',
            'records' => fn ($q) =>
                $q->where('student_id', $student->id),
        ])
            ->where('class_id', $student->class_id)
            ->whereDate(
                'attendance_date',
                '>=',
                $today->copy()->subDays(self::WINDOW_DAYS - 1)->toDateString()
            )
            ->whereDate(
                'attendance_date',
                '<=',
                $today->toDateString()
            )
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        $recordOf = fn ($s) => $s->records->first();

        $stats = AttendanceRecord::tally(
            $sessions->map($recordOf)->filter()
        );

        $needed = AttendanceRecord::classesNeeded(
            $stats['attended'],
            $stats['marked']
        );

        $bySubject = $sessions
            ->filter(fn ($s) => $recordOf($s) !== null)
            ->groupBy(fn ($s) =>
                $s->subject?->name ?? 'Unknown subject'
            )
            ->map(function ($group) use ($recordOf) {

                $t = AttendanceRecord::tally(
                    $group->map($recordOf)->filter()
                );

                return [
                    'attended' => $t['attended'],

                    'marked' => $t['marked'],

                    'rate' => $t['rate'],

                    'below' => $t['below'],

                    'needed' => AttendanceRecord::classesNeeded(
                        $t['attended'],
                        $t['marked']
                    ),
                ];

            })
            ->sortKeys();

        $recent = $sessions
            ->take(self::LIST_LIMIT)
            ->map(fn ($s) => [
                'date' => $s->attendance_date,
                'subject' => $s->subject?->name ?? '—',
                'status' => $recordOf($s)?->status ?? 'unmarked',
            ]);

        // Assignments not yet submitted
        $assignments = Assignment::with('subject')
            ->where('class_id', $student->class_id)
            ->where('due_at', '>=', now())
            ->whereDoesntHave(
                'submissions',
                fn ($q) => $q->where('student_id', $student->id)
            )
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        // Notices
        $notices = Notice::with('author')
            ->visibleTo($student)
            ->latest()
            ->limit(4)
            ->get();

        return view('student.dashboard', [

            'greeting' => $this->greeting(),

            'threshold' => AttendanceRecord::threshold(),

            'stats' => $stats,

            'needed' => $needed,

            'present' => $stats['present'],

            'late' => $stats['late'],

            'absent' => $stats['absent'],

            'rate30' => $stats['rate'],

            'bySubject' => $bySubject,

            'recent' => $recent,

            'assignments' => $assignments,

            'notices' => $notices,

        ]);
    }

    // ==========================================
    // HELPER FUNCTIONS
    // ==========================================

    private function greeting(): string
    {
        $hour = now()->hour;

        $part = $hour < 12
            ? 'Good morning'
            : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $first = explode(' ', trim(Auth::user()->name))[0] ?? '';

        return trim("{$part}, {$first}");
    }

    private function classLabel($class): string
    {
        if (!$class) {
            return '—';
        }

        return ($class->faculty?->name ?? '—')
            . ' · Semester '
            . $class->semester;
    }

    /**
     * Students below the minimum attendance threshold.
     */
    private function atRisk($records): array
    {
        $all = collect($records)
            ->groupBy('student_id')
            ->map(fn ($g) => AttendanceRecord::tally($g))
            ->filter(fn ($t) => $t['at_risk'])
            ->sortBy('rate');

        $top = $all->take(self::LIST_LIMIT);

        $users = User::with('classroom.faculty')
            ->whereIn('id', $top->keys()->all())
            ->get()
            ->keyBy('id');

        $rows = $top->map(function ($t, $id) use ($users) {

            $u = $users->get($id);

            return [
                'name' => $u?->name ?? 'Unknown student',

                'class' => $this->classLabel($u?->classroom),

                'rate' => $t['rate'],

                'attended' => $t['attended'],

                'marked' => $t['marked'],
            ];

        })->values();

        return [$all->count(), $rows];
    }
}