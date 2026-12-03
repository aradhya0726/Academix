
@extends('layouts.app')

@section('title', 'Promote Students')

@section('content')

<style>
    .graduation-page .card {
        border-radius: 12px;
    }

    .graduation-page .card-header {
        background: var(--bs-card-bg, #fff);
        border-bottom: 1px solid var(--bs-border-color);
    }

    .graduation-page .form-control,
    .graduation-page .form-select {
        min-height: 42px;
    }

    .graduation-page .table th {
        white-space: nowrap;
        font-size: 13px;
        font-weight: 600;
    }

    .graduation-page .table td {
        vertical-align: middle;
    }

    .graduation-page .form-check-input {
        cursor: pointer;
    }

    .graduation-page .action-panel {
        background: var(--bs-tertiary-bg);
        border-radius: 10px;
        padding: 18px;
    }

    .graduation-page .student-count {
        font-size: 13px;
        color: var(--bs-secondary-color);
    }

    .graduation-page .empty-state {
        padding: 45px 15px;
        text-align: center;
        color: var(--bs-secondary-color);
    }

    [data-bs-theme="dark"] .graduation-page .card-header {
        background: #1e293b;
    }

    [data-bs-theme="dark"] .graduation-page .action-panel {
        background: #243247;
    }

    @media(max-width:767px) {
        .graduation-page .table {
            min-width: 750px;
        }
    }
</style>

<div class="container-fluid py-3 graduation-page">

    {{-- Heading --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h3 class="mb-1">Promote Students</h3>
            <p class="text-muted mb-0">
                Promote students to the next semester or graduate them.
            </p>
        </div>
    </div>

    {{-- Success --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Errors --}}
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header py-3">
            <h5 class="mb-0">Student Selection Filters</h5>
        </div>

        <div class="card-body">
            <form method="GET"
                  action="{{ route('admin.graduation.index') }}"
                  class="row g-3 align-items-end">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Batch / Enrolled Year</label>

                    <select name="enrolled_year" class="form-select" required>
                        <option value="">Select Batch</option>

                        @foreach($enrolledYears as $year)
                            <option value="{{ $year }}"
                                @selected((string)$enrolledYear === (string)$year)>
                                {{ $year }} Batch
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold">Faculty</label>

                    <select name="faculty_id" class="form-select" required>
                        <option value="">Select Faculty</option>

                        @foreach($faculties as $faculty)
                            <option value="{{ $faculty->id }}"
                                @selected((string)$facultyId === (string)$faculty->id)>
                                {{ $faculty->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="small text-muted border rounded p-2 h-100 d-flex align-items-center">
                        <i class="bi bi-info-circle me-2"></i>
                        Current semester is detected automatically from selected students.
                    </div>
                </div>

                <div class="col-lg-2 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>

                    <a href="{{ route('admin.graduation.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>

            </form>
        </div>
    </div>

    {{-- Student list --}}
    @if($enrolledYear !== null && $facultyId !== null)

        <div class="card border-0 shadow-sm">

            <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">

                <div>
                    <h5 class="mb-1">Eligible Students</h5>

                    <div class="student-count">
                        {{ $students->count() }} student(s)
                        · {{ $enrolledYear }} Batch
                        · {{ optional($faculties->firstWhere('id', $facultyId))->name }}
                        · All Semesters
                    </div>
                </div>

                <form method="GET"
                      action="{{ route('admin.graduation.index') }}"
                      class="d-flex gap-2">

                    <input type="hidden" name="enrolled_year" value="{{ $enrolledYear }}">
                    <input type="hidden" name="faculty_id" value="{{ $facultyId }}">

                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Search students...">

                    <button class="btn btn-outline-primary" type="submit">
                        Search
                    </button>
                </form>

            </div>

            <form method="POST"
                  action="{{ route('admin.graduation.graduate') }}"
                  id="studentActionForm">

                @csrf

                <input type="hidden" name="enrolled_year" value="{{ $enrolledYear }}">
                <input type="hidden" name="faculty_id" value="{{ $facultyId }}">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width:50px">
                                    <input type="checkbox"
                                           class="form-check-input"
                                           id="selectAll">
                                </th>
                                <th style="width:150px">Symbol Number</th>
                                <th>Student Name</th>
                                <th>Faculty</th>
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
                                               data-semester="{{ $student->classroom?->semester }}">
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
                                        {{ $student->classroom?->faculty?->name ?? '—' }}
                                    </td>

                                    <td>
                                        @if($student->classroom)
                                            <span class="badge bg-primary-subtle text-primary">
                                                Semester {{ $student->classroom->semester }}
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>{{ $student->enrolled_year ?? '—' }}</td>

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
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-people fs-2 d-block mb-2"></i>
                                            <strong>No students found</strong>
                                            <div class="small mt-1">
                                                Try changing your filters or search.
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

                {{-- Actions --}}
                @if($students->isNotEmpty())

                    <div class="card-body border-top">

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        id="selectAllButton">
                                    Select All
                                </button>

                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        id="deselectAllButton">
                                    Deselect All
                                </button>

                                <span class="student-count" id="selectedCount">
                                    0 students selected
                                </span>
                            </div>

                        </div>

                        <div class="action-panel">

                            <div class="row g-3 align-items-end">

                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label fw-semibold">
                                        Action
                                    </label>

                                    <select id="actionType" class="form-select">
                                        <option value="promote">Promote to Next Semester</option>
                                        <option value="graduate">Graduate Students</option>
                                    </select>
                                </div>

                                <div class="col-lg-4 col-md-6" id="promotionInfo">
                                    <label class="form-label fw-semibold">
                                        Destination Semester
                                    </label>

                                    <div class="form-control bg-body-tertiary">
                                        Select students from one semester to calculate the destination.
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6">
                                    <button type="submit"
                                            class="btn btn-primary w-100"
                                            id="actionButton"
                                            disabled>
                                        Promote Selected Students
                                    </button>
                                </div>

                            </div>

                            <div class="form-check mt-3">
                                <input type="checkbox"
                                       class="form-check-input"
                                       id="confirmation"
                                       name="confirmation"
                                       value="1"
                                       required>

                                <label class="form-check-label" for="confirmation">
                                    I confirm this action for the selected students.
                                </label>
                            </div>

                            <div class="small text-muted mt-2" id="actionDescription">
                                Selected students will be moved to the immediately next semester.
                            </div>

                        </div>
                    </div>

                @endif

            </form>

        </div>

    @else

        <div class="card border-0 shadow-sm">
            <div class="card-body empty-state">
                <i class="bi bi-funnel fs-1 d-block mb-3"></i>
                <h5>Select your filters</h5>
                <p class="mb-0">
                    Choose a batch and faculty to display eligible students.
                </p>
            </div>
        </div>

    @endif

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('studentActionForm');

    if (!form) return;

    const checkboxes = Array.from(
        document.querySelectorAll('.student-checkbox')
    );

    const selectAll = document.getElementById('selectAll');
    const selectAllButton = document.getElementById('selectAllButton');
    const deselectAllButton = document.getElementById('deselectAllButton');
    const selectedCount = document.getElementById('selectedCount');

    const actionType = document.getElementById('actionType');
    const actionButton = document.getElementById('actionButton');
    const confirmation = document.getElementById('confirmation');
    const actionDescription = document.getElementById('actionDescription');

    const promotionInfo = document.getElementById('promotionInfo');

    const graduationUrl = @json(route('admin.graduation.graduate'));
    const promotionUrl = @json(route('admin.students.promote'));

    const activeSemesters = @json($activeNextSemesters);
    const maximumSemester = 8;

    function refreshSelection() {

        const selected = checkboxes.filter(box => box.checked).length;

        selectedCount.textContent = selected + ' student(s) selected';

        selectAll.checked = selected > 0 && selected === checkboxes.length;
        selectAll.indeterminate = selected > 0 && selected < checkboxes.length;

        updateAction();
    }

    function updateAction() {

        const selectedBoxes = checkboxes.filter(box => box.checked);
        const selected = selectedBoxes.length > 0;
        const promoting = actionType.value === 'promote';

        if (promoting) {

            form.action = promotionUrl;
            promotionInfo.style.display = '';
            actionButton.textContent = 'Promote Selected Students';

            const semesters = [...new Set(selectedBoxes
                .map(box => Number(box.dataset.semester))
                .filter(Number.isFinite))];

            if (!selected) {
                promotionInfo.querySelector('.form-control').textContent =
                    'Select students to detect the destination semester.';
                actionDescription.textContent =
                    'The system will detect the current semester from your selection.';
                actionButton.disabled = true;
            } else if (semesters.length !== 1) {
                promotionInfo.querySelector('.form-control').textContent =
                    'Mixed semesters selected';
                actionDescription.textContent =
                    'Select students from one semester at a time. Deselect students from other semesters.';
                actionButton.disabled = true;
            } else {
                const currentSemester = semesters[0];
                const nextSemester = currentSemester + 1;
                const semesterValid = nextSemester <= maximumSemester;
                const nextClassAvailable = activeSemesters.includes(nextSemester);

                promotionInfo.querySelector('.form-control').textContent = semesterValid
                    ? 'Semester ' + currentSemester + ' → Semester ' + nextSemester
                    : 'Final semester — promotion unavailable';

                actionDescription.textContent = semesterValid
                    ? (nextClassAvailable
                        ? 'The selected students will be promoted from Semester ' + currentSemester + ' to Semester ' + nextSemester + '.'
                        : 'The active Semester ' + nextSemester + ' class does not exist for this faculty. Create or activate it first.')
                    : 'Students in the final semester cannot be promoted. Use Graduate Students instead.';

                actionButton.disabled = !semesterValid || !nextClassAvailable;
            }

        } else {

            form.action = graduationUrl;

            promotionInfo.style.display = 'none';

            actionButton.textContent = 'Graduate Selected Students';

            actionDescription.textContent =
                'Graduated students will no longer be able to log in. Their academic records will be preserved.';

            actionButton.disabled = !selected;
        }
    }

    selectAll.addEventListener('change', function () {

        checkboxes.forEach(box => {
            box.checked = selectAll.checked;
        });

        refreshSelection();
    });

    selectAllButton.addEventListener('click', function () {

        checkboxes.forEach(box => {
            box.checked = true;
        });

        refreshSelection();
    });

    deselectAllButton.addEventListener('click', function () {

        checkboxes.forEach(box => {
            box.checked = false;
        });

        refreshSelection();
    });

    checkboxes.forEach(box => {
        box.addEventListener('change', refreshSelection);
    });

    actionType.addEventListener('change', function () {

        confirmation.checked = false;

        updateAction();
    });

    form.addEventListener('submit', function (event) {

        const selected = checkboxes.filter(box => box.checked).length;

        if (selected === 0) {
            event.preventDefault();
            alert('Please select at least one student.');
            return;
        }

        if (!confirmation.checked) {
            event.preventDefault();
            alert('Please confirm this action first.');
            return;
        }

        const promoting = actionType.value === 'promote';

        const message = promoting
            ? 'Are you sure you want to promote ' + selected + ' student(s) to the next semester?'
            : 'Are you sure you want to graduate ' + selected + ' student(s)? This will disable their student login.';

        if (!confirm(message)) {
            event.preventDefault();
        }
    });

    refreshSelection();
});
</script>

@endsection
