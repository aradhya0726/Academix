@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

<style>
    .admin-dashboard {
        max-width: 1600px;
        margin: 0 auto;
    }

    .admin-dashboard .page-heading {
        font-size: clamp(1.55rem, 2vw, 2rem);
        font-weight: 780;
        letter-spacing: -.045em;
    }

    .admin-dashboard .eyebrow {
        color: var(--primary);
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .admin-dashboard .stat-grid {
        gap: .9rem;
        margin: 1.2rem 0 1.35rem;
    }

    .admin-dashboard .stat-card {
        border: 1px solid var(--border);
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .045);
        padding: 1.1rem 1.2rem;
    }

    .admin-dashboard .stat-value {
        font-size: clamp(1.55rem, 2vw, 2rem);
        font-weight: 780;
        letter-spacing: -.045em;
    }

    .admin-dashboard .stat-label {
        color: var(--text-secondary);
        font-size: .76rem;
        font-weight: 650;
    }

    .admin-dashboard .chart-grid {
        gap: 1rem;
        margin-bottom: 1rem !important;
    }

    .admin-dashboard .chart-card {
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.25rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .045);
    }

    .admin-dashboard .chart-header {
        margin-bottom: 1rem;
    }

    .admin-dashboard .chart-title {
        font-size: .98rem;
        font-weight: 760;
        letter-spacing: -.02em;
    }

    .admin-dashboard .chart-subtitle {
        font-size: .76rem;
        line-height: 1.5;
    }

    .admin-dashboard .progress {
        border-radius: 99px;
        background: rgba(100, 116, 139, .15);
    }

    .admin-dashboard .chart-card .border-bottom {
        border-color: var(--border) !important;
    }

    .admin-dashboard .btn {
        border-radius: 9px;
        font-weight: 650;
        padding: .58rem .85rem;
    }

    .admin-dashboard .chart-card canvas {
        max-height: 265px;
    }

    .admin-dashboard #facultySemesterChart {
        height: 300px !important;
        max-height: 300px;
    }

    @media(max-width: 767.98px) {
        .admin-dashboard .chart-card {
            padding: 1rem;
        }
    }
</style>

<div class="admin-dashboard">

@php

    $plural = fn ($n, $word) =>
        $n . ' ' . \Illuminate\Support\Str::plural($word, $n);

    $barTone = fn ($r) =>
        $r === null
            ? 'bg-secondary'
            : ($r >= $threshold
                ? 'bg-success'
                : ($r >= $threshold - 15
                    ? 'bg-warning'
                    : 'bg-danger'));

@endphp


{{-- PAGE HEADER --}}

<div class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-2">

    <div>
        <div class="eyebrow">Overview</div>

        <h1>{{ $greeting }}</h1>

        <div class="text-muted small mt-1">
            {{ now()->format('l, d F Y') }}
        </div>
    </div>

    <a href="{{ route('admin.attendance.reports') }}"
       class="btn btn-outline-primary">

        <i class="bi bi-file-earmark-spreadsheet me-1"></i>

        Attendance reports

    </a>

</div>


{{-- HOLIDAY NOTICE --}}

@if($isHoliday)

    <div class="alert alert-info py-2">

        <i class="bi bi-cup-hot me-1"></i>

        Today is a weekly holiday ({{ $holidayLabel }}).
        No attendance is expected.

    </div>

@endif


{{-- STATISTICS CARDS --}}

<div class="stat-grid">

    {{-- TOTAL USERS --}}

    <div class="stat-card">

        <div class="stat-top">
            <div class="stat-icon bg-users">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($totalUsers) }}
        </div>

        <div class="stat-label">
            Total Users
        </div>

    </div>


    {{-- TOTAL STUDENTS --}}

    <div class="stat-card">

        <div class="stat-top">
            <div class="stat-icon bg-students">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($totalStudents) }}
        </div>

        <div class="stat-label">
            Total Students
        </div>

    </div>


    {{-- TOTAL TEACHERS --}}

    <div class="stat-card">

        <div class="stat-top">
            <div class="stat-icon bg-teachers">
                <i class="bi bi-person-workspace"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($totalTeachers) }}
        </div>

        <div class="stat-label">
            Total Teachers
        </div>

    </div>


    {{-- TOTAL ADMINS --}}

    <div class="stat-card">

        <div class="stat-top">
            <div class="stat-icon bg-attendance">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($totalAdmins) }}
        </div>

        <div class="stat-label">
            Total Admins
        </div>

    </div>

</div>


{{-- ATTENDANCE AND FACULTY CHARTS --}}

<div class="chart-grid mb-4">

    {{-- ATTENDANCE BY FACULTY AND SEMESTER --}}

    <div class="chart-card">

        <div class="chart-header">

            <div>

                <h5 class="chart-title">
                    Attendance by Faculty &amp; Semester
                </h5>

                <div class="chart-subtitle">
                    Semester-wise attendance performance across faculties
                    · Last 30 days
                </div>

            </div>

        </div>

        @if(
            count($attendanceFacultyLabels) > 0 &&
            collect($attendanceSemesterDatasets)->contains(
                fn ($dataset) =>
                    collect($dataset['data'])->contains(
                        fn ($value) => $value !== null
                    )
            )
        )

            <canvas id="facultySemesterChart"></canvas>

        @else

            <p class="text-muted mb-0">

                No attendance records are available for faculty
                and semester comparisons in the last 30 days.

            </p>

        @endif

    </div>


    {{-- STUDENTS BY PROGRAM --}}

    <div class="chart-card">

        <div class="chart-header">

            <div>

                <h5 class="chart-title">
                    Students by Program
                </h5>

                <div class="chart-subtitle">
                    Enrolled students per faculty
                </div>

            </div>

        </div>

        @if(array_sum($facultyValues) > 0)

            <canvas id="facultyChart"></canvas>

        @else

            <p class="text-muted mb-0">
                No students are enrolled in a class yet.
            </p>

        @endif

    </div>

</div>


{{-- STUDENT RISK AND PENDING ATTENDANCE --}}

<div class="chart-grid mb-4">

    {{-- STUDENTS BELOW ATTENDANCE THRESHOLD --}}

    <div class="chart-card">

        <div class="chart-header">

            <div>

                <h5 class="chart-title">
                    Students below {{ $threshold }}%
                </h5>

                <div class="chart-subtitle">

                    Last 30 days · after at least
                    {{ $minSessions }} recorded classes

                </div>

            </div>

            @if($atRiskCount > 0)

                <span class="badge text-bg-danger">
                    {{ $atRiskCount }}
                </span>

            @endif

        </div>


        @forelse($atRisk as $row)

            <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-bottom">

                <div>

                    <div class="fw-semibold">
                        {{ $row['name'] }}
                    </div>

                    <div class="small text-muted">
                        {{ $row['class'] }}
                    </div>

                </div>

                <div class="text-end text-nowrap">

                    <div class="fw-semibold text-danger">
                        {{ $row['rate'] }}%
                    </div>

                    <div class="small text-muted">
                        {{ $row['attended'] }}
                        of
                        {{ $row['marked'] }}
                        attended
                    </div>

                </div>

            </div>

        @empty

            <p class="text-muted mb-0">
                No student is below the minimum.
            </p>

        @endforelse


        @if($atRiskCount > $atRisk->count())

            <div class="small text-muted pt-2">

                + {{ $atRiskCount - $atRisk->count() }}
                more students below {{ $threshold }}%

            </div>

        @endif

    </div>


    {{-- PENDING ATTENDANCE --}}

    <div class="chart-card">

        <div class="chart-header">

            <div>

                <h5 class="chart-title">
                    Not marked yet today
                </h5>

                <div class="chart-subtitle">
                    Active subjects with no saved attendance
                </div>

            </div>

            @if($pendingCount > 0)

                <span class="badge text-bg-warning">
                    {{ $pendingCount }}
                </span>

            @endif

        </div>


        @if($isHoliday)

            <p class="text-muted mb-0">
                Weekly holiday ({{ $holidayLabel }}).
            </p>

        @else

            @forelse($pending as $row)

                <div class="py-2 border-bottom">

                    <div class="fw-semibold">
                        {{ $row['subject'] }}
                    </div>

                    <div class="small text-muted">
                        {{ $row['class'] }} · {{ $row['teacher'] }}
                    </div>

                </div>

            @empty

                <p class="text-muted mb-0">
                    Every active subject has been marked today.
                </p>

            @endforelse


            @if($pendingCount > $pending->count())

                <div class="small text-muted pt-2">

                    + {{ $pendingCount - $pending->count() }} more

                </div>

            @endif

        @endif

    </div>

</div>




{{-- LATEST ATTENDANCE SESSIONS --}}

<div class="chart-card">

    <div class="chart-header">

        <div>

            <h5 class="chart-title">
                Latest sessions
            </h5>

            <div class="chart-subtitle">
                The six most recently saved attendance sessions
            </div>

        </div>

    </div>


    @forelse($recent as $row)

        <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-bottom">

            <div>

                <div class="fw-semibold">
                    {{ $row['subject'] }}
                </div>

                <div class="small text-muted">
                    {{ $row['class'] }} · {{ $row['teacher'] }}
                </div>

            </div>

            <div class="text-end text-nowrap">

                <div class="fw-semibold">

                    {{ $row['rate'] !== null
                        ? $row['rate'] . '%'
                        : '—'
                    }}

                </div>

                <div class="small text-muted">
                    {{ $row['date']->format('d M Y') }}
                </div>

            </div>

        </div>

    @empty

        <p class="text-muted mb-0">
            No attendance has been saved yet.
        </p>

    @endforelse

</div>

</div>

@endsection


{{-- CHART SCRIPTS --}}

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>

(function () {

    const palette = [
        '#2563EB',
        '#16A34A',
        '#F59E0B',
        '#DC2626',
        '#7C3AED',
        '#0891B2',
        '#DB2777',
        '#64748B'
    ];


    /*
    |--------------------------------------------------------------------------
    | ATTENDANCE BY FACULTY AND SEMESTER
    |--------------------------------------------------------------------------
    */

    const facultySemester = document.getElementById(
        'facultySemesterChart'
    );

    if (facultySemester) {

        const semesterColors = [
            '#2563EB',
            '#16A34A',
            '#F59E0B',
            '#DC2626',
            '#7C3AED',
            '#0891B2',
            '#DB2777',
            '#64748B'
        ];

        const semesterDatasets = @json($attendanceSemesterDatasets)
            .map(function (dataset, index) {

                return {

                    label: dataset.label,

                    data: dataset.data,

                    backgroundColor:
                        semesterColors[index % semesterColors.length],

                    borderRadius: 5,

                    maxBarThickness: 28

                };

            });


        new Chart(facultySemester, {

            type: 'bar',

            data: {

                labels: @json($attendanceFacultyLabels),

                datasets: semesterDatasets

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        position: 'bottom'
                    },

                    tooltip: {

                        callbacks: {

                            label: function (context) {

                                return context.dataset.label + ': ' +
                                    (
                                        context.parsed.y === null
                                            ? 'No records'
                                            : context.parsed.y + '%'
                                    );

                            }

                        }

                    }

                },

                scales: {

                    x: {

                        stacked: false,

                        grid: {
                            display: false
                        }

                    },

                    y: {

                        beginAtZero: true,

                        max: 100,

                        ticks: {

                            callback: function (value) {
                                return value + '%';
                            }

                        },

                        title: {

                            display: true,

                            text: 'Attendance rate'

                        }

                    }

                }

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | STUDENTS BY PROGRAM
    |--------------------------------------------------------------------------
    */

    const faculty = document.getElementById('facultyChart');

    if (faculty) {

        new Chart(faculty, {

            type: 'doughnut',

            data: {

                labels: @json($facultyLabels),

                datasets: [{

                    data: @json($facultyValues),

                    backgroundColor: palette,

                    borderWidth: 0

                }]

            },

            options: {

                cutout: '65%',

                plugins: {

                    legend: {
                        position: 'bottom'
                    }

                }

            }

        });

    }


    

})();

</script>

@endpush