@extends('layouts.app')

@section('title', 'My Attendance')

@section('content')
@php
    use Carbon\Carbon;
    use Illuminate\Support\Str;

    $today     = Carbon::today();
    $todayDate = $today->toDateString();

    $fromValue = old('from', $from);
    $toValue   = old('to', $to);

    $fromLabel = Carbon::parse($fromValue)->format('d M Y');
    $toLabel   = Carbon::parse($toValue)->format('d M Y');

    $tone = fn ($r) => $r >= $minimum
        ? ''
        : ($r >= $minimum - 15 ? 'is-warn' : 'is-low');

    $indexUrl = route('student.attendance.index');

    $presets = [
        'This month'   => [$today->copy()->startOfMonth()->toDateString(), $todayDate],
        'Last 30 days' => [$today->copy()->subDays(29)->toDateString(), $todayDate],
        'Last 90 days' => [$today->copy()->subDays(89)->toDateString(), $todayDate],
    ];

    $activePreset = collect($presets)
        ->filter(fn ($r) => $fromValue === $r[0] && $toValue === $r[1])
        ->keys()
        ->first();

    // Prepare attendance history items.
    $items = $sessions instanceof \Illuminate\Pagination\AbstractPaginator
        ? $sessions->getCollection()
        : collect($sessions);

    // Download is available only when attendance records exist.
    $hasAttendanceRecords = $items->isNotEmpty();

    // Show Remarks column only when at least one record has a remark.
    $hasRemarks = $items->contains(
        fn ($s) => filled($s->records->first()?->remarks)
    );

    $colCount = $hasRemarks ? 4 : 3;

    // Calculate attendance separately for each subject.
    $bySubject = $items
        ->groupBy(fn ($s) => $s->subject?->name ?? 'Unknown subject')
        ->map(function ($group) {
            $marked = 0;
            $attendedCount = 0;

            foreach ($group as $s) {
                $status = $s->records->first()?->status;

                if (! $status) {
                    continue;
                }

                $marked++;

                if (in_array($status, ['present', 'late'], true)) {
                    $attendedCount++;
                }
            }

            return [
                'attended' => $attendedCount,
                'marked'   => $marked,
                'rate'     => $marked > 0
                    ? round($attendedCount / $marked * 100)
                    : null,
            ];
        })
        ->sortKeys();
@endphp

@include('attendance._styles')

<div class="container-fluid py-4 att-page">

    {{-- Page heading --}}
    <div class="att-head">
        <div>
            <h2 class="page-heading">My Attendance</h2>
            <p>Track your subject-wise attendance and download a report for any date range.</p>
        </div>
    </div>

    {{-- Previous semester attendance lock notice --}}
    @if($currentSemester)
        <div class="alert alert-info d-flex align-items-start gap-3 mb-4">
            <i class="bi bi-lock-fill fs-4"></i>

            <div>
                <strong>Current Semester: {{ $currentSemester }}</strong>

                <div class="small mt-1">
                    Your attendance page displays records for your current class only.
                    Previous-semester attendance records are locked after promotion
                    and are not available for viewing or downloading.
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning mb-4">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Your current class has not been assigned. Attendance records are
            currently unavailable.
        </div>
    @endif

    {{-- Attendance overview --}}
    <section class="row g-3 mb-4" aria-label="Attendance overview">
        @foreach([
            ['label' => 'Attendance rate', 'value' => number_format($percentage, 1).'%', 'icon' => 'bi-speedometer2', 'tone' => 'tone-neutral'],
            ['label' => 'Present', 'value' => $present, 'icon' => 'bi-check-circle', 'tone' => 'tone-present'],
            ['label' => 'Late', 'value' => $late, 'icon' => 'bi-clock-history', 'tone' => 'tone-late'],
            ['label' => 'Absent', 'value' => $absent, 'icon' => 'bi-x-circle', 'tone' => 'tone-absent'],
        ] as $metric)
            <div class="col-6 col-xl-3">
                <div class="att-card att-card-pad h-100">
                    <div class="att-stat">
                        <div class="att-stat-icon {{ $metric['tone'] }}">
                            <i class="bi {{ $metric['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="att-stat-value">{{ $metric['value'] }}</div>
                            <div class="att-stat-label">{{ $metric['label'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Success message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error message --}}
    @if(session('error'))
        <div class="alert alert-warning">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation errors --}}
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following:</strong>

            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Date range filter and download --}}
    <div class="att-card att-card-pad mb-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="att-card-title mb-0">Date range</h5>

            <div class="att-chips">
                @foreach($presets as $label => [$f, $t])
                    <a
                        class="att-chip {{ $activePreset === $label ? 'is-active' : '' }}"
                        href="{{ $indexUrl }}?from={{ $f }}&to={{ $t }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <form method="GET" action="{{ $indexUrl }}" class="att-toolbar">

            <div class="att-field">
                <label class="form-label" for="att-from">From</label>

                <input
                    id="att-from"
                    type="date"
                    class="form-control"
                    name="from"
                    value="{{ $fromValue }}"
                    max="{{ $todayDate }}"
                    required
                >
            </div>

            <div class="att-field">
                <label class="form-label" for="att-to">To</label>

                <input
                    id="att-to"
                    type="date"
                    class="form-control"
                    name="to"
                    value="{{ $toValue }}"
                    max="{{ $todayDate }}"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-arrow-repeat me-1"></i>
                Update
            </button>

            @if($hasAttendanceRecords)
                <a
                    class="btn btn-outline-success text-nowrap"
                    href="{{ route('student.attendance.export', [
                        'from' => $fromValue,
                        'to' => $toValue
                    ]) }}"
                >
                    <i class="bi bi-download me-1"></i>
                    Download
                </a>
            @endif

        </form>

        <p class="small text-muted mt-3 mb-0">
            You can select today or any previous date. Future dates are not allowed.
            For a single day, set From and To to the same date.
        </p>

    </div>

    {{-- Subject-wise attendance --}}
    <div class="att-card att-card-pad mb-4">

        <h5 class="att-card-title mb-3">
            Attendance by Subject
        </h5>

        @forelse($bySubject as $name => $s)

            <div class="att-list-row">

                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-2">

                    <div class="fw-semibold">
                        {{ $name }}
                    </div>

                    <div class="fw-semibold" style="font-variant-numeric: tabular-nums;">
                        {{ $s['rate'] !== null ? $s['rate'].'%' : '—' }}
                    </div>

                </div>

                <div
                    class="att-meter {{ $s['rate'] !== null ? $tone($s['rate']) : '' }}"
                    role="img"
                    aria-label="{{ $name }} attendance {{ $s['rate'] ?? 0 }} percent"
                >
                    <i style="width: {{ $s['rate'] ?? 0 }}%"></i>
                </div>

                <span class="att-sub mt-1">
                    {{ $s['attended'] }} of {{ $s['marked'] }}
                    {{ Str::plural('class', $s['marked']) }} attended
                </span>

            </div>

        @empty

            <div class="att-empty">
                <i class="bi bi-journal-x"></i>
                <strong>No subjects yet</strong>
                Subject percentages will appear once attendance is recorded.
            </div>

        @endforelse

    </div>

    {{-- Attendance history --}}
    <div class="row g-3">

        <div class="col-12">

            <div class="att-card overflow-hidden h-100">

                <div class="att-card-pad d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">

                    <h5 class="att-card-title mb-0">
                        Attendance history
                    </h5>

                    <span class="small text-muted">
                        {{ $fromLabel }} to {{ $toLabel }}
                        &nbsp;|&nbsp;
                        {{ $marked }} {{ Str::plural('class', $marked) }}
                    </span>

                </div>

                <div class="table-responsive">

                    <table class="table att-table align-middle">

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Status</th>

                                @if($hasRemarks)
                                    <th>Remarks</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($items as $item)

                                @php
                                    $record = $item->records->first();

                                    $status = $record?->status ?? 'unmarked';

                                    $pill = match ($status) {
                                        'present' => ['present', 'Present'],
                                        'late'    => ['late', 'Late'],
                                        'absent'  => ['absent', 'Absent'],
                                        default   => ['none', 'Not recorded'],
                                    };
                                @endphp

                                <tr>

                                    <td class="text-nowrap">
                                        {{ $item->attendance_date->format('d M Y') }}

                                        <span class="att-sub">
                                            {{ $item->attendance_date->format('l') }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $item->subject?->name ?? '—' }}
                                    </td>

                                    <td>
                                        <span class="att-pill {{ $pill[0] }}">
                                            {{ $pill[1] }}
                                        </span>
                                    </td>

                                    @if($hasRemarks)
                                        <td class="text-muted">
                                            {{ $record?->remarks ?: '—' }}
                                        </td>
                                    @endif

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="{{ $colCount }}">

                                        <div class="att-empty">
                                            <i class="bi bi-calendar2-x"></i>

                                            <strong>No classes in this range</strong>

                                            Pick a wider date range to see more of your attendance.
                                        </div>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Unmarked attendance information --}}
                @if($unmarked > 0)

                    <div class="att-card-pad border-top small text-muted">

                        {{ $unmarked }}
                        {{ Str::plural('class', $unmarked) }}
                        in this range
                        {{ $unmarked === 1 ? 'has' : 'have' }}
                        no attendance record for you yet.

                    </div>

                @endif

            </div>

        </div>

    </div>

</div>

@endsection
