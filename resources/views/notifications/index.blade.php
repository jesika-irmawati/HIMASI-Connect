@extends('layouts.app')

@section('title', __('Notifikasi — HIMASI Connect'))

@section('content')
    @php
        $hasFilter = $search !== '' || $type !== null || $status !== 'all';

        $statusCounts = [
            'all' => $stats[0]['value'],
            'unread' => $stats[1]['value'],
            'read' => $stats[2]['value'],
        ];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Notifikasi') }}</li>
        </ol>
    </nav>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            {{ session('error') }}
        </div>
    @endif

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Notifikasi') }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Notifikasi') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Pantau pemberitahuan kegiatan, pengumuman, voting, dan informasi sistem untuk akun Anda.') }}
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-bell me-1" aria-hidden="true"></i>
                        {{ __(':count notifikasi', ['count' => $notifications->total()]) }}
                    </span>

                    @if ($canMarkAllRead && $stats[1]['value'] > 0)
                        <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="mt-3">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-all me-1" aria-hidden="true"></i>
                                {{ __('Tandai Semua Dibaca') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="{{ __('Statistik notifikasi') }}">
        @foreach ($stats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="card dashboard-stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="small text-secondary mb-1">{{ $stat['label'] }}</div>
                                <div class="display-6 fw-bold lh-1 mb-2">{{ $stat['value'] }}</div>
                                <div class="small text-secondary">{{ $stat['hint'] }}</div>
                            </div>

                            <span class="stat-icon text-bg-{{ $stat['tone'] }}">
                                <i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </section>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="{{ __('Filter status baca') }}">
                @foreach ($statuses as $statusValue => $statusLabel)
                    @php
                        $statusQuery = array_filter([
                            'search' => $search !== '' ? $search : null,
                            'type' => $type,
                            'status' => $statusValue !== 'all' ? $statusValue : null,
                        ], fn ($value): bool => $value !== null && $value !== '');
                    @endphp

                    <a
                        href="{{ route('notifications.index', $statusQuery) }}"
                        class="btn btn-sm {{ $status === $statusValue ? 'btn-primary' : 'btn-outline-secondary' }}"
                        @if ($status === $statusValue) aria-current="true" @endif
                    >
                        {{ $statusLabel }}
                        <span class="badge rounded-pill {{ $status === $statusValue ? 'text-bg-light' : 'text-bg-light border' }} ms-1">
                            {{ $statusCounts[$statusValue] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('notifications.index') }}" class="row g-3 align-items-end" role="search">
                @if ($status !== 'all')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif

                <div class="col-12 col-lg-6">
                    <label for="search" class="form-label small fw-semibold">{{ __('Cari notifikasi') }}</label>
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
                            placeholder="{{ __('Cari judul atau isi notifikasi...') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="type" class="form-label small fw-semibold">{{ __('Jenis notifikasi') }}</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">{{ __('Semua jenis') }}</option>
                        @foreach ($types as $typeValue => $typeMeta)
                            <option value="{{ $typeValue }}" @if ($type === $typeValue) selected @endif>
                                {{ $typeMeta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        {{ __('Terapkan') }}
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary">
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
                    <h2 class="h5 mb-1">{{ __('Daftar Notifikasi') }}</h2>
                    <p class="small text-secondary mb-0">
                        @if ($hasFilter)
                            {{ __('Menampilkan hasil pencarian dan filter yang dipilih.') }}
                        @else
                            {{ __('Pemberitahuan terbaru untuk akun Anda.') }}
                        @endif
                    </p>
                </div>

                @if ($notifications->count() > 0)
                    <span class="badge rounded-pill text-bg-light border">
                        {{ __(':from–:to dari :total', ['from' => $notifications->firstItem(), 'to' => $notifications->lastItem(), 'total' => $notifications->total()]) }}
                    </span>
                @endif
            </div>

            @forelse ($notifications as $notification)
                @php
                    $typeMeta = $types[$notification->type] ?? [
                        'label' => ucfirst($notification->type),
                        'icon' => 'bi-bell',
                        'tone' => 'secondary',
                    ];
                    $isUnread = ! $notification->isRead();
                    $announcement = $notification->announcement;
                    $canOpenAnnouncement = $announcement !== null && auth()->user()->can('view', $announcement);
                @endphp

                <article class="card dashboard-card mb-3 {{ $isUnread ? 'border-start border-4 border-primary' : '' }}">
                    <div class="card-body">
                        <div class="d-flex gap-3">
                            <span class="stat-icon text-bg-{{ $typeMeta['tone'] }} flex-shrink-0">
                                <i class="bi {{ $typeMeta['icon'] }}" aria-hidden="true"></i>
                            </span>

                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <span class="badge text-bg-{{ $typeMeta['tone'] }}">
                                        {{ $typeMeta['label'] }}
                                    </span>

                                    @if ($isUnread)
                                        <span class="badge text-bg-danger">
                                            <i class="bi bi-dot" aria-hidden="true"></i>
                                            {{ __('Belum dibaca') }}
                                        </span>
                                    @else
                                        <span class="badge text-bg-light border">
                                            <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                                            {{ __('Sudah dibaca') }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="h5 mb-1 {{ $isUnread ? 'fw-semibold' : '' }}">
                                    {{ $notification->title }}
                                </h3>

                                <div class="small text-secondary mb-2">
                                    <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                    {{ $notification->created_at->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') }} WIB
                                    <span class="mx-1">·</span>
                                    {{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}
                                </div>

                                <p class="text-secondary mb-3">{{ $notification->content }}</p>

                                <div class="d-flex flex-wrap gap-2">
                                    @if ($canOpenAnnouncement)
                                        <a
                                            href="{{ route('announcements.show', $announcement) }}"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>
                                            {{ __('Buka Pengumuman') }}
                                        </a>
                                    @endif

                                    @if ($isUnread && $canMarkRead)
                                        <form method="POST" action="{{ route('notifications.mark-read', $notification) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                                                {{ __('Tandai Dibaca') }}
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
                        <i class="bi bi-bell-slash display-5 text-secondary" aria-hidden="true"></i>
                        <h2 class="h5 mt-3">{{ __('Belum ada notifikasi') }}</h2>
                        <p class="text-secondary mb-3">
                            {{ $hasFilter ? __('Tidak ada notifikasi yang cocok dengan pencarian atau filter.') : __('Belum ada notifikasi untuk ditampilkan.') }}
                        </p>

                        @if ($hasFilter)
                            <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary">
                                {{ __('Tampilkan semua notifikasi') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse

            @if ($notifications->hasPages())
                <div class="mt-3">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Ringkasan Jenis') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Jumlah notifikasi per kategori.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $stats[0]['value'] }}</span>
                </div>

                <div class="card-body">
                    @foreach ($types as $typeValue => $typeMeta)
                        @php
                            $typeQuery = array_filter([
                                'search' => $search !== '' ? $search : null,
                                'type' => $typeValue,
                                'status' => $status !== 'all' ? $status : null,
                            ], fn ($value): bool => $value !== null && $value !== '');
                        @endphp

                        <a
                            href="{{ route('notifications.index', $typeQuery) }}"
                            class="d-flex justify-content-between align-items-center text-decoration-none text-body {{ $loop->last ? '' : 'pb-2 mb-2 border-bottom' }}"
                        >
                            <span>
                                <i class="bi {{ $typeMeta['icon'] }} me-1 text-secondary" aria-hidden="true"></i>
                                {{ $typeMeta['label'] }}
                            </span>
                            <span class="badge text-bg-light border">
                                {{ $typeCounts->get($typeValue, 0) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Aksi Cepat') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Kelola notifikasi Anda dengan cepat.') }}</p>
                </div>

                <div class="card-body d-grid gap-2">
                    <a href="{{ route('notifications.index', ['status' => 'unread']) }}" class="btn btn-outline-primary">
                        <i class="bi bi-envelope me-1" aria-hidden="true"></i>
                        {{ __('Lihat Belum Dibaca') }}
                    </a>

                    <a href="{{ route('notifications.index', ['status' => 'read']) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-envelope-open me-1" aria-hidden="true"></i>
                        {{ __('Lihat Sudah Dibaca') }}
                    </a>

                    @if ($canMarkAllRead)
                        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-outline-success w-100">
                                <i class="bi bi-check2-all me-1" aria-hidden="true"></i>
                                {{ __('Tandai Semua Dibaca') }}
                            </button>
                        </form>
                    @endif

                    @if ($hasFilter)
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>
                            {{ __('Reset Filter') }}
                        </a>
                    @endif
                </div>
            </section>
        </aside>
    </div>
@endsection
