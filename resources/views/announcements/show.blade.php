@extends('layouts.app')

@section('title', $announcement->title.' — HIMASI Connect')

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => 'Draf', 'class' => 'text-bg-secondary', 'icon' => 'bi-pencil'],
            'published' => ['label' => 'Terbit', 'class' => 'text-bg-success', 'icon' => 'bi-megaphone'],
            'archived' => ['label' => 'Arsip', 'class' => 'text-bg-dark', 'icon' => 'bi-archive'],
        ];

        $badge = $statusBadges[$announcement->status] ?? [
            'label' => ucfirst($announcement->status),
            'class' => 'text-bg-light border',
            'icon' => 'bi-circle',
        ];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('announcements.index') }}">Pengumuman Kegiatan</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($announcement->title, 50) }}</li>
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
                        <span class="badge text-bg-light border">{{ $announcement->category }}</span>

                        @if ($announcement->isImportant())
                            <span class="badge text-bg-danger">
                                <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                                Penting
                            </span>
                        @endif

                        <span class="badge {{ $badge['class'] }}">
                            <i class="bi {{ $badge['icon'] }} me-1" aria-hidden="true"></i>
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $announcement->title }}</h1>
                    <p class="text-secondary mb-0">
                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                        @if ($announcement->published_at)
                            Diterbitkan {{ $announcement->published_at->locale('id')->translatedFormat('l, d F Y, H:i') }} WIB
                        @else
                            Belum diterbitkan
                        @endif

                        <span class="mx-1">·</span>
                        <i class="bi bi-person me-1" aria-hidden="true"></i>
                        {{ $announcement->user?->name ?? 'Pengguna tidak tersedia' }}
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Kembali
                    </a>

                    @if ($canUpdate)
                        <a href="{{ route('announcements.edit', $announcement) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            Edit
                        </a>
                    @endif

                    @if ($canPublish)
                        <form
                            method="POST"
                            action="{{ route('announcements.publish', $announcement) }}"
                            onsubmit="return confirm('Terbitkan pengumuman ini sekarang?')"
                        >
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-send me-1" aria-hidden="true"></i>
                                Terbitkan
                            </button>
                        </form>
                    @endif

                    @if ($canArchive)
                        <form
                            method="POST"
                            action="{{ route('announcements.archive', $announcement) }}"
                            onsubmit="return confirm('Arsipkan pengumuman ini?')"
                        >
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-outline-dark">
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

                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            @if ($announcement->image)
                <section class="card dashboard-card mb-4">
                    <div class="ratio ratio-16x9 bg-light rounded overflow-hidden">
                        <img
                            src="{{ asset('storage/'.$announcement->image) }}"
                            alt="Gambar {{ $announcement->title }}"
                            style="object-fit: cover;"
                        >
                    </div>
                </section>
            @endif

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Isi Pengumuman</h2>
                    <p class="small text-secondary mb-0">Informasi resmi dari HIMASI.</p>
                </div>

                <div class="card-body">
                    <div class="text-break">
                        {!! nl2br(e($announcement->content)) !!}
                    </div>
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Pengumuman</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">Status</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Kategori</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $announcement->category }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Penting</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $announcement->isImportant() ? 'Ya' : 'Tidak' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Penulis</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $announcement->user?->name ?? '—' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Tanggal terbit</dt>
                        <dd class="col-7 text-end fw-semibold">
                            @if ($announcement->published_at)
                                {{ $announcement->published_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            @else
                                —
                            @endif
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Kegiatan</dt>
                        <dd class="col-7 text-end fw-semibold">
                            @if ($announcement->activity)
                                @if (auth()->user()?->hasPermission('activity.view'))
                                    <a href="{{ route('activities.show', $announcement->activity) }}">
                                        {{ $announcement->activity->title }}
                                    </a>
                                @else
                                    {{ $announcement->activity->title }}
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
