
@extends('layouts.app')

@section('page-title', 'Submissions')

@section('content')

<style>
    .submission-table-wrap {
        width: 100%;
        overflow-x: auto;
        border-radius: 10px;
    }

    .submission-table {
        width: 100%;
        min-width: 1050px;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 0;
    }

    .submission-table th {
        padding: 15px 12px;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        white-space: nowrap;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .submission-table td {
        padding: 13px 12px;
        font-size: 13px;
        color: #334155;
        vertical-align: middle;
        border-bottom: 1px solid #edf0f4;
        overflow-wrap: anywhere;
    }

    .submission-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .submission-table tbody tr:hover {
        background: #f8fafc;
    }

    .submission-table .student-name {
        font-weight: 600;
        color: #1e293b;
    }

    .submission-table .status-cell {
        text-align: center;
        white-space: nowrap;
    }

    .submission-table .date-cell {
        white-space: nowrap;
        font-size: 12px;
    }

    .submission-file {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
    }

    .submission-file-icon {
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        font-size: 17px;
    }

    .submission-file-info {
        min-width: 0;
        flex: 1;
    }

    .submission-file-name {
        display: block;
        font-weight: 600;
        color: #1e293b;
        font-size: 12px;
        overflow-wrap: anywhere;
        line-height: 1.4;
    }

    .submission-file-meta {
        color: #94a3b8;
        font-size: 11px;
    }

    .submission-file-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
        flex-wrap: wrap;
    }

    .submission-file-actions .btn {
        font-size: 11px;
        font-weight: 600;
        padding: 6px 9px;
        border-radius: 6px;
        white-space: nowrap;
    }

    .submission-note {
        color: #64748b;
        line-height: 1.5;
    }

    .submission-status-form {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .submission-status-form .form-select {
        min-width: 0;
        font-size: 12px;
    }

    .submission-status-form .btn {
        flex-shrink: 0;
    }

    @media (max-width: 768px) {
        .submission-table {
            min-width: 1050px;
        }
    }
</style>

<div class="content-panel">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h1 class="page-title">{{ $assignment->title }}</h1>

            <p class="text-muted mb-0">
                {{ $assignment->subject->name ?? '' }} &middot;
                {{ $assignment->classroom->faculty->name ?? '' }} /
                Sem {{ $assignment->classroom->semester ?? '' }}
                &middot;
                {{ $assignment->batch_year ? $assignment->batch_year . ' batch' : 'Batch not assigned' }}
                &middot;
                Due {{ $assignment->due_at->format('d M Y, h:i A') }}
            </p>
        </div>

        <a href="{{ route($mode . '.assignment.list') }}"
           class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">

            @if ($students->count())

                <div class="submission-table-wrap">

                    <table class="table table-striped submission-table">

                        <colgroup>
                            @if ($mode === 'teacher')
                                <col style="width: 15%">
                                <col style="width: 10%">
                                <col style="width: 18%">
                                <col style="width: 32%">
                                <col style="width: 10%">
                                <col style="width: 15%">
                            @else
                                <col style="width: 17%">
                                <col style="width: 11%">
                                <col style="width: 19%">
                                <col style="width: 34%">
                                <col style="width: 19%">
                            @endif
                        </colgroup>

                        <thead>
                            <tr>
                                <th>Student</th>
                                <th class="text-center">Status</th>
                                <th>Submitted</th>
                                <th>File</th>
                                <th>Note</th>

                                @if ($mode === 'teacher')
                                    <th>Change status</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($students as $student)

                                @php
                                    $sub = $submissions->get($student->id);
                                @endphp

                                <tr>

                                    <td class="student-name">
                                        {{ $student->name }}
                                    </td>

                                    <td class="status-cell">

                                        @if ($sub)

                                            @if ($sub->isLateFor($assignment))
                                                <span class="badge bg-warning text-dark">Late</span>
                                            @else
                                                <span class="badge bg-success">On time</span>
                                            @endif

                                            @if ($sub->status_override)
                                                <div class="text-muted mt-1" style="font-size:10px;">
                                                    Set by teacher
                                                </div>
                                            @endif

                                        @elseif ($assignment->due_at->isPast())

                                            <span class="badge bg-danger">Not submitted</span>

                                        @else

                                            <span class="badge bg-secondary">Pending</span>

                                        @endif

                                    </td>

                                    <td class="date-cell">
                                        {{ $sub ? $sub->submitted_at->format('d M Y, h:i A') : '-' }}
                                    </td>

                                    <td>

                                        @if ($sub)

                                            <div class="submission-file">

                                                <div class="submission-file-icon">
                                                    <i class="bi bi-file-earmark-text"></i>
                                                </div>

                                                <div class="submission-file-info">
                                                    <span class="submission-file-name">
                                                        {{ $sub->file_name }}
                                                    </span>
                                                    <span class="submission-file-meta">
                                                        Submitted file
                                                    </span>
                                                </div>

                                                <div class="submission-file-actions">

                                                    @if (\App\Http\Controllers\AssignmentDownloadController::canPreview($sub->file_name))

                                                        <a href="{{ route('assignment.submission.preview', $sub->id) }}"
                                                           target="_blank"
                                                           rel="noopener"
                                                           class="btn btn-outline-secondary">
                                                            <i class="bi bi-eye"></i>
                                                            Preview
                                                        </a>

                                                    @endif

                                                    <a href="{{ route('assignment.submission.download', $sub->id) }}"
                                                       class="btn btn-primary">
                                                        <i class="bi bi-download"></i>
                                                        Download
                                                    </a>

                                                </div>

                                            </div>

                                        @else

                                            <span class="text-muted">-</span>

                                        @endif

                                    </td>

                                    <td class="submission-note">
                                        {{ $sub->note ?? '-' }}
                                    </td>

                                    @if ($mode === 'teacher')

                                        <td>

                                            @if ($sub)

                                                <form action="{{ route('teacher.assignment.submission.status', $sub->id) }}"
                                                      method="POST"
                                                      class="submission-status-form">

                                                    @csrf

                                                    <select name="status"
                                                            class="form-select form-select-sm">

                                                        <option value="auto"
                                                            {{ !$sub->status_override ? 'selected' : '' }}>
                                                            Auto
                                                        </option>

                                                        <option value="on_time"
                                                            {{ $sub->status_override === 'on_time' ? 'selected' : '' }}>
                                                            On time
                                                        </option>

                                                        <option value="late"
                                                            {{ $sub->status_override === 'late' ? 'selected' : '' }}>
                                                            Late
                                                        </option>

                                                    </select>

                                                    <button type="submit"
                                                            class="btn btn-sm btn-primary">
                                                        Save
                                                    </button>

                                                </form>

                                            @else

                                                <span class="text-muted">-</span>

                                            @endif

                                        </td>

                                    @endif

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <div style="padding:40px 20px;text-align:center;color:#64748B;">

                    @if (!$assignment->batch_year)

                        This assignment has no enrollment batch assigned, so students from other batches are hidden to prevent mixed reports.

                    @else

                        No students are enrolled in the {{ $assignment->batch_year }} batch for this class.

                    @endif

                </div>

            @endif

        </div>
    </div>

</div>

@endsection
