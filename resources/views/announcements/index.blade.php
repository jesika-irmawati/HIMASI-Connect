@extends('layouts.app')

@section('title', 'Pengumuman Kegiatan — HIMASI Connect')

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => 'Draf', 'class' => 'text-bg-secondary', 'icon' => 'bi-pencil'],
            'published' => ['label' => 'Terbit', 'class' => 'text-bg-success', 'icon' => 'bi-megaphone'],
            'archived' => ['label' => 'Arsip', 'class' => 'text-bg-dark', 'icon' => 'bi-archive'],
        ];

        $hasFilter = $search !== '' || $category !== null || $status !== null || $important;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Pengumuman Kegiatan</li>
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
                    <span class="badge rounded-pill text-bg-light border mb-3">Pengumuman</span>
                    <h1 class="h2 fw-bold mb-2">Pengumuman Kegiatan</h1>
                    <p class="text-secondary mb-0">
                        Informasi resmi, kabar terbaru, dan pengumuman penting dari organisasi HIMASI.
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-megaphone me-1" aria-hidden="true"></i>
                        {{ $announcements->total() }} pengumuman
                    </span>

                    @if ($canCreate)
                        <a href="{{ route('announcements.create') }}" class="btn btn-primary mt-3">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            Buat Pengumuman
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('announcements.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari pengumuman</label>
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
                            placeholder="Cari judul atau isi pengumuman..."
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="category" class="form-label small fw-semibold">Kategori</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Semua</option>
                        @foreach ($categories as $categoryOption)
                            <option value="{{ $categoryOption }}" @if ($category === $categoryOption) selected @endif>
                                {{ $categoryOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($canManage)
                    <div class="col-6 col-lg-2">
                        <label for="status" class="form-label small fw-semibold">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua</option>
                            @foreach ($statuses as $statusValue => $statusLabel)
                                <option value="{{ $statusValue }}" @if ($status === $statusValue) selected @endif>
                                    {{ $statusLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-6 col-lg-2">
                    <div class="form-check mt-4 pt-2">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="important"
                            id="important"
                            value="1"
                            @checked($important)
                        >
                        <label class="form-check-label" for="important">Penting</label>
                    </div>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">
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
                    <h2 class="h5 mb-1">Daftar Pengumuman</h2>
                    <p class="small text-secondary mb-0">
                        @if ($hasFilter)
                            Menampilkan hasil pencarian dan filter yang dipilih.
                        @else
                            Informasi terbaru yang dapat diakses sesuai hak akses Anda.
                        @endif
                    </p>
                </div>

                @if ($announcements->count() > 0)
                    <span class="badge rounded-pill text-bg-light border">
                        {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }}
                        dari {{ $announcements->total() }}
                    </span>
                @endif
            </div>

            @forelse ($announcements as $announcement)
                @php
                    $badge = $statusBadges[$announcement->status] ?? [
                        'label' => ucfirst($announcement->status),
                        'class' => 'text-bg-light border',
                        'icon' => 'bi-circle',
                    ];
                @endphp

                <article class="card dashboard-card mb-3">
                    <div class="row g-0">
                        <div class="col-md-4">
                            @if ($announcement->image)
                                <img
                                    src="{{ asset('storage/'.$announcement->image) }}"
                                    alt="Gambar {{ $announcement->title }}"
                                    class="img-fluid h-100 w-100 rounded-start"
                                    style="min-height: 200px; object-fit: cover;"
                                >
                            @else
                                <div
                                    class="d-flex align-items-center justify-content-center bg-light h-100 rounded-start"
                                    style="min-height: 200px;"
                                >
                                    <i class="bi bi-megaphone display-5 text-secondary" aria-hidden="true"></i>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-8">
                            <div class="card-body h-100 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <span class="badge text-bg-light border">{{ $announcement->category }}</span>

                                    @if ($announcement->isImportant())
                                        <span class="badge text-bg-danger">
                                            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                                            Penting
                                        </span>
                                    @endif

                                    @if ($canManage)
                                        <span class="badge {{ $badge['class'] }}">
                                            <i class="bi {{ $badge['icon'] }} me-1" aria-hidden="true"></i>
                                            {{ $badge['label'] }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="h5 mb-2">
                                    <a
                                        href="{{ route('announcements.show', $announcement) }}"
                                        class="text-decoration-none text-body"
                                    >
                                        {{ $announcement->title }}
                                    </a>
                                </h3>

                                <div class="small text-secondary d-flex flex-column gap-1 mb-2">
                                    <span>
                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                        @if ($announcement->published_at)
                                            Diterbitkan {{ $announcement->published_at->locale('id')->translatedFormat('l, d F Y') }}
                                        @else
                                            Belum diterbitkan
                                        @endif
                                    </span>

                                    @if ($announcement->user)
                                        <span>
                                            <i class="bi bi-person me-1" aria-hidden="true"></i>
                                            {{ $announcement->user->name }}
                                        </span>
                                    @endif

                                    @if ($announcement->activity)
                                        <span>
                                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                            {{ $announcement->activity->title }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-secondary small mb-3">
                                    {{ \Illuminate\Support\Str::limit($announcement->content, 160) }}
                                </p>

                                <div class="d-flex flex-wrap gap-2 mt-auto">
                                    <a
                                        href="{{ route('announcements.show', $announcement) }}"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                        Detail
                                    </a>

                                    @if ($canUpdate)
                                        <a
                                            href="{{ route('announcements.edit', $announcement) }}"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                    @endif

                                    @if ($canPublish && $announcement->status !== 'published')
                                        <form
                                            method="POST"
                                            action="{{ route('announcements.publish', $announcement) }}"
                                            onsubmit="return confirm('Terbitkan pengumuman ini sekarang?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-send me-1" aria-hidden="true"></i>
                                                Terbitkan
                                            </button>
                                        </form>
                                    @endif

                                    @if ($canArchive && $announcement->status !== 'archived')
                                        <form
                                            method="POST"
                                            action="{{ route('announcements.archive', $announcement) }}"
                                            onsubmit="return confirm('Arsipkan pengumuman ini?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="btn btn-sm btn-outline-dark">
                                                <i class="bi bi-archive me-1" aria-hidden="true"></i>
                                                Arsipkan
                                            </button>
                                        </form>
                                    @endif

                                    @if ($canDelete)
                                        <form
                                            method="POST"
                                            action="{{ route('announcements.destroy', $announcement) }}"
                                            onsubmit="return confirm('Hapus pengumuman ini? Tindakan ini tidak dapat dibatalkan.')"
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
                        <i class="bi bi-megaphone display-5 text-secondary" aria-hidden="true"></i>
                        <h2 class="h5 mt-3">Belum ada pengumuman</h2>
                        <p class="text-secondary mb-3">
                            {{ $hasFilter ? 'Tidak ada pengumuman yang cocok dengan pencarian atau filter.' : 'Belum ada pengumuman yang tersedia untuk ditampilkan.' }}
                        </p>

                        @if ($hasFilter)
                            <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">
                                Tampilkan semua pengumuman
                            </a>
                        @elseif ($canCreate)
                            <a href="{{ route('announcements.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                Buat Pengumuman
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse

            @if ($announcements->hasPages())
                <div class="mt-3">
                    {{ $announcements->links() }}
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Pengumuman Penting</h2>
                    <p class="small text-secondary mb-0">Informasi yang memerlukan perhatian khusus.</p>
                </div>

                <div class="card-body">
                    @forelse ($importantAnnouncements as $importantAnnouncement)
                        <a
                            href="{{ route('announcements.show', $importantAnnouncement) }}"
                            class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                        >
                            <div class="fw-semibold">{{ $importantAnnouncement->title }}</div>
                            <div class="small text-secondary">
                                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                {{ $importantAnnouncement->published_at?->locale('id')->translatedFormat('d M Y') }}
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-info-circle display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">Belum ada pengumuman penting.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            @if ($canManage)
                <section class="card dashboard-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h2 class="h5 mb-1">Arsip Pengumuman</h2>
                            <p class="small text-secondary mb-0">Pengumuman yang telah diarsipkan.</p>
                        </div>
                        <span class="badge rounded-pill text-bg-light border">{{ $archiveCount }}</span>
                    </div>

                    <div class="card-body">
                        @forelse ($archivedAnnouncements as $archivedAnnouncement)
                            <a
                                href="{{ route('announcements.show', $archivedAnnouncement) }}"
                                class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                            >
                                <div class="fw-semibold">{{ $archivedAnnouncement->title }}</div>
                                <div class="small text-secondary">
                                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                    {{ $archivedAnnouncement->published_at?->locale('id')->translatedFormat('d M Y') ?? 'Tanpa tanggal terbit' }}
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-archive display-6 text-secondary" aria-hidden="true"></i>
                                <p class="text-secondary mb-0 mt-2">Belum ada pengumuman yang diarsipkan.</p>
                            </div>
                        @endforelse

                        @if ($archiveCount > 0)
                            <a
                                href="{{ route('announcements.index', ['status' => 'archived']) }}"
                                class="btn btn-sm btn-outline-secondary mt-3"
                            >
                                Lihat semua arsip
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Pengumuman</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Gunakan pencarian dan filter untuk menemukan informasi tertentu.</li>
                        <li class="mb-2">Pengumuman penting ditampilkan pada panel khusus.</li>
                        <li class="mb-2">Pengumuman yang telah diarsipkan tidak ditampilkan kepada pengguna biasa.</li>
                        <li>Pengelolaan pengumuman mengikuti hak akses pengguna.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
