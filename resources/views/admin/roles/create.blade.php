@extends('layouts.app')

@section('title', 'Tambah Peran — HIMASI Connect')

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">Manajemen Pengguna dan Hak Akses</a>
                </li>
            @endcan

            <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Peran &amp; Hak Akses</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tambah Peran</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">Peran &amp; Hak Akses</span>
            <h1 class="h2 fw-bold mb-2">Tambah Peran Baru</h1>
            <p class="text-secondary mb-0">
                Buat peran kustom untuk mengelompokkan pengguna dengan kebutuhan akses yang sama. Hak akses dapat
                dipetakan setelah peran disimpan.
            </p>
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
                <div class="card-header d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">Ringkasan Hak Akses</h2>
                        <p class="small text-secondary mb-0">Daftar izin yang dapat dipetakan.</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $totalPermissions }}</span>
                </div>

                <div class="card-body">
                    @forelse ($permissionGroups as $groupName => $permissions)
                        <div class="{{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-semibold small">{{ $groupName ?: 'Umum' }}</span>
                                <span class="badge text-bg-light border">{{ $permissions->count() }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="small text-secondary mb-0">Belum ada hak akses yang tersedia.</p>
                    @endforelse
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Pembuatan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Gunakan nama peran yang jelas dan tidak duplikat.</li>
                        <li class="mb-2">Peran baru selalu dibuat sebagai peran kustom, bukan peran sistem.</li>
                        <li class="mb-2">Setelah peran disimpan, atur hak akses melalui tombol “Atur Hak Akses”.</li>
                        <li class="mb-2">Peran yang masih digunakan pengguna tidak dapat dihapus.</li>
                        <li>Hanya Super User aktif dengan permission terkait yang dapat mengelola peran.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
