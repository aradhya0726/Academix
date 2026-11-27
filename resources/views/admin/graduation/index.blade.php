
@extends('layouts.app')

@section('title', 'Graduate Students')

@section('content')

<style>
    /* =========================================
       GRADUATE STUDENTS PAGE
       ========================================= */

    .graduation-page .card-header {
        background-color: var(--bs-card-bg, #fff);
        color: var(--bs-body-color, #212529);
        border-bottom: 1px solid var(--bs-border-color, #dee2e6);
    }

    .graduation-page .card-header h5 {
        color: inherit;
    }

    .graduation-page .table {
        margin-bottom: 0;
    }

    .graduation-page .table th {
        white-space: nowrap;
    }

    .graduation-page .form-control,
    .graduation-page .form-select {
        min-height: 40px;
    }

    .graduation-page .form-check-input {
        cursor: pointer;
    }

    .graduation-page .form-check-label {
        cursor: pointer;
    }

    /* =========================================
       DARK MODE
       ========================================= */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page {
        color: #e2e8f0;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .card {
        background-color: #1e293b !important;
        color: #e2e8f0 !important;
        border-color: #334155 !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .card-header {
        background-color: #1e293b !important;
        color: #f8fafc !important;
        border-color: #334155 !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .card-header h5,
    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page h3 {
        color: #f8fafc !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page p,
    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page label,
    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-check-label {
        color: #cbd5e1;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .text-muted {
        color: #aab8ca !important;
    }

    /* Table */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .table {
        --bs-table-bg: #1e293b;
        --bs-table-color: #e2e8f0;
        --bs-table-border-color: #3b4758;
        --bs-table-hover-bg: #29374a;
        --bs-table-hover-color: #ffffff;
        --bs-table-striped-bg: #243247;
        --bs-table-striped-color: #e2e8f0;

        color: #e2e8f0 !important;
        background-color: #1e293b !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .table thead th {
        background-color: #334155 !important;
        color: #f8fafc !important;
        border-color: #475569 !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .table tbody td {
        background-color: transparent;
        color: #e2e8f0;
        border-color: #3b4758;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .table-hover tbody tr:hover td {
        background-color: #29374a !important;
        color: #ffffff !important;
    }

    /* Inputs and dropdowns */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-control,
    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-select {
        background-color: #111827 !important;
        color: #f1f5f9 !important;
        border-color: #475569 !important;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-control::placeholder {
        color: #94a3b8 !important;
        opacity: 1;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-select option {
        background-color: #111827;
        color: #f1f5f9;
    }

    /* Checkboxes */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-check-input {
        background-color: #1e293b;
        border-color: #64748b;
    }

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .form-check-input:checked {
        background-color: #0d6efd;
        border-color: #0d6efd;
    }

    /* Bottom section */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .border-top {
        border-color: #3b4758 !important;
    }

    /* Alerts */

    :is(
        [data-bs-theme="dark"],
        [data-theme="dark"],
        body.dark-mode,
        html.dark-mode,
        body[data-mode="dark"]
    ) .graduation-page .alert-info {
        background-color: #172b45;
        color: #bfdbfe;
        border-color: #1e40af;
    }

    /* Buttons */

    .graduation-page #graduateButton:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    /* Mobile */

    @media (max-width: 767px) {
        .graduation-page .card-header form {
            width: 100%;
        }

        .graduation-page .card-header form .form-control {
            min-width: 0;
        }

        .graduation-page .table {
            min-width: 650px;
        }
    }
</style>

<div class="container-fluid py-3 graduation-page">

    <!-- Page Heading -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="mb-1">Graduate Students</h3>
            <p class="text-muted mb-0">
                Graduate students by enrolled year and faculty. All semesters are included.
            </p>
        </div>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>
        </div>
    @endif

    <!-- Error Message -->
    @if(session('error'))
        <div class="alert alert-danger" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">
                Please check the following:
            </div>

            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Student Group Selection -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header py-3">
            <h5 class="mb-0">Choose student group</h5>
        </div>

        <div class="card-body">

            <form method="GET"
                  action="{{ route('admin.graduation.index') }}"
                  class="row g-3 align-items-end">

                <div class="col-md-4">
                    <label for="enrolled_year" class="form-label fw-semibold">
                        Enrolled Year / Batch
                    </label>

                    <select name="enrolled_year"
                            id="enrolled_year"
                            class="form-select"
                            required>

                        <option value="">Select enrolled year</option>

                        @foreach($enrolledYears as $year)
                            <option value="{{ $year }}"
                                @selected((string) $enrolledYear === (string) $year)>
                                {{ $year }} Batch
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-4">
                    <label for="faculty_id" class="form-label fw-semibold">
                        Faculty
                    </label>

                    <select name="faculty_id"
                            id="faculty_id"
                            class="form-select"
                            required>

                        <option value="">Select faculty</option>

                        @foreach($faculties as $faculty)
                            <option value="{{ $faculty->id }}"
                                @selected((string) $facultyId === (string) $faculty->id)>
                                {{ $faculty->name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-4 d-flex gap-2">

                    <button type="submit" class="btn btn-primary">
                        Load Students
                    </button>

                    <a href="{{ route('admin.graduation.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>

                </div>

            </form>

        </div>
    </div>

    <!-- Eligible Students -->
    @if($enrolledYear !== null && $facultyId !== null)

        <div class="card border-0 shadow-sm">

            <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">

                <div>
                    <h5 class="mb-1">Eligible Students</h5>

                    <div class="text-muted small">
                        {{ $students->count() }} student(s)
                        · {{ $enrolledYear }} Batch
                        · {{ optional($faculties->firstWhere('id', $facultyId))->name }}
                    </div>
                </div>

                <!-- Search -->
                <form method="GET"
                      action="{{ route('admin.graduation.index') }}"
                      class="d-flex gap-2">

                    <input type="hidden"
                           name="enrolled_year"
                           value="{{ $enrolledYear }}">

                    <input type="hidden"
                           name="faculty_id"
                           value="{{ $facultyId }}">

                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Name, symbol no. or ID"
                           aria-label="Search students">

                    <button type="submit" class="btn btn-outline-primary">
                        Search
                    </button>

                </form>

            </div>

            <!-- Graduation Form -->
            <form method="POST"
                  action="{{ route('admin.graduation.graduate') }}"
                  id="graduationForm">

                @csrf

                <input type="hidden"
                       name="enrolled_year"
                       value="{{ $enrolledYear }}">

                <input type="hidden"
                       name="faculty_id"
                       value="{{ $facultyId }}">

                <!-- Students Table -->
                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead>
                            <tr>

                                <th style="width:48px" class="ps-3">
                                    <input type="checkbox"
                                           class="form-check-input"
                                           id="selectAll"
                                           aria-label="Select all visible students">
                                </th>

                                <th>Symbol Number</th>
                                <th>Student Name</th>
                                <th>Semester</th>
                                <th>Batch</th>
                                <th>Status</th>

                            </tr>
                        </thead>

                        <tbody>

                            @forelse($students as $student)

                                <tr>

                                    <td class="ps-3">
                                        <input type="checkbox"
                                               class="form-check-input student-checkbox"
                                               name="student_ids[]"
                                               value="{{ $student->id }}"
                                               aria-label="Select {{ $student->name }}">
                                    </td>

                                    <td class="fw-semibold">
                                        {{ $student->symbol_number ?: '—' }}
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            {{ $student->name }}
                                        </div>

                                        <div class="small text-muted">
                                            {{ $student->email }}
                                        </div>
                                    </td>

                                    <td>
                                        {{ $student->classroom?->semester
                                            ? 'Semester ' . $student->classroom->semester
                                            : '—' }}
                                    </td>

                                    <td>
                                        {{ $student->enrolled_year ?? '—' }}
                                    </td>

                                    <td>
                                        @if($student->status === 'active')

                                            <span class="badge bg-success-subtle text-success">
                                                Active
                                            </span>

                                        @else

                                            <span class="badge bg-secondary-subtle text-secondary">
                                                Inactive
                                            </span>

                                        @endif
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="6"
                                        class="text-center py-5 text-muted">

                                        No eligible active or inactive students found
                                        for this enrolled year and faculty.

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                <!-- Graduation Actions -->
                @if($students->isNotEmpty())

                    <div class="border-top p-3">

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                            <div class="d-flex align-items-center gap-2">

                                <span class="text-muted small" id="selectedCount">
                                    0 selected
                                </span>

                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        id="clearSelection">
                                    Deselect All
                                </button>

                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-3">

                                <label class="form-check mb-0">

                                    <input type="checkbox"
                                           class="form-check-input"
                                           name="confirmation"
                                           value="1"
                                           required>

                                    <span class="form-check-label small">
                                        I confirm graduation for the selected students.
                                    </span>

                                </label>

                                <button type="submit"
                                        class="btn btn-warning"
                                        id="graduateButton"
                                        disabled>

                                    <i class="bi bi-mortarboard-fill me-1"></i>
                                    Graduate Selected

                                </button>

                            </div>

                        </div>

                        <p class="small text-muted mt-2 mb-0">
                            Graduation only changes the account status.
                            Attendance, assignment submissions, and all other
                            academic history are retained.
                        </p>

                    </div>

                @endif

            </form>

        </div>

    @else

        <div class="alert alert-info">

            Select an enrolled year and faculty, then choose
            <strong>Load Students</strong>.

            Students from every semester and batch group within that
            enrolled year and faculty will be included.

        </div>

    @endif

</div>

<!-- =========================================
     GRADUATION SELECTION SCRIPT
     ========================================= -->

@if($enrolledYear !== null && $facultyId !== null && $students->isNotEmpty())

<script>
document.addEventListener('DOMContentLoaded', function () {

    const selectAll = document.getElementById('selectAll');

    const checkboxes = Array.from(
        document.querySelectorAll('.student-checkbox')
    );

    const selectedCount = document.getElementById('selectedCount');

    const graduateButton = document.getElementById('graduateButton');

    const clearButton = document.getElementById('clearSelection');

    const form = document.getElementById('graduationForm');


    // Update selection count and button state
    function refreshSelection() {

        const selected = checkboxes.filter(
            (checkbox) => checkbox.checked
        ).length;

        selectedCount.textContent = selected + ' selected';

        graduateButton.disabled = selected === 0;

        selectAll.checked =
            checkboxes.length > 0 &&
            selected === checkboxes.length;

        selectAll.indeterminate =
            selected > 0 &&
            selected < checkboxes.length;

    }


    // Select all students
    selectAll.addEventListener('change', function () {

        checkboxes.forEach((checkbox) => {
            checkbox.checked = selectAll.checked;
        });

        refreshSelection();

    });


    // Individual student selection
    checkboxes.forEach((checkbox) => {

        checkbox.addEventListener('change', refreshSelection);

    });


    // Deselect all students
    clearButton.addEventListener('click', function () {

        checkboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });

        selectAll.checked = false;

        refreshSelection();

    });


    // Graduation form validation and confirmation
    form.addEventListener('submit', function (event) {

        const selected = checkboxes.filter(
            (checkbox) => checkbox.checked
        ).length;


        if (selected === 0) {

            event.preventDefault();

            alert('Please select at least one student.');

            return;

        }


        if (!confirm(
            'Are you sure you want to graduate ' +
            selected +
            ' selected student(s)? This will change their account status to Graduated. Their academic history will be preserved.'
        )) {

            event.preventDefault();

        }

    });


    // Initialize selection state
    refreshSelection();

});
</script>

@endif

@endsection
