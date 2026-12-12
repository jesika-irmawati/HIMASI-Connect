@extends('layouts.app')

@section('title', __('Beranda — HIMASI Connect'))

@section('content')
    @php
        $activityStatusLabels = [
            'upcoming' => __('Akan datang'),
            'ongoing' => __('Berlangsung'),
            'completed' => __('Selesai'),
            'cancelled' => __('Dibatalkan'),
        ];

        $activityStatusClasses = [
            'upcoming' => 'text-bg-primary',
            'ongoing' => 'text-bg-success',
            'completed' => 'text-bg-secondary',
            'cancelled' => 'text-bg-danger',
        ];
    @endphp

    {{-- Sambutan Dashboard --}}
    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div>
                <span class="badge rounded-pill text-bg-light border mb-3">
                    {{ $roleLabel }}
                </span>

                <h1 class="mb-2">
                    {{ __('Selamat Datang di HIMASI Connect') }}
                </h1>

                <p class="mb-0 dashboard-hero-subtitle">
                    {{ __('Selamat datang, :name', ['name' => $user->name]) }}
                </p>
            </div>
        </div>
    </section>

    {{-- Statistik Dashboard --}}
    <section class="row g-3 mb-4" aria-label="{{ __('Statistik dashboard') }}">
        @foreach ($stats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <x-stat-card
                    :label="$stat['label']"
                    :value="$stat['value']"
                    :hint="$stat['hint']"
                    :icon="$stat['icon']"
                    :tone="$stat['tone']"
                />
            </div>
        @endforeach
    </section>

    {{-- Konten Utama Dashboard --}}
    <div class="row g-4">

        {{-- Kolom Kiri --}}
        <div class="col-lg-8">

            {{-- Jadwal Kegiatan Mendatang --}}
            @if ($canViewActivities)
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="mb-1">
                            {{ __('Jadwal Kegiatan Mendatang') }}
                        </h2>

                        <p class="small dashboard-card-description mb-0">
                            {{ __('Kegiatan terdekat yang akan dilaksanakan.') }}
                        </p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">
                        {{ __(':count kegiatan', ['count' => $upcomingActivities->count()]) }}
                    </span>
                </div>

                <div class="card-body">
                    @forelse ($upcomingActivities as $activity)
                        <article class="schedule-item {{ $loop->last ? 'mb-0' : 'mb-3 pb-3 border-bottom' }}">
                            <div class="d-flex gap-3">
                                <div class="schedule-date">
                                    <span class="schedule-day">
                                        {{ $activity->starts_at->format('d') }}
                                    </span>

                                    <span class="schedule-month">
                                        {{ $activity->starts_at->locale(app()->getLocale())->translatedFormat('M') }}
                                    </span>
                                </div>

                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between gap-2">
                                        <h3 class="schedule-title mb-1">
                                            {{ $activity->title }}
                                        </h3>

                                        <span class="badge {{ $activityStatusClasses[$activity->status] ?? 'text-bg-secondary' }}">
                                            {{ $activityStatusLabels[$activity->status] ?? $activity->status }}
                                        </span>
                                    </div>

                                    <div class="small dashboard-normal-text d-flex flex-wrap gap-3">
                                        <span>
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                            {{ $activity->starts_at->format('H:i') }} WIB
                                        </span>

                                        @if ($activity->location)
                                            <span>
                                                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                                                {{ $activity->location }}
                                            </span>
                                        @endif

                                        @if ($activity->type)
                                            <span>
                                                <i class="bi bi-tag me-1" aria-hidden="true"></i>
                                                {{ $activity->type }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <x-empty-state icon="bi-calendar-x">
                            <p class="dashboard-normal-text mb-0 mt-2">
                                {{ __('Belum ada kegiatan mendatang.') }}
                            </p>
                        </x-empty-state>
                    @endforelse
                </div>
            </section>
            @endif

            {{-- Pengumuman Terbaru --}}
            @if ($canViewAnnouncements)
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="mb-1">
                            {{ __('Pengumuman Terbaru') }}
                        </h2>

                        <p class="small dashboard-card-description mb-0">
                            {{ __('Informasi resmi terbaru dari HIMASI.') }}
                        </p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">
                        {{ __(':count pengumuman', ['count' => $latestAnnouncements->count()]) }}
                    </span>
                </div>

                <div class="card-body">
                    @forelse ($latestAnnouncements as $announcement)
                        <article class="announcement-item {{ $loop->last ? 'mb-0' : 'mb-3 pb-3 border-bottom' }}">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h3 class="announcement-title mb-0">
                                    {{ $announcement->title }}
                                </h3>

                                @if ($announcement->isImportant())
                                    <span class="badge text-bg-danger">
                                        {{ __('Penting') }}
                                    </span>
                                @endif

                                <span class="badge text-bg-light border">
                                    {{ $announcement->category }}
                                </span>
                            </div>

                            <p class="small dashboard-normal-text mb-2">
                                {{ \Illuminate\Support\Str::limit($announcement->content, 140) }}
                            </p>

                            <div class="small dashboard-normal-text d-flex flex-wrap gap-3">
                                <span>
                                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                    {{ $announcement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}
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
                        </article>
                    @empty
                        <x-empty-state icon="bi-megaphone">
                            <p class="dashboard-normal-text mb-0 mt-2">
                                {{ __('Belum ada pengumuman yang diterbitkan.') }}
                            </p>
                        </x-empty-state>
                    @endforelse
                </div>
            </section>
            @endif

            {{-- Aktivitas HIMASI --}}
            @if ($canViewForum)
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="mb-1">
                        {{ __('Aktivitas HIMASI') }}
                    </h2>

                    <p class="small dashboard-card-description mb-0">
                        {{ __('Diskusi terbaru antaranggota.') }}
                    </p>
                </div>

                @if ($recentDiscussions->isEmpty())
                    <div class="card-body">
                        <x-empty-state icon="bi-chat-square-text">
                            <p class="small dashboard-normal-text mb-0 mt-2">
                                {{ __('Belum ada aktivitas diskusi.') }}
                            </p>
                        </x-empty-state>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($recentDiscussions as $discussion)
                            <div class="list-group-item dashboard-activity-item px-3 py-3">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="dashboard-activity-title">
                                        {{ $discussion->title }}
                                    </div>

                                    <span class="badge {{ $discussion->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $discussion->isOpen() ? __('Terbuka') : __('Ditutup') }}
                                    </span>
                                </div>

                                <div class="small dashboard-normal-text mt-1">
                                    {{ $discussion->user?->name ?? __('Pengguna') }}
                                    · {{ __(':count tanggapan', ['count' => $discussion->messages_count]) }}
                                    · {{ $discussion->created_at->locale(app()->getLocale())->diffForHumans() }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
            @endif

            {{-- Identitas HIMASI Connect --}}
            <section class="card himasi-intro-card mt-4">
                <div class="card-body">
                    <div class="himasi-intro-icon-wrap">
                        <i class="bi bi-people-fill himasi-intro-icon" aria-hidden="true"></i>
                    </div>

                    <div class="himasi-intro-content">
                        <h2 class="himasi-intro-title">
                            HIMASI Connect
                        </h2>

                        <p class="himasi-intro-description mb-0">
                            {{ __('Menjadi ruang untuk saling terhubung, berbagi informasi dan mewujudkan program kerja yang lebih baik.') }}
                        </p>
                    </div>
                </div>
            </section>

        </div>

        {{-- Kolom Kanan --}}
        <div class="col-lg-4">

            {{-- Kartu Berdasarkan Role --}}
            @if ($roleName === 'Super User')
                <section class="card dashboard-card mb-4">
                    <div class="card-header">
                        <h2 class="mb-1">
                            {{ __('Akses Super User') }}
                        </h2>

                        <p class="small dashboard-card-description mb-0">
                            {{ __('Kewenangan administratif sistem.') }}
                        </p>
                    </div>

                    <div class="card-body">
                        <ul class="list-unstyled small dashboard-normal-text mb-0">
                            <li class="d-flex gap-2 mb-2">
                                <i class="bi bi-check2-circle text-success" aria-hidden="true"></i>
                                <span>
                                    {{ __('Melihat ringkasan seluruh organisasi.') }}
                                </span>
                            </li>

                            <li class="d-flex gap-2 mb-2">
                                <i class="bi bi-check2-circle text-success" aria-hidden="true"></i>
                                <span>
                                    {{ __('Mengelola pengguna, peran, dan hak akses.') }}
                                </span>
                            </li>

                            <li class="d-flex gap-2">
                                <i class="bi bi-dash-circle text-secondary" aria-hidden="true"></i>
                                <span>
                                    {{ __('Tidak memberikan suara dalam voting.') }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>

            @elseif (in_array($roleName, ['Pengurus', 'Anggota'], true))
                @if ($canViewTasks || $votingParticipation !== null)
                <section class="card dashboard-card mb-4">
                    @if ($canViewTasks)
                        <div class="card-header d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <h2 class="mb-1">
                                    {{ __('Tugas Saya') }}
                                </h2>

                                <p class="small dashboard-card-description mb-0">
                                    {{ __('Tugas aktif yang ditugaskan kepada Anda.') }}
                                </p>
                            </div>

                            <span class="badge rounded-pill text-bg-light border">
                                {{ $myTasks->count() }}
                            </span>
                        </div>

                        @if ($myTasks->isEmpty())
                            <div class="card-body">
                                <x-empty-state icon="bi-check2-circle" class="dashboard-task-empty">
                                    <p class="small dashboard-normal-text mb-0 mt-2">
                                        {{ __('Belum ada tugas aktif.') }}
                                    </p>
                                </x-empty-state>
                            </div>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($myTasks as $task)
                                    <div class="list-group-item dashboard-activity-item px-3 py-3">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div class="dashboard-activity-title">
                                                {{ $task->title }}
                                            </div>

                                            @if ($task->isOverdue())
                                                <span class="badge text-bg-danger">
                                                    {{ __('Terlambat') }}
                                                </span>
                                            @elseif ($task->status === 'in_progress')
                                                <span class="badge text-bg-primary">
                                                    {{ __('Dikerjakan') }}
                                                </span>
                                            @else
                                                <span class="badge text-bg-secondary">
                                                    {{ __('Belum') }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="small dashboard-normal-text mt-1">
                                            {{ $task->activity?->title ?? __('Tanpa kegiatan') }}

                                            @if ($task->due_date)
                                                · {{ __('Tenggat :date', ['date' => $task->due_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if ($votingParticipation !== null)
                        <div class="card-body border-top">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="dashboard-normal-text">
                                    {{ __('Partisipasi voting aktif') }}
                                </span>

                                <span class="fw-semibold dashboard-normal-text">
                                    {{ $votingParticipation['voted'] }}/{{ $votingParticipation['active'] }}
                                </span>
                            </div>

                            <div
                                class="progress"
                                role="progressbar"
                                aria-label="{{ __('Partisipasi voting aktif') }}"
                                aria-valuenow="{{ $votingParticipation['percentage'] }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                style="height: .5rem;"
                            >
                                <div
                                    class="progress-bar"
                                    style="width: {{ $votingParticipation['percentage'] }}%"
                                ></div>
                            </div>
                        </div>
                    @endif
                </section>
                @endif

            @elseif ($roleName === 'Pembina')
                <section class="card dashboard-card mb-4">
                    <div class="card-header">
                        <h2 class="mb-1">
                            {{ __('Panduan Pembina') }}
                        </h2>

                        <p class="small dashboard-card-description mb-0">
                            {{ __('Pemantauan dan arahan organisasi.') }}
                        </p>
                    </div>

                    <div class="card-body">
                        <p class="small dashboard-normal-text">
                            {{ __('Sebagai Pembina, Anda dapat memantau kegiatan, mengikuti forum diskusi, dan melihat hasil voting. Anda tidak memberikan suara dalam voting.') }}
                        </p>

                        <x-alert type="info" icon="bi-info-circle" class="small mb-0">
                            {{ __('Arahan dan saran dapat disampaikan melalui forum diskusi.') }}
                        </x-alert>
                    </div>
                </section>
            @endif

            {{-- Kalender Kegiatan --}}
            @if ($calendar)
            <section class="card dashboard-card dashboard-calendar-card">
                <div class="card-header text-center">
                    <h2 class="mb-1">
                        {{ __('Kalender Kegiatan') }}
                    </h2>

                    <p class="small dashboard-card-description mb-0">
                        {{ __('Jadwal kegiatan bulanan.') }}
                    </p>
                </div>

                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <a
                            href="{{ route('dashboard', ['month' => $calendar['previous']]) }}"
                            class="btn btn-outline-secondary btn-sm"
                            aria-label="{{ __('Bulan sebelumnya') }}"
                        >
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </a>

                        <div class="flex-grow-1 fw-semibold text-center dashboard-normal-text">
                            {{ $calendar['label'] }}
                        </div>

                        <a
                            href="{{ route('dashboard', ['month' => $calendar['next']]) }}"
                            class="btn btn-outline-secondary btn-sm"
                            aria-label="{{ __('Bulan berikutnya') }}"
                        >
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="calendar-grid">
                        @foreach ([__('Sen'), __('Sel'), __('Rab'), __('Kam'), __('Jum'), __('Sab'), __('Min')] as $dayName)
                            <div class="calendar-weekday">
                                {{ $dayName }}
                            </div>
                        @endforeach

                        @foreach ($calendar['weeks'] as $week)
                            @foreach ($week as $day)
                                <div class="calendar-day {{ $day['inMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}">
                                    <div class="calendar-date">
                                        {{ $day['date']->day }}
                                    </div>

                                    @foreach ($day['activities']->take(2) as $activity)
                                        <div class="calendar-event" title="{{ $activity->title }}">
                                            {{ $activity->title }}
                                        </div>
                                    @endforeach

                                    @if ($day['activities']->count() > 2)
                                        <div class="calendar-more">
                                            +{{ $day['activities']->count() - 2 }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>

                    <div class="small dashboard-normal-text mt-3">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        {{ __('Kegiatan ditampilkan berdasarkan tanggal mulai.') }}
                    </div>
                </div>
            </section>
            @endif

        </div>
    </div>
@endsection