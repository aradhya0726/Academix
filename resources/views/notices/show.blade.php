
@extends('layouts.app')

@section('page-title', $notice->title)

@section('content')

@php
    $role = auth()->user()->role;

    $viewRoute = $role === 'teacher'
        ? 'teacher.notice.view'
        : 'student.notice.view';

    $audiences = [
        'all' => 'Everyone',
        'teachers' => 'All Teachers',
        'students' => 'All Students',
    ];
@endphp

<style>
    /* Notice image preview */
    .notice-image-preview {
        position: relative;
        display: block;
        width: 100%;
        max-width: 420px;
        padding: 0;
        overflow: hidden;
        border: 1px solid var(--border, #dee2e6);
        border-radius: 12px;
        background: var(--page-bg, #f8f9fa);
        cursor: zoom-in;
        text-align: left;
    }

    .notice-image-preview img {
        display: block;
        width: 100%;
        max-height: 360px;
        padding: 8px;
        object-fit: contain;
        transition: transform .25s ease;
    }

    .notice-image-preview:hover img {
        transform: scale(1.025);
    }

    .notice-image-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, .35);
        opacity: 0;
        transition: opacity .2s ease;
    }

    .notice-image-preview:hover .notice-image-overlay,
    .notice-image-preview:focus-visible .notice-image-overlay {
        opacity: 1;
    }

    .notice-image-overlay span {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        color: #fff;
        background: rgba(15, 23, 42, .9);
        border-radius: 8px;
        font-size: .85rem;
        font-weight: 600;
    }

    /* Full-screen image viewer */
    .notice-image-viewer {
        position: fixed;
        inset: 0;
        z-index: 2000;
        display: flex;
        flex-direction: column;
        background: rgba(8, 13, 24, .97);
        backdrop-filter: blur(8px);
    }

    .notice-image-viewer[hidden] {
        display: none !important;
    }

    .notice-viewer-toolbar {
        min-height: 68px;
        padding: 12px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid rgba(255,255,255,.12);
        flex-shrink: 0;
    }

    .notice-viewer-title {
        color: #fff;
        font-size: .95rem;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .notice-viewer-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-shrink: 0;
    }

    .notice-viewer-btn {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255,255,255,.16);
        border-radius: 9px;
        background: rgba(255,255,255,.08);
        color: #fff;
        font-size: 1.05rem;
        cursor: pointer;
        text-decoration: none;
        transition: background .2s ease;
    }

    .notice-viewer-btn:hover {
        background: rgba(255,255,255,.2);
        color: #fff;
    }

    .notice-viewer-btn:disabled {
        opacity: .35;
        cursor: not-allowed;
    }

    .notice-viewer-close:hover {
        background: #dc2626;
        border-color: #dc2626;
    }

    .notice-viewer-stage {
        flex: 1;
        min-height: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: auto;
        padding: 25px;
    }

    .notice-viewer-image {
        display: block;
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        transform-origin: center center;
        transition: transform .15s ease;
        user-select: none;
        -webkit-user-drag: none;
    }

    .notice-viewer-footer {
        padding: 12px 20px;
        text-align: center;
        color: #94a3b8;
        font-size: .78rem;
        border-top: 1px solid rgba(255,255,255,.1);
        flex-shrink: 0;
    }

    @media (max-width: 576px) {
        .notice-viewer-toolbar {
            padding: 10px;
            min-height: 60px;
        }

        .notice-viewer-title {
            font-size: .8rem;
        }

        .notice-viewer-actions {
            gap: 4px;
        }

        .notice-viewer-btn {
            width: 35px;
            height: 35px;
            font-size: .9rem;
        }

        .notice-viewer-stage {
            padding: 10px;
        }

        .notice-image-preview img {
            max-height: 280px;
        }
    }
</style>

<div class="content-panel">

    {{-- Page heading --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <h1 class="page-title mb-0">Notice</h1>

        <a href="{{ route($viewRoute) }}" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i>
            Back to Notices
        </a>

    </div>

    {{-- Notice card --}}
    <div class="card shadow-sm border-0">

        <div class="card-body p-3 p-md-4">

            {{-- Notice title --}}
            <h2 class="h3 mb-3">
                {{ $notice->title }}
            </h2>

            {{-- Notice information --}}
            <div class="small text-muted d-flex flex-wrap gap-3 mb-4">

                <span>
                    <i class="bi bi-person"></i>
                    {{ $notice->author?->name ?? 'Unknown' }}
                </span>

                <span>
                    <i class="bi bi-calendar3"></i>
                    {{ $notice->created_at?->format('d M Y, h:i A') }}
                </span>

                <span>
                    <i class="bi bi-people"></i>

                    @if ($notice->audience === 'class')
                        {{ $notice->classroom?->faculty?->name ?? 'Class' }}
                        – Semester {{ $notice->classroom?->semester }}
                    @else
                        {{ $audiences[$notice->audience] ?? ucfirst($notice->audience) }}
                    @endif
                </span>

            </div>

            {{-- Notice image --}}
            @if ($notice->image_url)

                <div class="mb-4">

                    <button
                        type="button"
                        class="notice-image-preview"
                        id="openNoticeImage"
                        aria-label="Open full-size notice image"
                        data-image-url="{{ $notice->image_url }}"
                        data-image-title="{{ $notice->title }}"
                    >

                        <img
                            src="{{ $notice->image_url }}"
                            alt="{{ $notice->title }}"
                            loading="lazy"
                            decoding="async"
                        >

                        <span class="notice-image-overlay">
                            <span>
                                <i class="bi bi-zoom-in"></i>
                                View full image
                            </span>
                        </span>

                    </button>

                    <div class="small text-muted mt-2">
                        <i class="bi bi-info-circle"></i>
                        Click the image to view it in full size.
                    </div>

                </div>

            @endif

            {{-- Notice message --}}
            @if ($notice->message)

                <div
                    class="mb-4"
                    style="white-space: pre-line; overflow-wrap: anywhere;"
                >{{ $notice->message }}</div>

            @endif

            {{-- Links and attachments --}}
            @if ($notice->link || $notice->attachment_url)

                <div class="d-flex flex-wrap gap-2 pt-3 border-top">

                    @if ($notice->link)

                        <a
                            href="{{ $notice->link }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-primary"
                        >
                            <i class="bi bi-box-arrow-up-right"></i>
                            Open Link
                        </a>

                    @endif

                    @if ($notice->attachment_url)

                        <a
                            href="{{ $notice->attachment_url }}"
                            target="_blank"
                            rel="noopener"
                            class="btn btn-outline-secondary"
                        >
                            <i class="bi bi-paperclip"></i>
                            {{ $notice->attachment_name ?? 'Download file' }}
                        </a>

                    @endif

                </div>

            @endif

        </div>

    </div>

</div>

{{-- Full-screen image viewer --}}
@if ($notice->image_url)

    <div
        class="notice-image-viewer"
        id="noticeImageViewer"
        role="dialog"
        aria-modal="true"
        aria-label="Notice image viewer"
        aria-hidden="true"
        hidden
    >

        {{-- Toolbar --}}
        <div class="notice-viewer-toolbar">

            <div class="notice-viewer-title">
                <i class="bi bi-image me-2"></i>
                <span id="noticeViewerTitle">
                    {{ $notice->title }}
                </span>
            </div>

            <div class="notice-viewer-actions">

                <button
                    type="button"
                    class="notice-viewer-btn"
                    id="noticeZoomOut"
                    aria-label="Zoom out"
                    title="Zoom out"
                >
                    <i class="bi bi-zoom-out"></i>
                </button>

                <button
                    type="button"
                    class="notice-viewer-btn"
                    id="noticeZoomIn"
                    aria-label="Zoom in"
                    title="Zoom in"
                >
                    <i class="bi bi-zoom-in"></i>
                </button>

                <button
                    type="button"
                    class="notice-viewer-btn"
                    id="noticeZoomReset"
                    aria-label="Reset zoom"
                    title="Reset zoom"
                >
                    <i class="bi bi-arrows-angle-contract"></i>
                </button>

                <a
                    href="{{ $notice->image_url }}"
                    download
                    class="notice-viewer-btn"
                    aria-label="Download image"
                    title="Download image"
                >
                    <i class="bi bi-download"></i>
                </a>

                <button
                    type="button"
                    class="notice-viewer-btn notice-viewer-close"
                    id="closeNoticeImage"
                    aria-label="Close image viewer"
                    title="Close"
                >
                    <i class="bi bi-x-lg"></i>
                </button>

            </div>

        </div>

        {{-- Image stage --}}
        <div class="notice-viewer-stage" id="noticeViewerStage">

            <img
                src="{{ $notice->image_url }}"
                alt="{{ $notice->title }}"
                class="notice-viewer-image"
                id="noticeViewerImage"
            >

        </div>

        {{-- Footer --}}
        <div class="notice-viewer-footer">
            <i class="bi bi-mouse me-1"></i>
            Use zoom controls to inspect the image
            <span class="mx-2">•</span>
            Press ESC to close
        </div>

    </div>

@endif

<script>
document.addEventListener('DOMContentLoaded', function () {

    const openButton = document.getElementById('openNoticeImage');
    const viewer = document.getElementById('noticeImageViewer');

    if (!openButton || !viewer) {
        return;
    }

    const closeButton = document.getElementById('closeNoticeImage');
    const zoomInButton = document.getElementById('noticeZoomIn');
    const zoomOutButton = document.getElementById('noticeZoomOut');
    const zoomResetButton = document.getElementById('noticeZoomReset');

    const viewerImage = document.getElementById('noticeViewerImage');
    const viewerTitle = document.getElementById('noticeViewerTitle');
    const viewerStage = document.getElementById('noticeViewerStage');

    let zoom = 1;
    let previousFocus = null;

    const MIN_ZOOM = 0.5;
    const MAX_ZOOM = 3;
    const ZOOM_STEP = 0.25;

    function updateZoom() {
        viewerImage.style.transform = `scale(${zoom})`;

        zoomInButton.disabled = zoom >= MAX_ZOOM;
        zoomOutButton.disabled = zoom <= MIN_ZOOM;
    }

    function openViewer() {

        previousFocus = document.activeElement;

        viewerImage.src = openButton.dataset.imageUrl;
        viewerImage.alt = openButton.dataset.imageTitle;

        viewerTitle.textContent = openButton.dataset.imageTitle;

        zoom = 1;
        updateZoom();

        viewer.hidden = false;
        viewer.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

        closeButton.focus();
    }

    function closeViewer() {

        viewer.hidden = true;
        viewer.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

        zoom = 1;
        updateZoom();

        if (previousFocus) {
            previousFocus.focus();
        }
    }

    openButton.addEventListener('click', openViewer);

    closeButton.addEventListener('click', closeViewer);

    zoomInButton.addEventListener('click', function () {
        zoom = Math.min(MAX_ZOOM, zoom + ZOOM_STEP);
        updateZoom();
    });

    zoomOutButton.addEventListener('click', function () {
        zoom = Math.max(MIN_ZOOM, zoom - ZOOM_STEP);
        updateZoom();
    });

    zoomResetButton.addEventListener('click', function () {
        zoom = 1;
        updateZoom();

        viewerStage.scrollTo({
            top: 0,
            left: 0,
            behavior: 'smooth'
        });
    });

    viewer.addEventListener('click', function (event) {
        if (event.target === viewer) {
            closeViewer();
        }
    });

    document.addEventListener('keydown', function (event) {

        if (viewer.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            closeViewer();
        }

        if (event.key === '+' || event.key === '=') {
            zoom = Math.min(MAX_ZOOM, zoom + ZOOM_STEP);
            updateZoom();
        }

        if (event.key === '-') {
            zoom = Math.max(MIN_ZOOM, zoom - ZOOM_STEP);
            updateZoom();
        }

        if (event.key === '0') {
            zoom = 1;
            updateZoom();
        }

    });

});
</script>

@endsection
