@extends('layouts.app')

@section('title', $document->title.' — HIMASI Connect')

@section('content')
    @php
        $extension = strtolower(pathinfo($document->file_name, PATHINFO_EXTENSION));

        $fileIcons = [
            'pdf' => 'bi-file-earmark-pdf',
            'doc' => 'bi-file-earmark-word',
            'docx' => 'bi-file-earmark-word',
            'xls' => 'bi-file-earmark-excel',
            'xlsx' => 'bi-file-earmark-excel',
            'ppt' => 'bi-file-earmark-slides',
            'pptx' => 'bi-file-earmark-slides',
            'txt' => 'bi-file-earmark-text',
            'jpg' => 'bi-file-earmark-image',
            'jpeg' => 'bi-file-earmark-image',
            'png' => 'bi-file-earmark-image',
        ];

        $fileIcon = $fileIcons[$extension] ?? 'bi-file-earmark-text';
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('documents.index') }}">{{ __('Manajemen Dokumentasi') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($document->title, 50) }}</li>
        </ol>
    </nav>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge text-bg-light border">{{ $document->type }}</span>
                        <span class="badge text-bg-light border text-uppercase">{{ $extension ?: 'FILE' }}</span>

                        @if ($document->activity)
                            <span class="badge text-bg-info">
                                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                {{ $document->activity->title }}
                            </span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $document->title }}</h1>
                    <p class="text-secondary mb-0">
                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                        {{ __('Diunggah :date WIB', ['date' => $document->created_at->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i')]) }}

                        <span class="mx-1">·</span>
                        <i class="bi bi-person me-1" aria-hidden="true"></i>
                        {{ $document->user?->name ?? __('Pengguna tidak tersedia') }}
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        {{ __('Kembali') }}
                    </a>

                    @if ($canDownload)
                        <a href="{{ route('documents.download', $document) }}" class="btn btn-success">
                            <i class="bi bi-download me-1" aria-hidden="true"></i>
                            {{ __('Unduh File') }}
                        </a>
                    @endif

                    @if ($canUpdate)
                        <a href="{{ route('documents.edit', $document) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            {{ __('Edit') }}
                        </a>
                    @endif

                    @if ($canDelete)
                        <x-confirm-modal
                            id="delete-document-{{ $document->id }}"
                            action="{{ route('documents.destroy', $document) }}"
                            method="DELETE"
                            title="{{ __('Hapus dokumentasi') }}"
                            message="{{ __('Hapus dokumentasi ini? File yang tersimpan juga akan dihapus dan tindakan ini tidak dapat dibatalkan.') }}"
                            confirm-label="{{ __('Hapus') }}"
                            confirm-icon="bi-trash"
                            trigger-label="{{ __('Hapus') }}"
                            trigger-icon="bi-trash"
                            trigger-class="btn btn-outline-danger"
                        />
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Deskripsi Dokumentasi') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Konteks dan ringkasan isi dokumentasi.') }}</p>
                </div>

                <div class="card-body">
                    @if ($document->description)
                        <div class="text-break">
                            {!! nl2br(e($document->description)) !!}
                        </div>
                    @else
                        <p class="text-secondary mb-0">{{ __('Tidak ada deskripsi untuk dokumentasi ini.') }}</p>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi File') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('File disimpan secara privat dan tidak dapat diakses langsung.') }}</p>
                </div>

                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                        <div
                            class="rounded bg-light d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width: 88px; height: 88px;"
                        >
                            <i class="bi {{ $fileIcon }} display-5 text-primary" aria-hidden="true"></i>
                        </div>

                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-break">{{ $document->file_name }}</div>
                            <div class="small text-secondary">
                                {{ $document->fileSizeLabel() }}
                                <span class="mx-1">·</span>
                                {{ $document->file_mime ?: __('Tipe file tidak diketahui') }}
                            </div>
                        </div>

                        @if ($canDownload)
                            <a href="{{ route('documents.download', $document) }}" class="btn btn-outline-success">
                                <i class="bi bi-download me-1" aria-hidden="true"></i>
                                {{ __('Unduh') }}
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Dokumentasi') }}</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">{{ __('Jenis') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $document->type }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Pengunggah') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $document->user?->name ?? '—' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Tanggal unggah') }}</dt>
                        <dd class="col-7 text-end fw-semibold">
                            {{ $document->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Ukuran file') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $document->fileSizeLabel() }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Kegiatan') }}</dt>
                        <dd class="col-7 text-end fw-semibold">
                            @if ($document->activity)
                                @if (auth()->user()?->hasPermission('activity.view'))
                                    <a href="{{ route('activities.show', $document->activity) }}">
                                        {{ $document->activity->title }}
                                    </a>
                                @else
                                    {{ $document->activity->title }}
                                @endif
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                </div>
            </section>
        </aside>
    </div>
@endsection
