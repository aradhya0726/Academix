@extends('layouts.app')

@section('page-title', 'Assignment')

@section('content')

@php
    $canSubmit = (int) $assignment->class_id ===
        (int) auth()->user()->class_id;
@endphp

<div class="content-panel">

    {{-- PAGE HEADER --}}
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">

        <div>

            <h1 class="page-title">
                {{ $assignment->title }}
            </h1>

            <p class="text-muted mb-2">

                {{ $assignment->subject->name ?? '' }}
                &middot;
                {{ $assignment->teacher->name ?? '' }}
                &middot;
                Due {{ $assignment->due_at->format('d M Y, h:i A') }}

                @if($assignment->due_at->isPast())
                    <span class="badge bg-danger">Past due</span>
                @endif

            </p>

            <div class="d-flex flex-wrap gap-2">

                @if($assignment->classroom?->semester)

                    <span class="badge bg-info-subtle text-info-emphasis">
                        Semester {{ $assignment->classroom->semester }}
                    </span>

                    @if($canSubmit)
                        <span class="badge bg-success">
                            <i class="bi bi-check-circle me-1"></i>
                            Current Semester Assignment
                        </span>
                    @else
                        <span class="badge bg-secondary">
                            <i class="bi bi-lock-fill me-1"></i>
                            Previous Semester — Read Only
                        </span>
                    @endif

                @endif

                <span class="badge bg-light text-dark border">
                    Batch {{ $assignment->batch_year }}
                </span>

            </div>

        </div>

        <a href="{{ route('student.assignment.list') }}"
           class="btn btn-outline-primary">

            <i class="bi bi-arrow-left"></i>
            Assignments

        </a>

    </div>

    {{-- SUCCESS MESSAGE --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"
             role="alert">

            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>
    @endif

    {{-- ERROR MESSAGE --}}
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"
             role="alert">

            <i class="bi bi-exclamation-circle-fill me-2"></i>
            {{ session('error') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>
    @endif

    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show"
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

    {{-- PREVIOUS SEMESTER READ-ONLY NOTICE --}}
    @if(!$canSubmit)

        <div class="alert alert-info d-flex align-items-start gap-3 mb-4">

            <i class="bi bi-lock-fill fs-4 mt-1"></i>

            <div>
                <strong>Previous-Semester Assignment — Read Only</strong>

                <div class="small mt-1">
                    You can view the assignment instructions, preview or download
                    its attachment, and access your existing submission and teacher
                    feedback. Submitting new work or replacing an existing submission
                    is disabled after promotion.
                </div>
            </div>

        </div>

    @endif

    {{-- ASSIGNMENT INSTRUCTIONS --}}
    <div class="card mb-4">

        <div class="card-header">
            <h3 class="card-title mb-0">
                Instructions
            </h3>
        </div>

        <div class="card-body">

            @if($assignment->description)

                <p style="white-space:pre-line;">
                    {{ $assignment->description }}
                </p>

            @else

                <p class="text-muted">
                    No description provided.
                </p>

            @endif

            {{-- ASSIGNMENT ATTACHMENT --}}
            @if($assignment->attachment)

                <hr>

                <div class="mb-2 fw-semibold">
                    <i class="bi bi-paperclip me-1"></i>
                    Assignment Attachment
                </div>

                <div class="d-flex flex-wrap gap-2">

                    @if(\App\Http\Controllers\AssignmentDownloadController::canPreview($assignment->attachment_name))

                        <a href="{{ route('assignment.attachment.preview', $assignment->id) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-outline-secondary">

                            <i class="bi bi-eye me-1"></i>
                            Preview

                        </a>

                    @endif

                    <a href="{{ route('assignment.attachment.download', $assignment->id) }}"
                       class="btn btn-sm btn-outline-secondary">

                        <i class="bi bi-download me-1"></i>
                        Download {{ $assignment->attachment_name }}

                    </a>

                </div>

            @endif

        </div>
    </div>

    {{-- YOUR SUBMISSION --}}
    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

            <h3 class="card-title mb-0">
                Your Submission
            </h3>

            @if($submission)

                @if($submission->isLateFor($assignment))
                    <span class="badge bg-warning text-dark">
                        Submitted late
                    </span>
                @else
                    <span class="badge bg-success">
                        Submitted on time
                    </span>
                @endif

            @elseif($assignment->due_at->isPast())

                <span class="badge bg-danger">
                    Not submitted
                </span>

            @else

                <span class="badge bg-secondary">
                    Pending
                </span>

            @endif

        </div>

        <div class="card-body">

            {{-- EXISTING SUBMISSION --}}
            @if($submission)

                <div class="mb-3">

                    <div class="fw-semibold mb-2">
                        Submitted File
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">

                        <a href="{{ route('assignment.submission.download', $submission->id) }}"
                           class="text-decoration-none">

                            <i class="bi bi-download me-1"></i>
                            {{ $submission->file_name }}

                        </a>

                        @if(\App\Http\Controllers\AssignmentDownloadController::canPreview($submission->file_name))

                            <a href="{{ route('assignment.submission.preview', $submission->id) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-secondary">

                                <i class="bi bi-eye me-1"></i>
                                Preview

                            </a>

                        @endif

                    </div>

                    <div class="text-muted mt-2" style="font-size:13px;">
                        <i class="bi bi-clock me-1"></i>
                        Submitted {{ $submission->submitted_at->format('d M Y, h:i A') }}
                    </div>

                    @if($submission->note)

                        <div class="mt-2">
                            <strong>Your note:</strong>

                            <div class="mt-1" style="white-space:pre-line;">
                                {{ $submission->note }}
                            </div>
                        </div>

                    @endif

                </div>

                @if($canSubmit)

                    <hr>

                    <p class="text-muted mb-2">
                        You can replace your submission while this assignment belongs to your current class.
                    </p>

                @else

                    <div class="alert alert-info mb-0">
                        <i class="bi bi-lock-fill me-1"></i>

                        Your previous submission is preserved as academic history.
                        You can view, preview and download it, but you cannot replace it.
                    </div>

                @endif

            @elseif(!$canSubmit)

                <div class="alert alert-info mb-0">
                    <i class="bi bi-lock-fill me-1"></i>

                    No submission was recorded for this previous-semester assignment.
                    New submissions are closed after promotion.
                </div>

            @elseif($assignment->due_at->isPast())

                <div class="alert alert-warning">
                    <i class="bi bi-clock-history me-1"></i>

                    The deadline has passed. You can still submit, but your submission will be marked as late.
                </div>

            @endif

            {{-- SUBMISSION FORM: CURRENT CLASS ONLY --}}
            @if($canSubmit)

                <form action="{{ route('student.assignment.submit', $assignment->id) }}"
                      method="POST"
                      enctype="multipart/form-data">

                    @csrf

                    <div class="mb-3">

                        <label for="file" class="form-label fw-semibold">
                            {{ $submission ? 'Replace submission file' : 'Choose submission file' }}
                        </label>

                        <input type="file"
                               name="file"
                               id="file"
                               class="form-control @error('file') is-invalid @enderror"
                               required>

                        @error('file')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                        <div class="form-text">
                            PDF, Word, Excel, PowerPoint, image or ZIP. Maximum 10 MB.
                        </div>

                    </div>

                    <div class="mb-3">

                        <label for="note" class="form-label fw-semibold">
                            Note to teacher (optional)
                        </label>

                        <textarea name="note"
                                  id="note"
                                  rows="3"
                                  class="form-control @error('note') is-invalid @enderror"
                                  maxlength="1000">{{ old('note', $submission?->note) }}</textarea>

                        @error('note')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-upload me-1"></i>

                        {{ $submission ? 'Replace Submission' : 'Submit Work' }}

                    </button>

                </form>

            @endif

        </div>
    </div>

    {{-- TEACHER'S FEEDBACK --}}
    @if($submission)

        <div class="card mt-4">

            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

                <h3 class="card-title mb-0">
                    <i class="bi bi-chat-square-text me-1"></i>
                    Teacher's Feedback
                </h3>

                @if($submission->teacher_remark)

                    <span class="badge bg-success">
                        Reviewed
                    </span>

                @else

                    <span class="badge bg-warning text-dark">
                        Awaiting Feedback
                    </span>

                @endif

            </div>

            <div class="card-body">

                @if($submission->teacher_remark)

                    <div class="p-3 rounded border bg-light"
                         style="white-space:pre-line; line-height:1.8;">

                        {{ $submission->teacher_remark }}

                    </div>

                    @if($submission->remarked_at)

                        <div class="text-muted mt-3" style="font-size:13px;">

                            <i class="bi bi-clock me-1"></i>
                            Last updated:
                            {{ $submission->remarked_at->format('d M Y, h:i A') }}

                        </div>

                    @endif

                @else

                    <div class="text-center py-4">

                        <i class="bi bi-chat-left-dots text-muted"
                           style="font-size:35px;"></i>

                        <h5 class="mt-3">
                            Feedback Not Available Yet
                        </h5>

                        <p class="text-muted mb-0">
                            Your teacher has not added any feedback yet.
                            Please check again later.
                        </p>

                    </div>

                @endif

            </div>
        </div>

    @endif

</div>

@endsection