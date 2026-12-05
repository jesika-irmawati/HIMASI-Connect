@extends('layouts.app')

@section('title', 'Manajemen Kegiatan — HIMASI Connect')

@section('content')
    @php
        $statusBadges = [
            'upcoming' => ['label' => 'Akan datang', 'class' => 'text-bg-primary', 'icon' => 'bi-hourglass-split'],
            'ongoing' => ['label' => 'Berlangsung', 'class' => 'text-bg-success', 'icon' => 'bi-broadcast'],
            'completed' => ['label' => 'Selesai', 'class' => 'text-bg-secondary', 'icon' => 'bi-check2-circle'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'text-bg-danger', 'icon' => 'bi-x-circle'],
        ];

        $hasFilter = $search !== '' || $status !== null;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Manajemen Kegiatan</li>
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
                    <span class="badge rounded-pill text-bg-light border mb-3">Kegiatan</span>
                    <h1 class="h2 fw-bold mb-2">Manajemen Kegiatan</h1>
                    <p class="text-secondary mb-0">
                        Kelola jadwal, lokasi, gambar, dan informasi kegiatan organisasi HIMASI.
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>
                        {{ $activities->total() }} kegiatan
                    </span>

                    @if ($canCreate)
                        <a href="{{ route('activities.create') }}" class="btn btn-primary mt-3">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            Tambah Kegiatan
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('activities.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-6">
                    <label for="search" class="form-label small fw-semibold">Cari kegiatan</label>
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
                            placeholder="Cari nama, deskripsi, atau lokasi kegiatan..."
                        >
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @if ($status === $statusValue) selected @endif>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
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
                    <h2 class="h5 mb-1">Daftar Kegiatan</h2>
                    <p class="small text-secondary mb-0">
                        @if ($hasFilter)
                            Menampilkan hasil pencarian dan filter yang dipilih.
                        @else
                            Seluruh kegiatan terbaru dan yang akan datang.
                        @endif
                    </p>
                </div>

                @if ($activities->count() > 0)
                    <span class="badge rounded-pill text-bg-light border">
                        {{ $activities->firstItem() }}–{{ $activities->lastItem() }}
                        dari {{ $activities->total() }}
                    </span>
                @endif
            </div>

            @forelse ($activities as $activity)
                @php
                    $badge = $statusBadges[$activity->status] ?? [
                        'label' => ucfirst($activity->status),
                        'class' => 'text-bg-light border',
                        'icon' => 'bi-circle',
                    ];
                @endphp

                <article class="card dashboard-card mb-3">
                    <div class="row g-0">
                        <div class="col-md-4">
                            @if ($activity->image)
                                <img
                                    src="{{ asset('storage/'.$activity->image) }}"
                                    alt="Gambar {{ $activity->title }}"
                                    class="img-fluid h-100 w-100 rounded-start"
                                    style="min-height: 200px; object-fit: cover;"
                                >
                            @else
                                <div
                                    class="d-flex align-items-center justify-content-center bg-light h-100 rounded-start"
                                    style="min-height: 200px;"
                                >
                                    <i class="bi bi-calendar-event display-5 text-secondary" aria-hidden="true"></i>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-8">
                            <div class="card-body h-100 d-flex flex-column">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <span class="badge {{ $badge['class'] }}">
                                        <i class="bi {{ $badge['icon'] }} me-1" aria-hidden="true"></i>
                                        {{ $badge['label'] }}
                                    </span>

                                    @if ($activity->type)
                                        <span class="badge text-bg-light border">{{ $activity->type }}</span>
                                    @endif
                                </div>

                                <h3 class="h5 mb-2">
                                    <a
                                        href="{{ route('activities.show', $activity) }}"
                                        class="text-decoration-none text-body"
                                    >
                                        {{ $activity->title }}
                                    </a>
                                </h3>

                                <div class="small text-secondary d-flex flex-column gap-1 mb-2">
                                    <span>
                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                        {{ $activity->starts_at->locale('id')->translatedFormat('l, d F Y, H:i') }} WIB
                                    </span>

                                    @if ($activity->location)
                                        <span>
                                            <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                                            {{ $activity->location }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-secondary small mb-3">
                                    {{ \Illuminate\Support\Str::limit($activity->description, 160) }}
                                </p>

                                <div class="d-flex flex-wrap gap-2 mt-auto">
                                    <a
                                        href="{{ route('activities.show', $activity) }}"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                        Detail
                                    </a>

                                    @if ($canUpdate)
                                        <a
                                            href="{{ route('activities.edit', $activity) }}"
                                            class="btn btn-sm btn-outline-secondary"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                    @endif

                                    @if ($canDelete)
                                        <form
                                            method="POST"
                                            action="{{ route('activities.destroy', $activity) }}"
                                            onsubmit="return confirm('Hapus kegiatan ini? Tindakan ini tidak dapat dibatalkan.')"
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
                        <i class="bi bi-calendar-x display-5 text-secondary" aria-hidden="true"></i>
                        <h2 class="h5 mt-3">Belum ada kegiatan</h2>
                        <p class="text-secondary mb-3">
                            {{ $hasFilter ? 'Tidak ada kegiatan yang cocok dengan pencarian atau filter.' : 'Mulai dengan menambahkan kegiatan pertama.' }}
                        </p>

                        @if ($hasFilter)
                            <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
                                Tampilkan semua kegiatan
                            </a>
                        @elseif ($canCreate)
                            <a href="{{ route('activities.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                Tambah Kegiatan
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse

            @if ($activities->hasPages())
                <div class="mt-3">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Kegiatan Mendatang</h2>
                    <p class="small text-secondary mb-0">Jadwal terdekat yang perlu dipersiapkan.</p>
                </div>

                <div class="card-body">
                    @forelse ($upcomingActivities as $upcoming)
                        <a
                            href="{{ route('activities.show', $upcoming) }}"
                            class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                        >
                            <div class="d-flex gap-3">
                                <div class="schedule-date flex-shrink-0">
                                    <span class="schedule-day">{{ $upcoming->starts_at->format('d') }}</span>
                                    <span class="schedule-month">
                                        {{ $upcoming->starts_at->locale('id')->translatedFormat('M') }}
                                    </span>
                                </div>

                                <div>
                                    <div class="fw-semibold">{{ $upcoming->title }}</div>
                                    <div class="small text-secondary">
                                        {{ $upcoming->starts_at->format('H:i') }} WIB
                                        @if ($upcoming->location)
                                            · {{ $upcoming->location }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-calendar-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">Belum ada kegiatan mendatang.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Kegiatan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Gunakan status yang sesuai agar kegiatan mudah dipantau.</li>
                        <li class="mb-2">Gambar membantu peserta mengenali kegiatan.</li>
                        <li class="mb-2">Satu voting hanya dapat dihubungkan ke satu kegiatan.</li>
                        <li>Perubahan dan penghapusan mengikuti hak akses pengguna.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
