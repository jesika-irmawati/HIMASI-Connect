@extends('layouts.app')

@section('title', __('Peran & Hak Akses — HIMASI Connect'))

@section('content')
    @php
        $hasFilter = $search !== '' || $type !== null;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">{{ __('Manajemen Pengguna dan Hak Akses') }}</a>
                </li>
            @endcan

            <li class="breadcrumb-item active" aria-current="page">{{ __('Peran & Hak Akses') }}</li>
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
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengguna & Hak Akses') }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Peran & Hak Akses') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Kelola peran, deskripsi, dan pemetaan hak akses yang digunakan pengguna HIMASI Connect.') }}
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                        {{ __(':count peran', ['count' => $roles->total()]) }}
                    </span>

                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end mt-3">
                        @can('viewAny', App\Models\User::class)
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>
                                {{ __('Kelola Pengguna') }}
                            </a>
                        @endcan

                        @can('create', App\Models\Role::class)
                            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
                                {{ __('Tambah Peran') }}
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="{{ __('Statistik peran') }}">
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
            <form method="GET" action="{{ route('admin.roles.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-7">
                    <label for="search" class="form-label small fw-semibold">{{ __('Cari peran') }}</label>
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
                            placeholder="{{ __('Cari nama atau deskripsi peran...') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label for="type" class="form-label small fw-semibold">{{ __('Tipe peran') }}</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">{{ __('Semua tipe') }}</option>
                        @foreach ($types as $typeValue => $typeLabel)
                            <option value="{{ $typeValue }}" @if ($type === $typeValue) selected @endif>
                                {{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        {{ __('Terapkan') }}
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Daftar Peran') }}</h2>
                        <p class="small text-secondary mb-0">
                            @if ($hasFilter)
                                {{ __('Menampilkan hasil pencarian dan filter yang dipilih.') }}
                            @else
                                {{ __('Seluruh peran yang terdaftar di HIMASI Connect.') }}
                            @endif
                        </p>
                    </div>

                    @if ($roles->count() > 0)
                        <span class="badge rounded-pill text-bg-light border">
                            {{ __(':from–:to dari :total', ['from' => $roles->firstItem(), 'to' => $roles->lastItem(), 'total' => $roles->total()]) }}
                        </span>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">{{ __('Peran') }}</th>
                                <th scope="col">{{ __('Tipe') }}</th>
                                <th scope="col">{{ __('Pengguna') }}</th>
                                <th scope="col">{{ __('Hak Akses') }}</th>
                                <th scope="col" class="text-end">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($roles as $role)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-start gap-3">
                                            <span class="avatar-initial" aria-hidden="true">
                                                <i class="bi {{ $role->isSystem() ? 'bi-lock' : 'bi-shield' }}"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold">{{ $role->name }}</div>
                                                <div class="small text-secondary text-break">
                                                    {{ $role->description ?: __('Tanpa deskripsi') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        @if ($role->isSystem())
                                            <span class="badge text-bg-info">
                                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                                {{ __('Sistem') }}
                                            </span>
                                        @else
                                            <span class="badge text-bg-light border">{{ __('Kustom') }}</span>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="badge text-bg-light border">
                                            <i class="bi bi-people me-1" aria-hidden="true"></i>
                                            {{ $role->users_count }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-light border">
                                            <i class="bi bi-key me-1" aria-hidden="true"></i>
                                            {{ $role->permissions_count }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-flex flex-wrap justify-content-end gap-2">
                                            <a
                                                href="{{ route('admin.roles.show', $role) }}"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                                {{ __('Detail') }}
                                            </a>

                                            @can('update', $role)
                                                <a
                                                    href="{{ route('admin.roles.edit', $role) }}"
                                                    class="btn btn-sm btn-outline-secondary"
                                                >
                                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                                    {{ __('Edit') }}
                                                </a>
                                            @endcan

                                            @can('assignPermission', $role)
                                                <a
                                                    href="{{ route('admin.roles.permissions.edit', $role) }}"
                                                    class="btn btn-sm btn-outline-primary"
                                                >
                                                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                                                    {{ __('Hak Akses') }}
                                                </a>
                                            @endcan

                                            @can('delete', $role)
                                                <x-confirm-modal
                                                    id="delete-role-{{ $role->id }}"
                                                    action="{{ route('admin.roles.destroy', $role) }}"
                                                    method="DELETE"
                                                    title="{{ __('Hapus peran') }}"
                                                    message="{{ __('Hapus peran :name? Tindakan ini tidak dapat dibatalkan.', ['name' => $role->name]) }}"
                                                    confirm-label="{{ __('Hapus') }}"
                                                    confirm-icon="bi-trash"
                                                    trigger-label="{{ __('Hapus') }}"
                                                    trigger-icon="bi-trash"
                                                    trigger-class="btn btn-sm btn-outline-danger"
                                                />
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="text-center py-5">
                                            <i class="bi bi-shield-x display-5 text-secondary" aria-hidden="true"></i>
                                            <h2 class="h5 mt-3">{{ __('Belum ada peran') }}</h2>
                                            <p class="text-secondary mb-3">
                                                {{ $hasFilter ? __('Tidak ada peran yang cocok dengan pencarian atau filter.') : __('Belum ada peran yang tersimpan.') }}
                                            </p>

                                            @if ($hasFilter)
                                                <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                                                    {{ __('Tampilkan semua peran') }}
                                                </a>
                                            @else
                                                @can('create', App\Models\Role::class)
                                                    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                                                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
                                                        {{ __('Tambah Peran') }}
                                                    </a>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($roles->hasPages())
                    <div class="card-body border-top">
                        {{ $roles->links() }}
                    </div>
                @endif
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Ringkasan Hak Akses') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Izin akses yang tersedia per kelompok.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $totalPermissions }}</span>
                </div>

                <div class="card-body">
                    @forelse ($permissionGroups as $groupName => $permissions)
                        <div class="d-flex justify-content-between align-items-center gap-2 {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}">
                            <span class="small fw-semibold">{{ $groupName ?: __('Umum') }}</span>
                            <span class="badge text-bg-light border">{{ $permissions->count() }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-key display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">{{ __('Belum ada hak akses.') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Pengelolaan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Peran sistem tidak dapat dihapus dan namanya tidak dapat diubah.') }}</li>
                        <li class="mb-2">{{ __('Hak akses peran Super User dikunci agar akses administrasi tetap tersedia.') }}</li>
                        <li class="mb-2">{{ __('Peran yang masih digunakan pengguna tidak dapat dihapus.') }}</li>
                        <li class="mb-2">{{ __('Hak akses menentukan menu dan tindakan yang dapat dilakukan pengguna.') }}</li>
                        <li>{{ __('Perubahan hak akses berlaku pada request berikutnya.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
