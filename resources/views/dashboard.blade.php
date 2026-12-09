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

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ $roleLabel }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Selamat datang, :name', ['name' => $user->name]) }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Ringkasan informasi HIMASI Connect untuk :role pada :date.', ['role' => $roleLabel, 'date' => now()->locale(app()->getLocale())->translatedFormat('l, d F Y')]) }}
                    </p>
                </div>

                <div class="dashboard-hero-meta">
                    <div class="small text-secondary">{{ __('Terakhir masuk') }}</div>
                    <div class="fw-semibold">
                        {{ $user->last_login_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('Sesi pertama') }}
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="{{ __('Statistik dashboard') }}">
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

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Jadwal Kegiatan Mendatang') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Kegiatan terdekat yang akan dilaksanakan.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ __(':count kegiatan', ['count' => $upcomingActivities->count()]) }}</span>
                </div>

                <div class="card-body">
                    @forelse ($upcomingActivities as $activity)
                        <article class="schedule-item {{ $loop->last ? 'mb-0' : 'mb-3 pb-3 border-bottom' }}">
                            <div class="d-flex gap-3">
                                <div class="schedule-date">
                                    <span class="schedule-day">{{ $activity->starts_at->format('d') }}</span>
                                    <span class="schedule-month">{{ $activity->starts_at->locale(app()->getLocale())->translatedFormat('M') }}</span>
                                </div>

                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between gap-2">
                                        <h3 class="h6 fw-semibold mb-1">{{ $activity->title }}</h3>
                                        <span class="badge {{ $activityStatusClasses[$activity->status] ?? 'text-bg-secondary' }}">
                                            {{ $activityStatusLabels[$activity->status] ?? $activity->status }}
                                        </span>
                                    </div>

                                    <div class="small text-secondary d-flex flex-wrap gap-3">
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
                        <div class="text-center py-4">
                            <i class="bi bi-calendar-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">{{ __('Belum ada kegiatan mendatang.') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Pengumuman Terbaru') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Informasi resmi terbaru dari HIMASI.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ __(':count pengumuman', ['count' => $latestAnnouncements->count()]) }}</span>
                </div>

                <div class="card-body">
                    @forelse ($latestAnnouncements as $announcement)
                        <article class="announcement-item {{ $loop->last ? 'mb-0' : 'mb-3 pb-3 border-bottom' }}">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h3 class="h6 fw-semibold mb-0">{{ $announcement->title }}</h3>
                                @if ($announcement->isImportant())
                                    <span class="badge text-bg-danger">{{ __('Penting') }}</span>
                                @endif
                                <span class="badge text-bg-light border">{{ $announcement->category }}</span>
                            </div>

                            <p class="small text-secondary mb-2">
                                {{ \Illuminate\Support\Str::limit($announcement->content, 140) }}
                            </p>

                            <div class="small text-secondary d-flex flex-wrap gap-3">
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
                        <div class="text-center py-4">
                            <i class="bi bi-megaphone display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">{{ __('Belum ada pengumuman yang diterbitkan.') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            @if ($roleName === 'Super User')
                <section class="card dashboard-card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-1">{{ __('Akses Super User') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Kewenangan administratif sistem.') }}</p>
                    </div>

                    <div class="card-body">
                        <p class="small text-secondary">
                            {{ __('Anda dapat mengelola akun, peran, dan hak akses pengguna. Menu pengelolaan akan aktif setelah fitur manajemen pengguna diimplementasikan.') }}
                        </p>

                        <ul class="list-unstyled small mb-0">
                            <li class="d-flex gap-2 mb-2">
                                <i class="bi bi-check2-circle text-success" aria-hidden="true"></i>
                                <span>{{ __('Melihat ringkasan seluruh organisasi.') }}</span>
                            </li>
                            <li class="d-flex gap-2 mb-2">
                                <i class="bi bi-check2-circle text-success" aria-hidden="true"></i>
                                <span>{{ __('Mengelola pengguna, peran, dan hak akses.') }}</span>
                            </li>
                            <li class="d-flex gap-2">
                                <i class="bi bi-dash-circle text-secondary" aria-hidden="true"></i>
                                <span>{{ __('Tidak memberikan suara dalam voting.') }}</span>
                            </li>
                        </ul>
                    </div>
                </section>
            @elseif (in_array($roleName, ['Pengurus', 'Anggota'], true))
                <section class="card dashboard-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <h2 class="h5 mb-1">{{ __('Tugas Saya') }}</h2>
                            <p class="small text-secondary mb-0">{{ __('Tugas aktif yang ditugaskan kepada Anda.') }}</p>
                        </div>
                        <span class="badge rounded-pill text-bg-light border">{{ $myTasks->count() }}</span>
                    </div>

                    @if ($myTasks->isEmpty())
                        <div class="card-body text-center py-4">
                            <i class="bi bi-check2-circle display-6 text-success" aria-hidden="true"></i>
                            <p class="small text-secondary mb-0 mt-2">{{ __('Belum ada tugas aktif.') }}</p>
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($myTasks as $task)
                                <div class="list-group-item px-3 py-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="fw-semibold small">{{ $task->title }}</div>

                                        @if ($task->isOverdue())
                                            <span class="badge text-bg-danger">{{ __('Terlambat') }}</span>
                                        @elseif ($task->status === 'in_progress')
                                            <span class="badge text-bg-primary">{{ __('Dikerjakan') }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ __('Belum') }}</span>
                                        @endif
                                    </div>

                                    <div class="small text-secondary mt-1">
                                        {{ $task->activity?->title ?? __('Tanpa kegiatan') }}
                                        @if ($task->due_date)
                                            · {{ __('Tenggat :date', ['date' => $task->due_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($votingParticipation !== null)
                        <div class="card-body border-top">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-secondary">{{ __('Partisipasi voting aktif') }}</span>
                                <span class="fw-semibold">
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
                                <div class="progress-bar" style="width: {{ $votingParticipation['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endif
                </section>
            @elseif ($roleName === 'Pembina')
                <section class="card dashboard-card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-1">{{ __('Panduan Pembina') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Pemantauan dan arahan organisasi.') }}</p>
                    </div>

                    <div class="card-body">
                        <p class="small text-secondary">
                            {{ __('Sebagai Pembina, Anda dapat memantau kegiatan, mengikuti forum diskusi, dan melihat hasil voting. Anda tidak memberikan suara dalam voting.') }}
                        </p>

                        <div class="alert alert-info small mb-0">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                            {{ __('Arahan dan saran dapat disampaikan melalui forum diskusi.') }}
                        </div>
                    </div>
                </section>
            @endif

            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Aktivitas HIMASI') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Diskusi terbaru antaranggota.') }}</p>
                </div>

                @if ($recentDiscussions->isEmpty())
                    <div class="card-body text-center py-4">
                        <i class="bi bi-chat-square-text display-6 text-secondary" aria-hidden="true"></i>
                        <p class="small text-secondary mb-0 mt-2">{{ __('Belum ada aktivitas diskusi.') }}</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($recentDiscussions as $discussion)
                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="fw-semibold small">{{ $discussion->title }}</div>
                                    <span class="badge {{ $discussion->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $discussion->isOpen() ? __('Terbuka') : __('Ditutup') }}
                                    </span>
                                </div>

                                <div class="small text-secondary mt-1">
                                    {{ $discussion->user?->name ?? __('Pengguna') }}
                                    · {{ __(':count tanggapan', ['count' => $discussion->messages_count]) }}
                                    · {{ $discussion->created_at->locale(app()->getLocale())->diffForHumans() }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Kalender Kegiatan') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Jadwal kegiatan bulanan.') }}</p>
                    </div>

                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Navigasi bulan kalender') }}">
                        <a
                            href="{{ route('dashboard', ['month' => $calendar['previous']]) }}"
                            class="btn btn-outline-secondary"
                            aria-label="{{ __('Bulan sebelumnya') }}"
                        >
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </a>
                        <a
                            href="{{ route('dashboard', ['month' => $calendar['next']]) }}"
                            class="btn btn-outline-secondary"
                            aria-label="{{ __('Bulan berikutnya') }}"
                        >
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="fw-semibold text-center mb-3">{{ $calendar['label'] }}</div>

                    <div class="calendar-grid">
                        @foreach ([__('Sen'), __('Sel'), __('Rab'), __('Kam'), __('Jum'), __('Sab'), __('Min')] as $dayName)
                            <div class="calendar-weekday">{{ $dayName }}</div>
                        @endforeach

                        @foreach ($calendar['weeks'] as $week)
                            @foreach ($week as $day)
                                <div class="calendar-day {{ $day['inMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}">
                                    <div class="calendar-date">{{ $day['date']->day }}</div>

                                    @foreach ($day['activities']->take(2) as $activity)
                                        <div class="calendar-event" title="{{ $activity->title }}">
                                            {{ $activity->title }}
                                        </div>
                                    @endforeach

                                    @if ($day['activities']->count() > 2)
                                        <div class="calendar-more">+{{ $day['activities']->count() - 2 }}</div>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>

                    <div class="small text-secondary mt-3">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        {{ __('Kegiatan ditampilkan berdasarkan tanggal mulai.') }}
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
