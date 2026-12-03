@extends('layouts.app')

@section('page-title', 'Assignments')

@section('content')

@php
    $semesterGroups = $assignments->getCollection()
        ->groupBy(function ($assignment) {
            return $assignment->classroom?->semester ?? 0;
        })
        ->sortKeysDesc();
@endphp

<div class="content-panel">

    {{-- PAGE HEADER --}}
    <div class="mb-4">
        <div class="eyebrow">Academic Work</div>

        <h1 class="page-title mb-1">My Assignments</h1>

        <p class="text-muted mb-0">
            View your current and previous-semester assignments and track your submissions.
        </p>
    </div>

    {{-- CURRENT SEMESTER INFORMATION --}}
    @if($currentSemester)
        <div class="alert alert-info d-flex align-items-start gap-3 mb-4">
            <i class="bi bi-info-circle-fill fs-5 mt-1"></i>

            <div>
                <strong>Current Semester: {{ $currentSemester }}</strong>

                <div class="small mt-1">
                    Assignments from your current semester are available for submission.
                    Previous-semester assignments remain available for viewing and downloading,
                    but cannot be submitted or replaced after promotion.
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning mb-4">
            <i class="bi bi-exclamation-triangle me-1"></i>

            Your current class has not been assigned.
            Assignment access is currently unavailable.
        </div>
    @endif

    {{-- SUCCESS ALERT --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-start gap-3 mb-4"
             role="alert">

            <i class="bi bi-check-circle-fill fs-5 mt-1"></i>

            <div>
                <strong>Submission successful!</strong>
                <div>{{ session('success') }}</div>
            </div>

            <button type="button"
                    class="btn-close ms-auto"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>
        </div>
    @endif

    {{-- ERROR ALERT --}}
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-3 mb-4"
             role="alert">

            <i class="bi bi-exclamation-circle-fill fs-5 mt-1"></i>

            <div>
                <strong>Unable to submit assignment</strong>
                <div>{{ session('error') }}</div>
            </div>

            <button type="button"
                    class="btn-close ms-auto"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>
        </div>
    @endif

    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4"
             role="alert">

            <strong>Please check the following:</strong>

            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>
        </div>
    @endif

    {{-- SUBJECT FILTER --}}
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="mb-1">
                <i class="bi bi-funnel text-primary me-2"></i>
                Filter by subject
            </h5>

            <small class="text-muted">
                Select a subject to view its assignments across your semesters.
            </small>
        </div>

        <div class="card-body">

            <form method="GET"
                  action="{{ route('student.assignment.list') }}">

                <div class="row g-3 align-items-end">

                    <div class="col-md-6 col-lg-5">

                        <label for="subject_id"
                               class="form-label fw-semibold">
                            Subject
                        </label>

                        <select name="subject_id"
                                id="subject_id"
                                class="form-select">

                            <option value="">All subjects</option>

                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}"
                                    @selected((string) $subjectId === (string) $subject->id)>
                                    {{ $subject->name }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    <div class="col-md-auto d-flex gap-2">

                        <button type="submit"
                                class="btn btn-primary">
                            <i class="bi bi-search me-1"></i>
                            Apply
                        </button>

                        <a href="{{ route('student.assignment.list') }}"
                           class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>
    </div>

    {{-- ASSIGNMENT RECORDS --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <div>
                    <h5 class="mb-1">Assignment Records</h5>

                    <small class="text-muted">
                        {{ number_format($assignments->total()) }}
                        assignments found
                    </small>
                </div>

                <span class="badge bg-primary-subtle text-primary px-3 py-2">
                    {{ $assignments->total() }} results
                </span>

            </div>

        </div>

        <div class="card-body">

            @if($assignments->count())

                @foreach($semesterGroups as $semester => $semesterAssignments)

                    @php
                        $isCurrentSemesterGroup = $currentSemester
                            && (int) $semester === (int) $currentSemester;
                    @endphp

                    {{-- SEMESTER SECTION --}}
                    <div class="{{ !$loop->first ? 'mt-4 pt-3 border-top' : '' }}">

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                            <div>
                                <h5 class="mb-1">
                                    @if($semester)
                                        Semester {{ $semester }}
                                    @else
                                        Unassigned Semester
                                    @endif
                                </h5>

                                <small class="text-muted">
                                    {{ $semesterAssignments->count() }}
                                    {{ \Illuminate\Support\Str::plural('assignment', $semesterAssignments->count()) }}
                                </small>
                            </div>

                            @if($isCurrentSemesterGroup)
                                <span class="badge bg-success px-3 py-2">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Current Semester
                                </span>
                            @else
                                <span class="badge bg-secondary px-3 py-2">
                                    <i class="bi bi-lock-fill me-1"></i>
                                    Previous Semester — Read Only
                                </span>
                            @endif

                        </div>

                        @if(!$isCurrentSemesterGroup)
                            <div class="alert alert-light border d-flex align-items-start gap-2 py-2 mb-3">
                                <i class="bi bi-lock-fill text-secondary mt-1"></i>

                                <small class="text-muted">
                                    You can view assignment details, attachments and your previous submissions.
                                    Submitting or replacing work is disabled for this semester.
                                </small>
                            </div>
                        @endif

                        <div class="table-responsive">

                            <table class="table table-hover align-middle mb-0">

                                <thead class="table-light">
                                    <tr>
                                        <th>Assignment</th>
                                        <th>Subject</th>
                                        <th>Teacher</th>
                                        <th>Due date</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($semesterAssignments as $a)

                                        @php
                                            $submission = $a->submissions->first();

                                            $canSubmit = (int) $a->class_id ===
                                                (int) auth()->user()->class_id;
                                        @endphp

                                        <tr>

                                            {{-- ASSIGNMENT --}}
                                            <td>

                                                <div class="fw-semibold">
                                                    {{ $a->title }}
                                                </div>

                                                @if($a->attachment)
                                                    <small class="text-muted">
                                                        <i class="bi bi-paperclip me-1"></i>
                                                        Attachment available
                                                    </small>
                                                @endif

                                            </td>

                                            {{-- SUBJECT --}}
                                            <td>
                                                {{ $a->subject->name ?? '—' }}
                                            </td>

                                            {{-- TEACHER --}}
                                            <td>
                                                {{ $a->teacher->name ?? '—' }}
                                            </td>

                                            {{-- DUE DATE --}}
                                            <td>

                                                <div>
                                                    {{ $a->due_at->format('d M Y') }}
                                                </div>

                                                <small class="text-muted">
                                                    {{ $a->due_at->format('h:i A') }}
                                                </small>

                                            </td>

                                            {{-- SUBMISSION STATUS --}}
                                            <td>

                                                @if($submission)

                                                    @if($submission->isLateFor($a))
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="bi bi-clock-history me-1"></i>
                                                            Submitted late
                                                        </span>
                                                    @else
                                                        <span class="badge bg-success">
                                                            <i class="bi bi-check-circle me-1"></i>
                                                            Submitted on time
                                                        </span>
                                                    @endif

                                                @elseif($a->due_at->isPast())

                                                    <span class="badge bg-danger">
                                                        <i class="bi bi-x-circle me-1"></i>
                                                        Not submitted
                                                    </span>

                                                @else

                                                    <span class="badge bg-secondary">
                                                        <i class="bi bi-hourglass-split me-1"></i>
                                                        Pending
                                                    </span>

                                                @endif

                                                @if(!$canSubmit)
                                                    <div class="mt-1">
                                                        <small class="text-muted">
                                                            <i class="bi bi-lock-fill me-1"></i>
                                                            Read only
                                                        </small>
                                                    </div>
                                                @endif

                                            </td>

                                            {{-- ACTION --}}
                                            <td class="text-end">

                                                <a href="{{ route('student.assignment.show', $a->id) }}"
                                                   class="btn btn-sm btn-outline-primary">

                                                    <i class="bi bi-eye me-1"></i>
                                                    View

                                                </a>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    </div>

                @endforeach

                {{-- PAGINATION --}}
                <div class="mt-4">

                    {{ $assignments->links('pagination::bootstrap-5') }}

                </div>

            @else

                {{-- EMPTY STATE --}}
                <div class="text-center py-5 px-3">

                    <div class="mb-3">
                        <i class="bi bi-clipboard-x text-muted"
                           style="font-size:42px;"></i>
                    </div>

                    <h5>No assignments found</h5>

                    <p class="text-muted mb-3">
                        There are no assignments matching your selected subject.
                    </p>

                    <a href="{{ route('student.assignment.list') }}"
                       class="btn btn-outline-primary btn-sm">

                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        View all assignments

                    </a>

                </div>

            @endif

        </div>
    </div>

</div>

@endsection