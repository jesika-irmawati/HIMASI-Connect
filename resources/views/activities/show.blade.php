@extends('layouts.app')

@section('title', e($activity->title).' — HIMASI Connect')

@section('content')
    @php
        $statusBadges = [
            'upcoming' => ['label' => 'Akan datang', 'class' => 'text-bg-primary', 'icon' => 'bi-hourglass-split'],
            'ongoing' => ['label' => 'Berlangsung', 'class' => 'text-bg-success', 'icon' => 'bi-broadcast'],
            'completed' => ['label' => 'Selesai', 'class' => 'text-bg-secondary', 'icon' => 'bi-check2-circle'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'text-bg-danger', 'icon' => 'bi-x-circle'],
        ];

        $badge = $statusBadges[$activity->status] ?? [
            'label' => ucfirst($activity->status),
            'class' => 'text-bg-light border',
            'icon' => 'bi-circle',
        ];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Manajemen Kegiatan</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($activity->title, 50) }}</li>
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
                        <span class="badge {{ $badge['class'] }}">
                            <i class="bi {{ $badge['icon'] }} me-1" aria-hidden="true"></i>
                            {{ $badge['label'] }}
                        </span>

                        @if ($activity->type)
                            <span class="badge rounded-pill text-bg-light border">{{ $activity->type }}</span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $activity->title }}</h1>
                    <p class="text-secondary mb-0">
                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                        {{ $activity->starts_at->locale('id')->translatedFormat('l, d F Y, H:i') }} WIB
                        @if ($activity->location)
                            <span class="mx-1">·</span>
                            <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                            {{ $activity->location }}
                        @endif
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Kembali
                    </a>

                    @if ($canUpdate)
                        <a href="{{ route('activities.edit', $activity) }}" class="btn btn-primary">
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
            @if ($activity->image)
                <section class="card dashboard-card mb-4">
                    <div class="ratio ratio-16x9 bg-light rounded overflow-hidden">
                        <img
                            src="{{ asset('storage/'.$activity->image) }}"
                            alt="Gambar {{ $activity->title }}"
                            style="object-fit: cover;"
                        >
                    </div>
                </section>
            @endif

            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Deskripsi Kegiatan</h2>
                    <p class="small text-secondary mb-0">Informasi lengkap mengenai kegiatan ini.</p>
                </div>

                <div class="card-body">
                    <div class="text-break">
                        {!! nl2br(e($activity->description)) !!}
                    </div>
                </div>
            </section>

            @if ($activity->voting)
                <section class="card dashboard-card">
                    <div class="card-header">
                        <h2 class="h5 mb-1">Voting Terkait</h2>
                        <p class="small text-secondary mb-0">Kegiatan ini terhubung dengan voting organisasi.</p>
                    </div>

                    <div class="card-body">
                        @if (auth()->user()?->hasPermission('voting.view'))
                            <a href="{{ route('voting.show', $activity->voting) }}" class="btn btn-outline-primary">
                                <i class="bi bi-check2-square me-1" aria-hidden="true"></i>
                                Lihat Voting: {{ $activity->voting->title }}
                            </a>
                        @else
                            <p class="mb-0">{{ $activity->voting->title }}</p>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Kegiatan</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">Jenis</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->type ?: '—' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Status</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Waktu</dt>
                        <dd class="col-7 text-end fw-semibold">
                            {{ $activity->starts_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Lokasi</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->location ?: '—' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Pembagian tugas</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->tasks_count }} tugas</dd>

                        <dt class="col-5 text-secondary fw-normal">Pengumuman</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->announcements_count }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Dokumentasi</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->documents_count }}</dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Terkait</h2>
                </div>

                <div class="card-body">
                    <p class="small text-secondary mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Pembagian tugas dan dokumentasi kegiatan akan tersedia melalui modul terkait
                        sesuai hak akses pengguna.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
