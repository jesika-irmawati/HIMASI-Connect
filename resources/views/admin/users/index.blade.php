@extends('layouts.app')

@section('title', __('Manajemen Pengguna dan Hak Akses — HIMASI Connect'))

@section('content')
    @php
        $hasFilter = $search !== ''
            || $roleId !== null
            || $position !== null
            || $status !== null;
    @endphp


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
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengguna & Hak Akses') }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Manajemen Pengguna dan Hak Akses') }}</h1>
                    <p class="mb-0" style="color: #163A8A;">
                        {{ __('Kelola akun, peran, jabatan, dan status akses pengguna HIMASI Connect.') }}
                    </p>
                </div>

                <div class="text-lg-end">
    @if (request('from') === 'roles')
        <a href="{{ route('admin.roles.index') }}"
           class="btn fw-bold text-white mt-3"
           style="background-color: #163A8A; border-color: #163A8A;">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
            {{ __('Kembali') }}
        </a>
    @else
        @can('create', App\Models\User::class)
            <a href="{{ route('admin.users.create') }}" class="btn btn-himasi-pink text-white fw-bold mt-3">
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                {{ __('Tambah Pengguna') }}
            </a>
        @endcan
    @endif
</div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="{{ __('Statistik pengguna') }}">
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

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">{{ __('Cari pengguna') }}</label>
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
                            placeholder="{{ __('Cari nama, email, atau NIM/NIP...') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="role" class="form-label small fw-semibold">{{ __('Peran') }}</label>
                    <select class="form-select" id="role" name="role">
                        <option value="">{{ __('Semua peran') }}</option>
                        @foreach ($roles as $roleOption)
                            <option
                                value="{{ $roleOption->id }}"
                                @if ((string) $roleId === (string) $roleOption->id) selected @endif
                            >
                                {{ $roleOption->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="position" class="form-label small fw-semibold">{{ __('Jabatan') }}</label>
                    <select class="form-select" id="position" name="position">
                        <option value="">{{ __('Semua jabatan') }}</option>
                        @foreach ($positions as $positionOption)
                            <option value="{{ $positionOption }}" @if ($position === $positionOption) selected @endif>
                                {{ $positionOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">{{ __('Status') }}</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach ($statuses as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @if ($status === $statusValue) selected @endif>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2 d-flex flex-column gap-2">
    @if ($hasFilter)
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary w-100">
            {{ __('Reset') }}
        </a>
    @endif

    <button type="submit" class="btn btn-primary activities-apply-button w-100">
        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
        {{ __('Terapkan') }}
    </button>
</div>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Daftar Pengguna') }}</h2>
                        <p class="small text-secondary mb-0">
                            @if ($hasFilter)
                                {{ __('Menampilkan hasil pencarian dan filter yang dipilih.') }}
                            @else
                                {{ __('Seluruh akun yang terdaftar di HIMASI Connect.') }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="p-3">
    @forelse ($users as $managedUser)
        <article class="border rounded-3 p-3 p-md-4 mb-3">
            <div class="d-flex flex-column gap-3">

                {{-- Pengguna --}}
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Pengguna') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar-initial flex-shrink-0" aria-hidden="true">
                                {{ mb_substr($managedUser->name, 0, 1) }}
                            </span>
                            <div class="min-w-0">
                                <div class="fw-semibold">{{ $managedUser->name }}</div>
                                <div class="small text-secondary text-break">{{ $managedUser->email }}</div>
                                @if ($managedUser->{'nim/nip'})
                                 <div class="small text-secondary"> NIM / NIP {{ $managedUser->{'nim/nip'} }} </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Peran --}}
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Peran') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        <span class="badge text-bg-light border">
                            {{ $managedUser->role?->name ?? __('Tanpa Peran') }}
                        </span>
                    </div>
                </div>

                {{-- Jabatan --}}
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Jabatan') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        <span class="small">
                            {{ $managedUser->position ?: __('Tanpa jabatan') }}
                        </span>
                    </div>
                </div>

                {{-- Status --}}
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Status') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        @if ($managedUser->is_active)
                            <span class="badge text-bg-success">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                {{ __('Aktif') }}
                            </span>
                        @else
                            <span class="badge text-bg-secondary">
                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                {{ __('Nonaktif') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Terakhir Masuk --}}
                <div class="row g-2 align-items-center">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Terakhir Masuk') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        <span class="small text-secondary">
                            {{ $managedUser->last_login_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('Belum pernah') }}
                        </span>
                    </div>
                </div>

                {{-- Aksi --}}
                <div class="row g-2 align-items-start">
                    <div class="col-4 col-md-3">
                        <span class="small fw-semibold text-secondary">{{ __('Aksi') }}</span>
                    </div>
                    <div class="col-8 col-md-9">
                        <div class="d-flex flex-wrap gap-2">
                            <a
                                href="{{ route('admin.users.show', $managedUser) }}"
                                class="btn btn-sm activities-detail-button"
                                
                            >
                                <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                {{ __('Detail') }}
                            </a>

                            @can('update', $managedUser)
                                <a
                                    href="{{ route('admin.users.edit', $managedUser) }}"
                                    class="btn btn-sm announcements-archive-button"
                                >
                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                    {{ __('Edit') }}
                                </a>
                            @endcan

                            @can('toggleActive', $managedUser)
                                <x-confirm-modal
                                    id="toggle-user-{{ $managedUser->id }}"
                                    action="{{ route('admin.users.toggle-active', $managedUser) }}"
                                    method="PATCH"
                                    title="{{ __('Ubah status akun') }}"
                                    message="{{ $managedUser->is_active ? __('Nonaktifkan akun ini? Pengguna tidak akan dapat masuk sampai akun diaktifkan kembali.') : __('Aktifkan akun ini kembali?') }}"
                                    confirm-label="{{ $managedUser->is_active ? __('Nonaktifkan') : __('Aktifkan') }}"
                                    confirm-icon="{{ $managedUser->is_active ? 'bi-person-dash' : 'bi-person-check' }}"
                                    confirm-variant="{{ $managedUser->is_active ? 'danger' : 'success' }}"
                                    trigger-label="{{ $managedUser->is_active ? __('Nonaktifkan') : __('Aktifkan') }}"
                                    trigger-icon="{{ $managedUser->is_active ? 'bi-person-dash' : 'bi-person-check' }}"
                                    trigger-class="btn btn-sm {{ $managedUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                />
                            @endcan

                            @can('resetPassword', $managedUser)
                                <x-confirm-modal
                                    id="reset-password-user-{{ $managedUser->id }}"
                                    action="{{ route('admin.users.reset-password', $managedUser) }}"
                                    title="{{ __('Kirim tautan reset password') }}"
                                    message="{{ __('Kirim tautan reset password ke :email?', ['email' => $managedUser->email]) }}"
                                    confirm-label="{{ __('Kirim') }}"
                                    confirm-icon="bi-key"
                                    confirm-variant="secondary"
                                    trigger-label="{{ __('Buat Sandi') }}"
                                    trigger-icon="bi-key"
                                    trigger-class="btn btn-sm btn-outline-success"
                                />
                            @endcan
                        </div>
                    </div>
                </div>

            </div>
        </article>
    @empty
        <div class="text-center py-5">
            <i class="bi bi-people display-5 text-secondary" aria-hidden="true"></i>
            <h2 class="h5 mt-3">{{ __('Belum ada pengguna') }}</h2>
            <p class="text-secondary mb-3">
                {{ $hasFilter ? __('Tidak ada pengguna yang cocok dengan pencarian atau filter.') : __('Belum ada akun pengguna yang tersimpan.') }}
            </p>

            @if ($hasFilter)
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    {{ __('Tampilkan semua pengguna') }}
                </a>
            @else
                @can('create', App\Models\User::class)
                    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                        {{ __('Tambah Pengguna') }}
                    </a>
                @endcan
            @endif
        </div>
    @endforelse
</div>
                @if ($users->hasPages())
                    <div class="card-body border-top">
                        {{ $users->links() }}
                    </div>
                @endif
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Ringkasan Peran') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Jumlah pengguna dan izin per peran.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $roleSummary->count() }}</span>
                </div>

                <div class="card-body">
                    @forelse ($roleSummary as $role)
                        <a
                            href="{{ route('admin.users.index', ['role' => $role->id]) }}"
                            class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                        >
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-semibold">
                                    <i class="bi bi-shield-check me-1 text-secondary" aria-hidden="true"></i>
                                    {{ $role->name }}
                                </span>
                                <span class="badge text-bg-light border">{{ __(':count pengguna', ['count' => $role->users_count]) }}</span>
                            </div>
                            <div class="small text-secondary mt-1">
                                {{ __(':count izin akses', ['count' => $role->permissions_count]) }}
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-shield-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">{{ __('Belum ada peran.') }}</p>
                        </div>
                    @endforelse

                    @if ($usersWithoutRole > 0)
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center gap-2 small">
                                <span class="text-secondary">{{ __('Tanpa peran') }}</span>
                                <span class="badge text-bg-light border">{{ __(':count pengguna', ['count' => $usersWithoutRole]) }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Pengelolaan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan pencarian dan filter untuk menemukan akun tertentu.') }}</li>
                        <li class="mb-2">{{ __('Peran menentukan hak akses pengguna di seluruh fitur.') }}</li>
                        <li class="mb-2">{{ __('Jabatan diisi untuk pengguna yang memiliki posisi organisasi, terutama Pengurus.') }}</li>
                        <li class="mb-2">{{ __('Akun nonaktif tidak dapat masuk sampai diaktifkan kembali.') }}</li>
                        <li>{{ __('Reset password mengirim tautan ke email pengguna, bukan menetapkan password baru secara langsung.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
