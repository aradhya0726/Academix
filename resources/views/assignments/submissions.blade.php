
@extends('layouts.app')

@section('page-title', 'Submissions')

@section('content')

<style>
    .submission-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
        border-radius: 10px;
    }

    .submission-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
    }

    .submission-table th {
        padding: 10px 7px;
        background: #f8fafc;
        color: #475569;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .02em;
        white-space: normal;
        overflow-wrap: anywhere;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
        line-height: 1.3;
    }

    .submission-table td {
        padding: 9px 7px;
        font-size: 11px;
        color: #334155;
        vertical-align: middle;
        border-bottom: 1px solid #edf0f4;
        overflow-wrap: break-word;
        word-break: normal;
        min-width: 0;
    }

    .submission-table tbody tr:last-child td { border-bottom: 0; }
    .submission-table tbody tr:hover { background: #f8fafc; }
    .submission-table .student-name {
        font-weight: 600;
        color: #1e293b;
        overflow-wrap: break-word;
    }
    .submission-table .status-cell { text-align: center; }
    .submission-table .date-cell { font-size: 10px; line-height: 1.35; }
    .submission-table .badge {
        display: inline-block;
        white-space: normal;
        line-height: 1.2;
        font-size: 9px;
        padding: 4px 6px;
    }

    .submission-file {
        display: grid;
        grid-template-columns: 26px minmax(0, 1fr);
        align-items: center;
        gap: 5px;
        min-width: 0;
    }
    .submission-file-icon {
        width: 26px;
        height: 26px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
        border-radius: 6px;
        font-size: 13px;
    }
    .submission-file-info { min-width: 0; }
    .submission-file-name {
        display: block;
        font-weight: 600;
        color: #1e293b;
        font-size: 10px;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }
    .submission-file-meta { color: #94a3b8; font-size: 9px; }
    .submission-file-actions {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: nowrap;
    }
    .submission-file-actions .btn {
        font-size: 9px;
        font-weight: 600;
        padding: 4px 5px;
        border-radius: 5px;
        white-space: nowrap;
        line-height: 1.2;
    }

    .submission-note {
        color: #64748b;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .submission-remark-form {
        width: 100%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .submission-remark-form textarea {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 54px;
        height: 54px;
        padding: 6px 7px;
        box-sizing: border-box;
        resize: vertical;
        font-size: 10px;
        line-height: 1.3;
    }
    .submission-remark-form .btn {
        align-self: flex-start;
        width: auto;
        max-width: 100%;
        padding: 5px 8px;
        font-size: 10px;
        white-space: nowrap;
        line-height: 1.2;
    }
    .submission-table td.remark-cell { min-width: 0; }

    .submission-status-form {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 5px;
        min-width: 0;
    }
    .submission-status-form .form-select {
        flex: 1 1 auto;
        width: 1%;
        min-width: 0;
        padding: 5px 20px 5px 6px;
        font-size: 10px;
    }
    .submission-status-form .btn {
        flex: 0 0 auto;
        padding: 5px 7px;
        font-size: 10px;
    }

    .admin-feedback { white-space: pre-line; line-height: 1.45; overflow-wrap: anywhere; }
    .admin-feedback-date { display: block; margin-top: 6px; color: #94a3b8; font-size: 9px; }

    /* On smaller screens preserve readable controls and allow scrolling. */
    @media (max-width: 991.98px) {
        .submission-table-wrap { overflow-x: auto; }
        .submission-table { min-width: 1050px; }
    }

    @media (max-width: 575.98px) {
        .submission-table { min-width: 1050px; }
        .submission-table th, .submission-table td { padding: 8px 6px; }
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
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please check your input:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">

            @if ($students->count())

                <div class="submission-table-wrap">

                    <table class="table table-striped submission-table">

                        <colgroup>
                            @if ($mode === 'teacher')
                                <col style="width: 14%">
                                <col style="width: 8%">
                                <col style="width: 11%">
                                <col style="width: 18%">
                                <col style="width: 13%">
                                <col style="width: 22%">
                                <col style="width: 14%">
                            @elseif ($mode === 'admin')
                                <col style="width: 17%">
                                <col style="width: 10%">
                                <col style="width: 12%">
                                <col style="width: 22%">
                                <col style="width: 15%">
                                <col style="width: 24%">
                            @else
                                <col style="width: 20%">
                                <col style="width: 12%">
                                <col style="width: 16%">
                                <col style="width: 30%">
                                <col style="width: 22%">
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
    <th>Teacher's Remark</th>
    <th>Change status</th>
@elseif ($mode === 'admin')
    <th>Teacher's Feedback</th>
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

                                        {{-- Teacher's remark for this student's submitted file --}}
                                        <td class="remark-cell">
                                            @if ($sub)
                                                <form action="{{ route('teacher.assignment.submission.remark', $sub->id) }}"
                                                      method="POST"
                                                      class="submission-remark-form">
                                                    @csrf

                                                    <textarea
                                                        name="teacher_remark"
                                                        class="form-control form-control-sm mb-2"
                                                        rows="3"
                                                        maxlength="5000"
                                                        required
                                                        placeholder="Write feedback for this student..."
                                                    >{{ $sub->teacher_remark }}</textarea>

                                                    @if ($sub->remarked_at)
                                                        <div class="text-muted mb-2" style="font-size: 10px;">
                                                            Last updated: {{ $sub->remarked_at->format('d M Y, h:i A') }}
                                                        </div>
                                                    @endif

                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        @if ($sub->teacher_remark)
                                                            <i class="bi bi-pencil-square"></i> Update Remark
                                                        @else
                                                            <i class="bi bi-chat-left-text"></i> Save Remark
                                                        @endif
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted">Not submitted</span>
                                            @endif
                                        </td>

                                        {{-- Existing submission status control --}}
                                        <td>
                                            @if ($sub)
                                                <form action="{{ route('teacher.assignment.submission.status', $sub->id) }}"
                                                      method="POST"
                                                      class="submission-status-form">
                                                    @csrf

                                                    <select name="status" class="form-select form-select-sm">
                                                        <option value="auto" {{ !$sub->status_override ? 'selected' : '' }}>
                                                            Auto
                                                        </option>
                                                        <option value="on_time" {{ $sub->status_override === 'on_time' ? 'selected' : '' }}>
                                                            On time
                                                        </option>
                                                        <option value="late" {{ $sub->status_override === 'late' ? 'selected' : '' }}>
                                                            Late
                                                        </option>
                                                    </select>

                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        Save
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>

                                    @elseif ($mode === 'admin')

                                        {{-- Admin can view teacher feedback but cannot edit it --}}
                                        <td class="remark-cell">
                                            @if ($sub && $sub->teacher_remark)
                                                <div class="admin-feedback">{{ $sub->teacher_remark }}</div>

                                                @if ($sub->remarked_at)
                                                    <small class="admin-feedback-date">Last updated: {{ $sub->remarked_at->format('d M Y, h:i A') }}</small>
                                                @endif
                                            @elseif ($sub)
                                                <span class="text-muted">Awaiting feedback</span>
                                            @else
                                                <span class="text-muted">Not submitted</span>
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
