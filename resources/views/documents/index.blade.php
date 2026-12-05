@extends('layouts.app')

@section('title', 'Manajemen Dokumentasi — HIMASI Connect')

@section('content')
    @php
        $hasFilter = $search !== ''
            || $type !== null
            || $activityId !== null
            || $dateFrom !== null
            || $dateTo !== null;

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
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Manajemen Dokumentasi</li>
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
                    <span class="badge rounded-pill text-bg-light border mb-3">Dokumentasi</span>
                    <h1 class="h2 fw-bold mb-2">Manajemen Dokumentasi</h1>
                    <p class="text-secondary mb-0">
                        Kelola dokumentasi hasil pembahasan, keputusan, dan kegiatan organisasi HIMASI.
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-folder2-open me-1" aria-hidden="true"></i>
                        {{ $documents->total() }} dokumentasi
                    </span>

                    @if ($canCreate)
                        <a href="{{ route('documents.create') }}" class="btn btn-primary mt-3">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i>
                            Unggah Dokumentasi
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('documents.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari dokumentasi</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </span>
                        <input
                            type="search"
                            class="form-control"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari judul, deskripsi, atau nama file..."
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="type" class="form-label small fw-semibold">Jenis</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $typeOption)
                            <option value="{{ $typeOption }}" @if ($type === $typeOption) selected @endif>
                                {{ $typeOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="activity_id" class="form-label small fw-semibold">Kegiatan</label>
                    <select class="form-select" id="activity_id" name="activity_id">
                        <option value="">Semua kegiatan</option>
                        @foreach ($activities as $activityOption)
                            <option
                                value="{{ $activityOption->id }}"
                                @if ((string) $activityId === (string) $activityOption->id) selected @endif
                            >
                                {{ $activityOption->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="date_from" class="form-label small fw-semibold">Dari tanggal</label>
                    <input
                        type="date"
                        class="form-control"
                        id="date_from"
                        name="date_from"
                        value="{{ $dateFrom }}"
                    >
                </div>

                <div class="col-6 col-lg-3">
                    <label for="date_to" class="form-label small fw-semibold">Sampai tanggal</label>
                    <input
                        type="date"
                        class="form-control"
                        id="date_to"
                        name="date_to"
                        value="{{ $dateTo }}"
                    >
                </div>

                <div class="col-12 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Daftar Dokumentasi</h2>
                    <p class="small text-secondary mb-0">
                        @if ($hasFilter)
                            Menampilkan hasil pencarian dan filter yang dipilih.
                        @else
                            Dokumentasi terbaru yang dapat diakses sesuai hak akses Anda.
                        @endif
                    </p>
                </div>

                @if ($documents->count() > 0)
                    <span class="badge rounded-pill text-bg-light border">
                        {{ $documents->firstItem() }}–{{ $documents->lastItem() }}
                        dari {{ $documents->total() }}
                    </span>
                @endif
            </div>

            @forelse ($documents as $document)
                @php
                    $extension = strtolower(pathinfo($document->file_name, PATHINFO_EXTENSION));
                    $fileIcon = $fileIcons[$extension] ?? 'bi-file-earmark-text';
                @endphp

                <article class="card dashboard-card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-sm-row gap-3">
                            <div
                                class="rounded bg-light d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 76px; height: 76px;"
                            >
                                <i class="bi {{ $fileIcon }} display-6 text-primary" aria-hidden="true"></i>
                            </div>

                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <span class="badge text-bg-light border">{{ $document->type }}</span>
                                    <span class="badge text-bg-light border text-uppercase">{{ $extension ?: 'FILE' }}</span>

                                    @if ($document->activity)
                                        <span class="badge text-bg-info">
                                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                            {{ $document->activity->title }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="h5 mb-2">
                                    <a
                                        href="{{ route('documents.show', $document) }}"
                                        class="text-decoration-none text-body"
                                    >
                                        {{ $document->title }}
                                    </a>
                                </h3>

                                @if ($document->description)
                                    <p class="text-secondary small mb-2">
                                        {{ \Illuminate\Support\Str::limit($document->description, 160) }}
                                    </p>
                                @endif

                                <div class="small text-secondary d-flex flex-column gap-1">
                                    <span>
                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                        Diunggah {{ $document->created_at->locale('id')->translatedFormat('l, d F Y, H:i') }} WIB
                                    </span>

                                    <span>
                                        <i class="bi bi-person me-1" aria-hidden="true"></i>
                                        {{ $document->user?->name ?? 'Pengguna tidak tersedia' }}
                                        <span class="mx-1">·</span>
                                        <i class="bi bi-hdd me-1" aria-hidden="true"></i>
                                        {{ $document->fileSizeLabel() }}
                                    </span>

                                    <span class="text-break">
                                        <i class="bi bi-paperclip me-1" aria-hidden="true"></i>
                                        {{ $document->file_name }}
                                    </span>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <a
                                        href="{{ route('documents.show', $document) }}"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                        Detail
                                    </a>

                                    @if ($canDownload)
                                        <a
                                            href="{{ route('documents.download', $document) }}"
                                            class="btn btn-sm btn-outline-success"
                                        >
                                            <i class="bi bi-download me-1" aria-hidden="true"></i>
                                            Unduh
                                        </a>
                                    @endif

                                    @if ($canUpdate)
                                        <a
                                            href="{{ route('documents.edit', $document) }}"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                    @endif

                                    @if ($canDelete)
                                        <form
                                            method="POST"
                                            action="{{ route('documents.destroy', $document) }}"
                                            onsubmit="return confirm('Hapus dokumentasi ini? File yang tersimpan juga akan dihapus dan tindakan ini tidak dapat dibatalkan.')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash me-1" aria-hidden="true"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="card dashboard-card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-folder2-open display-5 text-secondary" aria-hidden="true"></i>
                        <h2 class="h5 mt-3">Belum ada dokumentasi</h2>
                        <p class="text-secondary mb-3">
                            {{ $hasFilter ? 'Tidak ada dokumentasi yang cocok dengan pencarian atau filter.' : 'Belum ada dokumentasi yang tersimpan untuk ditampilkan.' }}
                        </p>

                        @if ($hasFilter)
                            <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">
                                Tampilkan semua dokumentasi
                            </a>
                        @elseif ($canCreate)
                            <a href="{{ route('documents.create') }}" class="btn btn-primary">
                                <i class="bi bi-upload me-1" aria-hidden="true"></i>
                                Unggah Dokumentasi
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse

            @if ($documents->hasPages())
                <div class="mt-3">
                    {{ $documents->links() }}
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 mb-1">Jenis Dokumentasi</h2>
                        <p class="small text-secondary mb-0">Ringkasan dokumentasi per jenis.</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $documents->total() }}</span>
                </div>

                <div class="card-body">
                    @forelse ($typeCounts as $typeCount)
                        <a
                            href="{{ route('documents.index', ['type' => $typeCount->type]) }}"
                            class="d-flex justify-content-between align-items-center text-decoration-none text-body {{ $loop->last ? '' : 'pb-2 mb-2 border-bottom' }}"
                        >
                            <span>
                                <i class="bi bi-folder me-1 text-secondary" aria-hidden="true"></i>
                                {{ $typeCount->type }}
                            </span>
                            <span class="badge text-bg-light border">{{ $typeCount->total }}</span>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-folder2-open display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">Belum ada jenis dokumentasi.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Dokumentasi Terbaru</h2>
                    <p class="small text-secondary mb-0">Unggahan terakhir dari seluruh jenis.</p>
                </div>

                <div class="card-body">
                    @forelse ($recentDocuments as $recentDocument)
                        <a
                            href="{{ route('documents.show', $recentDocument) }}"
                            class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                        >
                            <div class="fw-semibold">{{ $recentDocument->title }}</div>
                            <div class="small text-secondary">
                                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                {{ $recentDocument->created_at->locale('id')->translatedFormat('d M Y') }}
                                <span class="mx-1">·</span>
                                {{ $recentDocument->type }}
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-file-earmark-text display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">Belum ada dokumentasi terbaru.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Dokumentasi</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Gunakan pencarian dan filter untuk menemukan dokumentasi tertentu.</li>
                        <li class="mb-2">File dokumentasi disimpan secara privat dan hanya dapat diunduh melalui sistem.</li>
                        <li class="mb-2">Setiap dokumentasi dapat dikaitkan dengan satu kegiatan organisasi.</li>
                        <li>Pengelolaan dokumentasi mengikuti hak akses pengguna.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
