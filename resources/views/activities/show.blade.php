@extends('layouts.app')

@section('title', e($activity->title).' — HIMASI Connect')

@section('content')
    @php
        $statusBadges = [
            'upcoming' => ['label' => __('Akan datang'), 'class' => 'text-bg-primary', 'icon' => 'bi-hourglass-split'],
            'ongoing' => ['label' => __('Berlangsung'), 'class' => 'text-bg-success', 'icon' => 'bi-broadcast'],
            'completed' => ['label' => __('Selesai'), 'class' => 'text-bg-secondary', 'icon' => 'bi-check2-circle'],
            'cancelled' => ['label' => __('Dibatalkan'), 'class' => 'text-bg-danger', 'icon' => 'bi-x-circle'],
        ];

        $badge = $statusBadges[$activity->status] ?? [
            'label' => ucfirst($activity->status),
            'class' => 'text-bg-light border',
            'icon' => 'bi-circle',
        ];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">{{ __('Manajemen Kegiatan') }}</a></li>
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
                        {{ $activity->starts_at->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') }} WIB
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
                        {{ __('Kembali') }}
                    </a>

                    @if ($canUpdate)
                        <a href="{{ route('activities.edit', $activity) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            {{ __('Edit') }}
                        </a>
                    @endif

                    @if ($canDelete)
                        <x-confirm-modal
                            id="delete-activity-{{ $activity->id }}"
                            action="{{ route('activities.destroy', $activity) }}"
                            method="DELETE"
                            title="{{ __('Hapus kegiatan') }}"
                            message="{{ __('Hapus kegiatan ini? Tindakan ini tidak dapat dibatalkan.') }}"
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
            @if ($activity->image)
                <section class="card dashboard-card mb-4">
                    <div class="ratio ratio-16x9 bg-light rounded overflow-hidden">
                        <img
                            src="{{ asset('storage/'.$activity->image) }}"
                            alt="{{ __('Gambar :title', ['title' => $activity->title]) }}"
                            style="object-fit: cover;"
                        >
                    </div>
                </section>
            @endif

            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Deskripsi Kegiatan') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Informasi lengkap mengenai kegiatan ini.') }}</p>
                </div>

                <div class="card-body">
                    <div class="text-break">
                        {!! nl2br(e($activity->description)) !!}
                    </div>
                </div>
            </section>

            @if ($canViewTasks)
                <section class="card dashboard-card mb-4" id="tugas">
                    <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3">
                        <div>
                            <h2 class="h5 mb-1">{{ __('Pembagian Tugas') }}</h2>
                            <p class="small text-secondary mb-0">
                                {{ __('Penanggung jawab, status, dan tenggat setiap tugas kegiatan.') }}
                            </p>
                        </div>

                        @if ($canManageTasks)
                            <button
                                class="btn btn-primary btn-sm"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#taskCreateForm"
                                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"
                                aria-controls="taskCreateForm"
                            >
                                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                {{ __('Tambah Tugas') }}
                            </button>
                        @endif
                    </div>

                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <div class="fw-semibold mb-1">{{ __('Periksa kembali data tugas.') }}</div>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($canManageTasks)
                            <div class="collapse {{ $errors->any() ? 'show' : '' }} mb-4" id="taskCreateForm">
                                <div class="border rounded-3 bg-light-subtle p-3">
                                    <h3 class="h6 mb-3">{{ __('Tambah Tugas') }}</h3>

                                    <form method="POST" action="{{ route('activities.tasks.store', $activity) }}">
                                        @csrf

                                        @include('activities.partials.task-form', [
                                            'task' => null,
                                            'submitLabel' => __('Simpan Tugas'),
                                        ])
                                    </form>
                                </div>
                            </div>
                        @endif

                        @if ($tasks->isEmpty())
                            <div class="text-center text-secondary py-4">
                                <i class="bi bi-list-check fs-3 d-block mb-2" aria-hidden="true"></i>
                                <p class="mb-0">{{ __('Belum ada pembagian tugas untuk kegiatan ini.') }}</p>
                            </div>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($tasks as $task)
                                    @php
                                        $taskBadges = [
                                            'todo' => ['label' => __('Belum dikerjakan'), 'class' => 'text-bg-secondary'],
                                            'in_progress' => ['label' => __('Sedang dikerjakan'), 'class' => 'text-bg-primary'],
                                            'done' => ['label' => __('Selesai'), 'class' => 'text-bg-success'],
                                            'cancelled' => ['label' => __('Dibatalkan'), 'class' => 'text-bg-danger'],
                                        ];

                                        $taskBadge = $taskBadges[$task->status] ?? [
                                            'label' => ucfirst($task->status),
                                            'class' => 'text-bg-light border',
                                        ];
                                    @endphp

                                    <div class="list-group-item px-0 py-3">
                                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                                            <div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <h3 class="h6 mb-0">{{ $task->title }}</h3>
                                                    <span class="badge {{ $taskBadge['class'] }}">{{ $taskBadge['label'] }}</span>

                                                    @if ($task->isOverdue())
                                                        <span class="badge text-bg-warning">
                                                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                                                            {{ __('Terlambat') }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <p class="small text-secondary mb-1">
                                                    <i class="bi bi-person me-1" aria-hidden="true"></i>
                                                    {{ $task->user?->name ?? __('Pengguna tidak tersedia') }}
                                                </p>

                                                @if ($task->start_date || $task->due_date)
                                                    <p class="small text-secondary mb-1">
                                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>

                                                        @if ($task->start_date)
                                                            {{ __('Mulai :date', ['date' => $task->start_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                                                        @endif

                                                        @if ($task->start_date && $task->due_date)
                                                            <span class="mx-1">·</span>
                                                        @endif

                                                        @if ($task->due_date)
                                                            {{ __('Tenggat :date', ['date' => $task->due_date->locale(app()->getLocale())->translatedFormat('d M Y')]) }}
                                                        @endif
                                                    </p>
                                                @endif

                                                @if ($task->description)
                                                    <p class="small mb-0 text-break">{{ $task->description }}</p>
                                                @endif
                                            </div>

                                            @if ($canManageTasks)
                                                <div class="d-flex flex-wrap gap-2 align-items-start">
                                                    <button
                                                        class="btn btn-sm btn-outline-primary"
                                                        type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#taskEdit{{ $task->id }}"
                                                        aria-expanded="false"
                                                        aria-controls="taskEdit{{ $task->id }}"
                                                    >
                                                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                                        {{ __('Edit') }}
                                                    </button>

                                                    <x-confirm-modal
                                                        id="delete-task-{{ $task->id }}"
                                                        action="{{ route('activities.tasks.destroy', [$activity, $task]) }}"
                                                        method="DELETE"
                                                        title="{{ __('Hapus tugas') }}"
                                                        message="{{ __('Hapus tugas ini? Tindakan ini tidak dapat dibatalkan.') }}"
                                                        confirm-label="{{ __('Hapus') }}"
                                                        confirm-icon="bi-trash"
                                                        trigger-label="{{ __('Hapus') }}"
                                                        trigger-icon="bi-trash"
                                                        trigger-class="btn btn-sm btn-outline-danger"
                                                    />
                                                </div>
                                            @endif
                                        </div>

                                        @if ($canManageTasks)
                                            <div class="collapse mt-3" id="taskEdit{{ $task->id }}">
                                                <div class="border rounded-3 bg-light-subtle p-3">
                                                    <h4 class="h6 mb-3">{{ __('Edit Tugas') }}</h4>

                                                    <form method="POST" action="{{ route('activities.tasks.update', [$activity, $task]) }}">
                                                        @csrf
                                                        @method('PUT')

                                                        @include('activities.partials.task-form', [
                                                            'task' => $task,
                                                            'submitLabel' => __('Simpan Perubahan'),
                                                        ])
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @if ($activity->voting)
                <section class="card dashboard-card">
                    <div class="card-header">
                        <h2 class="h5 mb-1">{{ __('Voting Terkait') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Kegiatan ini terhubung dengan voting organisasi.') }}</p>
                    </div>

                    <div class="card-body">
                        @if (auth()->user()?->hasPermission('voting.view'))
                            <a href="{{ route('voting.show', $activity->voting) }}" class="btn btn-outline-primary">
                                <i class="bi bi-check2-square me-1" aria-hidden="true"></i>
                                {{ __('Lihat Voting: :title', ['title' => $activity->voting->title]) }}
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
                    <h2 class="h5 mb-1">{{ __('Informasi Kegiatan') }}</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">{{ __('Jenis') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->type ?: '—' }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Waktu') }}</dt>
                        <dd class="col-7 text-end fw-semibold">
                            {{ $activity->starts_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Lokasi') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->location ?: '—' }}</dd>

                        @if ($canViewTasks)
                            <dt class="col-5 text-secondary fw-normal">{{ __('Pembagian tugas') }}</dt>
                            <dd class="col-7 text-end fw-semibold">{{ __(':count tugas', ['count' => $activity->tasks_count]) }}</dd>
                        @endif

                        <dt class="col-5 text-secondary fw-normal">{{ __('Pengumuman') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->announcements_count }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Dokumentasi') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $activity->documents_count }}</dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Terkait') }}</h2>
                </div>

                <div class="card-body">
                    <p class="small text-secondary mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        {{ __('Dokumentasi kegiatan akan tersedia melalui modul terkait sesuai hak akses pengguna.') }}
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
