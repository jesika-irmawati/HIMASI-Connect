@extends('layouts.app')

@section('title', 'Edit Peran — HIMASI Connect')

@section('content')
    @php
        $isSystem = $role->isSystem();
        $isSuperUserRole = $role->name === 'Super User';
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">Manajemen Pengguna dan Hak Akses</a>
                </li>
            @endcan

            <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Peran &amp; Hak Akses</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.roles.show', $role) }}">{{ $role->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill text-bg-light border">Peran &amp; Hak Akses</span>

                        @if ($isSystem)
                            <span class="badge text-bg-info">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Peran Sistem
                            </span>
                        @else
                            <span class="badge text-bg-light border">Peran Kustom</span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">Edit Peran</h1>
                    <p class="text-secondary mb-0">
                        Perbarui nama dan deskripsi {{ $role->name }}. Hak akses dikelola melalui halaman terpisah.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Peran</h2>
                    <p class="small text-secondary mb-0">Kolom bertanda bintang wajib diisi.</p>
                </div>

                <div class="card-body">
                    @include('admin.roles.partials.form')
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Ringkasan Peran</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-3">
                        <dt class="col-6 text-secondary fw-normal">Tipe</dt>
                        <dd class="col-6 mb-2 text-end">{{ $isSystem ? 'Sistem' : 'Kustom' }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Pengguna</dt>
                        <dd class="col-6 mb-2 text-end">{{ $role->users_count }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Hak akses</dt>
                        <dd class="col-6 mb-0 text-end">{{ $role->permissions_count }}</dd>
                    </dl>

                    @can('assignPermission', $role)
                        <a href="{{ route('admin.roles.permissions.edit', $role) }}" class="btn btn-outline-primary w-100">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                            Atur Hak Akses
                        </a>
                    @endcan

                    @if ($isSuperUserRole)
                        <div class="alert alert-warning mb-0 mt-3" role="note">
                            <div class="small">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Hak akses Super User dikunci agar akses administrasi tidak hilang.
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Perubahan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Nama peran sistem dilindungi dan tidak dapat diubah.</li>
                        <li class="mb-2">Perubahan nama peran kustom langsung berlaku pada pengguna yang memakainya.</li>
                        <li class="mb-2">Hak akses diubah melalui halaman “Atur Hak Akses”.</li>
                        <li>Peran yang masih digunakan pengguna tidak dapat dihapus.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
