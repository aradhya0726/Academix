@extends('layouts.app')

@section('title', 'Bulk User Import')

@section('content')
<div class="page-heading">
    <div class="eyebrow">User management</div>
    <h1>Bulk user import</h1>
    <p class="text-muted mb-0">
        Import administrators, teachers and students using CSV or Excel templates.
    </p>
</div>

@if (session('info'))
    <div class="alert alert-info rounded-3">
        <i class="bi bi-info-circle me-1"></i>{{ session('info') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger rounded-3">
        <strong>Please check the following:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1">Upload spreadsheet</h5>
                <p class="text-muted small mb-4">
                    Choose the account role. For students, select the academic placement once for the entire file.
                </p>

                <form
                    action="{{ route('admin.users.import.preview') }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Account type</label>

                        <select name="role" id="accountRole" class="form-select" required>
                            <option value="">Select account type</option>

                            <option value="student" @selected(old('role', '') === 'student')>
                                Student
                            </option>

                            <option value="teacher" @selected(old('role', '') === 'teacher')>
                                Teacher
                            </option>

                            <option value="admin" @selected(old('role', '') === 'admin')>
                                Administrator
                            </option>
                        </select>
                    </div>

                    <div
                        id="studentAcademicFields"
                        class="rounded-3 border p-3 mb-3"
                        style="display:none;"
                    >
                        <h6 class="fw-bold mb-3">Student academic placement</h6>

                        <div class="mb-3">
                            <label for="facultySelect" class="form-label fw-semibold">
                                Faculty
                            </label>

                            <select name="faculty_id" id="facultySelect" class="form-select">
                                <option value="">Select faculty</option>

                                @foreach($faculties as $faculty)
                                    <option
                                        value="{{ $faculty['id'] }}"
                                        @selected((string) old('faculty_id', '') === (string) $faculty['id'])
                                    >
                                        {{ $faculty['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="semesterSelect" class="form-label fw-semibold">
                                Semester
                            </label>

                            <select
                                name="semester"
                                id="semesterSelect"
                                class="form-select"
                                disabled
                            >
                                <option value="">Select faculty first</option>
                            </select>

                            <div class="form-text">
                                Only semesters with an active class for the selected faculty are shown.
                            </div>
                        </div>

                        <div>
                            <label for="enrolledYearSelect" class="form-label fw-semibold">
                                Enrolled year
                            </label>

                            <select
                                name="enrolled_year"
                                id="enrolledYearSelect"
                                class="form-select"
                            >
                                <option value="">Select enrollment year</option>

                                @for($year = (int) date('Y'); $year >= 2000; $year--)
                                    <option
                                        value="{{ $year }}"
                                        @selected((string) old('enrolled_year', date('Y')) === (string) $year)
                                    >
                                        {{ $year }}
                                    </option>
                                @endfor
                            </select>

                            <div class="form-text">
                                This year will be assigned to every student in this import.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            CSV or Excel file
                        </label>

                        <input
                            type="file"
                            name="csv_file"
                            class="form-control"
                            accept=".csv,.txt,.xlsx,.xls"
                            required
                        >

                        <div class="form-text">
                            Accepted formats: CSV, XLSX and XLS. Maximum file size: 5 MB.
                            Keep the template column names and order unchanged.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="profilePhotosZip" class="form-label fw-semibold">
                            Profile photos ZIP
                            <span class="text-muted fw-normal">(Optional)</span>
                        </label>

                        <input
                            type="file"
                            name="profile_photos_zip"
                            id="profilePhotosZip"
                            class="form-control"
                            accept=".zip,application/zip"
                        >

                        <div class="form-text">
                            Upload a ZIP containing the images named in the spreadsheet's
                            profile_photo column. Maximum ZIP size: 20 MB.
                        </div>
                    </div>

                    <button class="btn btn-primary px-4" type="submit">
                        <i class="bi bi-eye me-1"></i>
                        Validate and preview
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Download CSV templates</h5>

                <div class="d-grid gap-2">
                    <a
                        class="btn btn-outline-primary text-start"
                        href="{{ route('admin.users.import.template', 'student') }}"
                    >
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i>
                        Student template
                    </a>

                    <a
                        class="btn btn-outline-primary text-start"
                        href="{{ route('admin.users.import.template', 'teacher') }}"
                    >
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i>
                        Teacher template
                    </a>

                    <a
                        class="btn btn-outline-primary text-start"
                        href="{{ route('admin.users.import.template', 'admin') }}"
                    >
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i>
                        Administrator template
                    </a>
                </div>

                <hr class="my-4">

                <h6 class="fw-bold">Important instructions</h6>

                <ul class="small text-muted mb-0 ps-3">
                    <li>Use one spreadsheet file for one account role.</li>

                    <li>
                        You can use CSV, XLSX or XLS files.
                    </li>

                    <li>
                        Keep the template column names and their order unchanged.
                    </li>

                    <li>
                        For students, select faculty, semester and enrolled year above.
                        These apply to every student in the file.
                    </li>

                    <li>
                        Passwords must be at least 8 characters and confirmation must match.
                    </li>

                    <li>
                        Phone numbers must be 10 digits and begin with 97 or 98.
                    </li>

                    <li>
                        In Excel, format symbol numbers and other identifiers as Text
                        if they contain leading zeros.
                    </li>

                    <li>
                        Profile photos are optional. Enter the exact image filename
                        in the profile_photo column, such as student01.jpg.
                    </li>

                    <li>
                        Put the images directly inside the ZIP file. Do not place
                        them inside another folder.
                    </li>

                    <li>
                        Supported image formats are JPG, JPEG, PNG and WEBP.
                    </li>

                    <li>
                        Rows without a profile photo use the account's name initials.
                    </li>

                    <li>
                        No accounts are created until every row passes validation
                        and you confirm.
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const role = document.getElementById('accountRole');
    const academic = document.getElementById('studentAcademicFields');
    const faculty = document.getElementById('facultySelect');
    const semester = document.getElementById('semesterSelect');
    const enrolledYear = document.getElementById('enrolledYearSelect');

    const oldSemester = @json(old('semester', ''));
    const semestersUrl = @json(route('admin.users.import.semesters'));

    function toggleAcademic() {
        const isStudent = role.value === 'student';

        academic.style.display = isStudent ? 'block' : 'none';

        faculty.required = isStudent;
        semester.required = isStudent;
        enrolledYear.required = isStudent;
    }

    async function loadSemesters(selected = '') {
        semester.innerHTML = '<option value="">Loading semesters...</option>';
        semester.disabled = true;

        if (!faculty.value) {
            semester.innerHTML = '<option value="">Select faculty first</option>';
            return;
        }

        try {
            const url = new URL(semestersUrl, window.location.origin);
            url.searchParams.set('faculty_id', faculty.value);

            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Unable to load semesters');
            }

            const values = await response.json();

            semester.innerHTML = '<option value="">Select semester</option>';

            values.forEach(value => {
                const option = document.createElement('option');

                option.value = value;
                option.textContent = 'Semester ' + value;

                if (String(value) === String(selected)) {
                    option.selected = true;
                }

                semester.appendChild(option);
            });

            if (!values.length) {
                semester.innerHTML =
                    '<option value="">No active semesters available</option>';
            }

            semester.disabled = values.length === 0;
        } catch (error) {
            semester.innerHTML =
                '<option value="">Could not load semesters</option>';

            semester.disabled = true;
        }
    }

    role.addEventListener('change', toggleAcademic);

    faculty.addEventListener('change', function () {
        loadSemesters();
    });

    toggleAcademic();

    if (faculty.value && role.value === 'student') {
        loadSemesters(oldSemester);
    }
});
</script>
@endsection
