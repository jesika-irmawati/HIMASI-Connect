@extends('layouts.app')

@section('title', __('Edit Peran — HIMASI Connect'))

@section('content')
    @php
        $isSystem = $role->isSystem();
        $isSuperUserRole = $role->name === 'Super User';
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">{{ __('Manajemen Pengguna dan Hak Akses') }}</a>
                </li>
            @endcan

            <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">{{ __('Peran & Hak Akses') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.roles.show', $role) }}">{{ $role->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Edit') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill text-bg-light border">{{ __('Peran & Hak Akses') }}</span>

                        @if ($isSystem)
                            <span class="badge text-bg-info">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Peran Sistem') }}
                            </span>
                        @else
                            <span class="badge text-bg-light border">{{ __('Peran Kustom') }}</span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ __('Edit Peran') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Perbarui nama dan deskripsi :name. Hak akses dikelola melalui halaman terpisah.', ['name' => $role->name]) }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Peran') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Kolom bertanda bintang wajib diisi.') }}</p>
                </div>

                <div class="card-body">
                    @include('admin.roles.partials.form')
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Ringkasan Peran') }}</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-3">
                        <dt class="col-6 text-secondary fw-normal">{{ __('Tipe') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $isSystem ? __('Sistem') : __('Kustom') }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Pengguna') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $role->users_count }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Hak akses') }}</dt>
                        <dd class="col-6 mb-0 text-end">{{ $role->permissions_count }}</dd>
                    </dl>

                    @can('assignPermission', $role)
                        <a href="{{ route('admin.roles.permissions.edit', $role) }}" class="btn btn-outline-primary w-100">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                            {{ __('Atur Hak Akses') }}
                        </a>
                    @endcan

                    @if ($isSuperUserRole)
                        <div class="alert alert-warning mb-0 mt-3" role="note">
                            <div class="small">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Hak akses Super User dikunci agar akses administrasi tidak hilang.') }}
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Perubahan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Nama peran sistem dilindungi dan tidak dapat diubah.') }}</li>
                        <li class="mb-2">{{ __('Perubahan nama peran kustom langsung berlaku pada pengguna yang memakainya.') }}</li>
                        <li class="mb-2">{{ __('Hak akses diubah melalui halaman “Atur Hak Akses”.') }}</li>
                        <li>{{ __('Peran yang masih digunakan pengguna tidak dapat dihapus.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
