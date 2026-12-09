@extends('layouts.app')

@section('title', __('Pengumuman Kegiatan — HIMASI Connect'))

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => __('Draf'), 'class' => 'text-bg-secondary', 'icon' => 'bi-pencil'],
            'published' => ['label' => __('Terbit'), 'class' => 'text-bg-success', 'icon' => 'bi-megaphone'],
            'archived' => ['label' => __('Arsip'), 'class' => 'text-bg-dark', 'icon' => 'bi-archive'],
        ];

        $hasFilter = $search !== '' || $category !== null || $status !== null || $important;
    @endphp

    <x-page-header
        title="{{ __('Pengumuman Kegiatan') }}"
        badge="{{ __('Pengumuman') }}"
        description="{{ __('Informasi resmi, kabar terbaru, dan pengumuman penting dari organisasi HIMASI.') }}"
    >
        <x-slot:alerts>
            @if (session('status'))
                <x-alert type="success" icon="bi-check-circle" role="status">{{ session('status') }}</x-alert>
            @endif
        </x-slot:alerts>

        <span class="badge text-bg-light border">
            <i class="bi bi-megaphone me-1" aria-hidden="true"></i>
            {{ __(':count pengumuman', ['count' => $announcements->total()]) }}
        </span>

        @if ($canCreate)
            <a href="{{ route('announcements.create') }}" class="btn btn-primary mt-3">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                {{ __('Buat Pengumuman') }}
            </a>
        @endif
    </x-page-header>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('announcements.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">{{ __('Cari pengumuman') }}</label>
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
                            placeholder="{{ __('Cari judul atau isi pengumuman...') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="category" class="form-label small fw-semibold">{{ __('Kategori') }}</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($categories as $categoryOption)
                            <option value="{{ $categoryOption }}" @if ($category === $categoryOption) selected @endif>
                                {{ $categoryOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($canManage)
                    <div class="col-6 col-lg-2">
                        <label for="status" class="form-label small fw-semibold">{{ __('Status') }}</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">{{ __('Semua') }}</option>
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
                        <label class="form-check-label" for="important">{{ __('Penting') }}</label>
                    </div>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        {{ __('Terapkan') }}
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">
                            {{ __('Reset') }}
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
                    <h2 class="h5 mb-1">{{ __('Daftar Pengumuman') }}</h2>
                    <p class="small text-secondary mb-0">
                        @if ($hasFilter)
                            {{ __('Menampilkan hasil pencarian dan filter yang dipilih.') }}
                        @else
                            {{ __('Informasi terbaru yang dapat diakses sesuai hak akses Anda.') }}
                        @endif
                    </p>
                </div>

                @if ($announcements->count() > 0)
                    <span class="badge rounded-pill text-bg-light border">
                        {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }}
                        {{ __('dari') }} {{ $announcements->total() }}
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
                                    alt="{{ __('Gambar :title', ['title' => $announcement->title]) }}"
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
                                            {{ __('Penting') }}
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
                                            {{ __('Diterbitkan') }} {{ $announcement->published_at->locale(app()->getLocale())->translatedFormat('l, d F Y') }}
                                        @else
                                            {{ __('Belum diterbitkan') }}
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
                                        {{ __('Detail') }}
                                    </a>

                                    @if ($canUpdate)
                                        <a
                                            href="{{ route('announcements.edit', $announcement) }}"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                            {{ __('Edit') }}
                                        </a>
                                    @endif

                                    @if ($canPublish && $announcement->status !== 'published')
                                        <x-confirm-modal
                                            id="publish-announcement-{{ $announcement->id }}"
                                            action="{{ route('announcements.publish', $announcement) }}"
                                            method="PATCH"
                                            title="{{ __('Terbitkan pengumuman') }}"
                                            message="{{ __('Terbitkan pengumuman ini sekarang?') }}"
                                            confirm-label="{{ __('Terbitkan') }}"
                                            confirm-icon="bi-send"
                                            confirm-variant="success"
                                            trigger-label="{{ __('Terbitkan') }}"
                                            trigger-icon="bi-send"
                                            trigger-class="btn btn-sm btn-outline-success"
                                        />
                                    @endif

                                    @if ($canArchive && $announcement->status !== 'archived')
                                        <x-confirm-modal
                                            id="archive-announcement-{{ $announcement->id }}"
                                            action="{{ route('announcements.archive', $announcement) }}"
                                            method="PATCH"
                                            title="{{ __('Arsipkan pengumuman') }}"
                                            message="{{ __('Arsipkan pengumuman ini?') }}"
                                            confirm-label="{{ __('Arsipkan') }}"
                                            confirm-icon="bi-archive"
                                            confirm-variant="dark"
                                            trigger-label="{{ __('Arsipkan') }}"
                                            trigger-icon="bi-archive"
                                            trigger-class="btn btn-sm btn-outline-dark"
                                        />
                                    @endif

                                    @if ($canDelete)
                                        <x-confirm-modal
                                            id="delete-announcement-{{ $announcement->id }}"
                                            action="{{ route('announcements.destroy', $announcement) }}"
                                            method="DELETE"
                                            title="{{ __('Hapus pengumuman') }}"
                                            message="{{ __('Hapus pengumuman ini? Tindakan ini tidak dapat dibatalkan.') }}"
                                            confirm-label="{{ __('Hapus') }}"
                                            confirm-icon="bi-trash"
                                            trigger-label="{{ __('Hapus') }}"
                                            trigger-icon="bi-trash"
                                            trigger-class="btn btn-sm btn-outline-danger"
                                        />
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
                        <h2 class="h5 mt-3">{{ __('Belum ada pengumuman') }}</h2>
                        <p class="text-secondary mb-3">
                            {{ $hasFilter ? __('Tidak ada pengumuman yang cocok dengan pencarian atau filter.') : __('Belum ada pengumuman yang tersedia untuk ditampilkan.') }}
                        </p>

                        @if ($hasFilter)
                            <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">
                                {{ __('Tampilkan semua pengumuman') }}
                            </a>
                        @elseif ($canCreate)
                            <a href="{{ route('announcements.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                {{ __('Buat Pengumuman') }}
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
                    <h2 class="h5 mb-1">{{ __('Pengumuman Penting') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Informasi yang memerlukan perhatian khusus.') }}</p>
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
                                {{ $importantAnnouncement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-info-circle display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">{{ __('Belum ada pengumuman penting.') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>

            @if ($canManage)
                <section class="card dashboard-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h2 class="h5 mb-1">{{ __('Arsip Pengumuman') }}</h2>
                            <p class="small text-secondary mb-0">{{ __('Pengumuman yang telah diarsipkan.') }}</p>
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
                                    {{ $archivedAnnouncement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? __('Tanpa tanggal terbit') }}
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-archive display-6 text-secondary" aria-hidden="true"></i>
                                <p class="text-secondary mb-0 mt-2">{{ __('Belum ada pengumuman yang diarsipkan.') }}</p>
                            </div>
                        @endforelse

                        @if ($archiveCount > 0)
                            <a
                                href="{{ route('announcements.index', ['status' => 'archived']) }}"
                                class="btn btn-sm btn-outline-secondary mt-3"
                            >
                                {{ __('Lihat semua arsip') }}
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Pengumuman') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan pencarian dan filter untuk menemukan informasi tertentu.') }}</li>
                        <li class="mb-2">{{ __('Pengumuman penting ditampilkan pada panel khusus.') }}</li>
                        <li class="mb-2">{{ __('Pengumuman yang telah diarsipkan tidak ditampilkan kepada pengguna biasa.') }}</li>
                        <li>{{ __('Pengelolaan pengumuman mengikuti hak akses pengguna.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
