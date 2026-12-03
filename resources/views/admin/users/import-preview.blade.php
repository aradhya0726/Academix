@extends('layouts.app')

@section('title', 'Review User Import')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-end flex-wrap gap-3">
    <div>
        <div class="eyebrow">User management / Spreadsheet import</div>
        <h1>Review import</h1>
        <p class="text-muted mb-0">
            Check the spreadsheet rows and fix every validation error before importing.
        </p>
    </div>

    <a href="{{ route('admin.users.import') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

@if($role === 'student' && !empty($selectedAcademic))
    <div class="alert alert-info rounded-3">
        <strong>Student placement:</strong>
        {{ $selectedAcademic['faculty_name'] ?? 'Unknown Faculty' }}
        · Semester {{ $selectedAcademic['semester'] }}
        · Enrolled year {{ $selectedAcademic['enrolled_year'] ?? '—' }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body">
                <div class="text-muted small">Account role</div>
                <div class="fs-5 fw-bold text-capitalize">{{ $role }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body">
                <div class="text-muted small">File records</div>
                <div class="fs-5 fw-bold">{{ $rowCount }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body">
                <div class="text-muted small">Valid rows</div>
                <div class="fs-5 fw-bold {{ $errors ? 'text-danger' : 'text-success' }}">
                    {{ $validCount }} / {{ $rowCount }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body">
                <div class="text-muted small">Rows needing correction</div>
                <div class="fs-5 fw-bold {{ $errors ? 'text-danger' : 'text-success' }}">
                    {{ count($errors) }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-light border rounded-3">
    <div class="d-flex align-items-start gap-2">
        <i class="bi bi-images fs-5 text-primary"></i>

        <div>
            <strong>Profile photo import</strong>

            @if($hasPhotoZip)
                <div class="small text-muted mt-1">
                    ZIP uploaded successfully. {{ $photoCount }} valid image(s)
                    are available for matching with spreadsheet filenames.
                </div>
            @else
                <div class="small text-muted mt-1">
                    No photo ZIP uploaded. Accounts with blank profile_photo
                    fields will be created without profile pictures.
                </div>
            @endif
        </div>
    </div>
</div>

@if($errors)
    <div class="alert alert-danger rounded-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Import blocked
                </strong>

                <div class="small mt-1">
                    {{ count($errors) }} of {{ $rowCount }} rows need attention.
                    No accounts have been created. Review the highlighted rows
                    and each issue listed in the Validation column.
                </div>
            </div>

            <a
                href="{{ route('admin.users.import.errors') }}"
                class="btn btn-sm btn-outline-danger"
            >
                <i class="bi bi-download me-1"></i>
                Download detailed error report
            </a>
        </div>
    </div>
@else
    <div class="alert alert-success rounded-3">
        <strong>
            <i class="bi bi-check-circle me-1"></i>
            All rows are valid.
        </strong>

        Confirm below to create these accounts.
    </div>
@endif

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>File row</th>

                        @foreach($headers as $header)
                            <th>
                                {{ str_replace('_', ' ', ucfirst($header)) }}
                            </th>
                        @endforeach

                        <th style="min-width:280px">Validation issues</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($rows as $row)
                        @php($rowErrors = $errors[$row['_csv_row']] ?? [])

                        <tr class="{{ $rowErrors ? 'table-danger' : '' }}">
                            <td class="fw-semibold">
                                {{ $row['_csv_row'] }}
                            </td>

                            @foreach($headers as $header)
                                <td>
                                    @if(in_array($header, ['password', 'password_confirmation']))
                                        {{ ($row[$header] ?? '') !== '' ? '••••••••' : '—' }}

                                    @elseif($header === 'profile_photo')
                                        @if(!empty($row[$header]))
                                            <span class="text-break">
                                                <i class="bi bi-image me-1"></i>
                                                {{ $row[$header] }}
                                            </span>
                                        @else
                                            <span class="text-muted">No photo</span>
                                        @endif

                                    @else
                                        {{ ($row[$header] ?? '') !== '' ? $row[$header] : '—' }}
                                    @endif
                                </td>
                            @endforeach

                            <td>
                                @if($rowErrors)
                                    @foreach($rowErrors as $field => $messages)
                                        @foreach($messages as $message)
                                            <div class="d-flex align-items-start gap-2 text-danger mb-2">
                                                <span class="badge text-bg-danger">
                                                    {{ str_replace('_', ' ', ucfirst($field)) }}
                                                </span>

                                                <span>{{ $message }}</span>
                                            </div>
                                        @endforeach
                                    @endforeach
                                @else
                                    <span class="badge text-bg-success">Valid</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end flex-wrap gap-2 mt-4">
    <form action="{{ route('admin.users.import.back') }}" method="POST">
        @csrf

        <button type="submit" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left me-1"></i>
            Fix Errors &amp; Continue
        </button>
    </form>

    @if(!$errors)
        <form
            action="{{ route('admin.users.import.confirm') }}"
            method="POST"
            onsubmit="return confirm('Create all {{ $rowCount }} {{ $role }} accounts?');"
        >
            @csrf

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2-circle me-1"></i>
                Confirm and import {{ $rowCount }} accounts
            </button>
        </form>
    @endif
</div>
@endsection
