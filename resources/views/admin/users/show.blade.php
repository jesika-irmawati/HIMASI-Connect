@extends('layouts.app')

@section('title', $managedUser->name.' — Manajemen Pengguna — HIMASI Connect')

@section('content')
    @php
        $role = $managedUser->role;
        $groupedPermissions = $role?->permissions
            ? $role->permissions->sortBy('label')->groupBy('group_name')
            : collect();
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Manajemen Pengguna dan Hak Akses</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $managedUser->name }}</li>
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
                <div class="d-flex align-items-start gap-3">
                    <span class="avatar-initial avatar-initial-lg" aria-hidden="true">
                        {{ mb_substr($managedUser->name, 0, 1) }}
                    </span>

                    <div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge text-bg-light border">{{ $role?->name ?? 'Tanpa Peran' }}</span>

                            @if ($managedUser->position)
                                <span class="badge text-bg-light border">{{ $managedUser->position }}</span>
                            @endif

                            @if ($managedUser->is_active)
                                <span class="badge text-bg-success">
                                    <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                    Aktif
                                </span>
                            @else
                                <span class="badge text-bg-secondary">
                                    <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                    Nonaktif
                                </span>
                            @endif
                        </div>

                        <h1 class="h2 fw-bold mb-2">{{ $managedUser->name }}</h1>
                        <p class="text-secondary mb-0 text-break">
                            <i class="bi bi-envelope me-1" aria-hidden="true"></i>
                            {{ $managedUser->email }}

                            @if ($managedUser->nim)
                                <span class="mx-1">·</span>
                                <i class="bi bi-person-vcard me-1" aria-hidden="true"></i>
                                NIM {{ $managedUser->nim }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Kembali
                    </a>

                    @can('update', $managedUser)
                        <a href="{{ route('admin.users.edit', $managedUser) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            Edit
                        </a>
                    @endcan

                    @can('toggleActive', $managedUser)
                        <form
                            method="POST"
                            action="{{ route('admin.users.toggle-active', $managedUser) }}"
                            onsubmit="return confirm('{{ $managedUser->is_active ? 'Nonaktifkan akun ini? Pengguna tidak akan dapat masuk sampai akun diaktifkan kembali.' : 'Aktifkan akun ini kembali?' }}')"
                        >
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="btn {{ $managedUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            >
                                <i class="bi {{ $managedUser->is_active ? 'bi-person-dash' : 'bi-person-check' }} me-1" aria-hidden="true"></i>
                                {{ $managedUser->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                            </button>
                        </form>
                    @endcan

                    @can('resetPassword', $managedUser)
                        <form
                            method="POST"
                            action="{{ route('admin.users.reset-password', $managedUser) }}"
                            onsubmit="return confirm('Kirim tautan reset password ke {{ $managedUser->email }}?')"
                        >
                            @csrf

                            <button type="submit" class="btn btn-outline-secondary">
                                <i class="bi bi-key me-1" aria-hidden="true"></i>
                                Kirim Reset Password
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Akun</h2>
                    <p class="small text-secondary mb-0">Data profil dan identitas pengguna.</p>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Nama Lengkap</div>
                            <div class="fw-semibold text-break">{{ $managedUser->name }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Email</div>
                            <div class="fw-semibold text-break">{{ $managedUser->email }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">NIM</div>
                            <div class="fw-semibold">{{ $managedUser->nim ?: 'Belum diisi' }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Nomor HP</div>
                            <div class="fw-semibold">{{ $managedUser->no_hp ?: 'Belum diisi' }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Program Studi</div>
                            <div class="fw-semibold">{{ $managedUser->prodi ?: 'Belum diisi' }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Jabatan</div>
                            <div class="fw-semibold">{{ $managedUser->position ?: 'Tanpa jabatan' }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Terakhir Masuk</div>
                            <div class="fw-semibold">
                                {{ $managedUser->last_login_at?->locale('id')->translatedFormat('l, d F Y, H:i') ?? 'Belum pernah masuk' }}
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Akun Dibuat</div>
                            <div class="fw-semibold">
                                {{ $managedUser->created_at?->locale('id')->translatedFormat('l, d F Y, H:i') ?? 'Tidak diketahui' }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">Hak Akses Peran</h2>
                        <p class="small text-secondary mb-0">
                            Hak akses mengikuti peran dan dikelola melalui menu peran pada task terpisah.
                        </p>
                    </div>

                    @if ($role)
                        <span class="badge rounded-pill text-bg-light border">
                            {{ $role->permissions->count() }} izin
                        </span>
                    @endif
                </div>

                <div class="card-body">
                    @if (! $role)
                        <div class="text-center py-4">
                            <i class="bi bi-shield-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                Pengguna ini belum memiliki peran, sehingga belum memiliki hak akses fitur.
                            </p>
                        </div>
                    @elseif ($groupedPermissions->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-shield display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                Peran {{ $role->name }} belum memiliki izin akses.
                            </p>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($groupedPermissions as $groupName => $permissions)
                                <div class="col-md-6">
                                    <div class="small fw-semibold text-secondary text-uppercase mb-2">
                                        {{ $groupName ?: 'Umum' }}
                                    </div>

                                    <ul class="list-unstyled small mb-0">
                                        @foreach ($permissions as $permission)
                                            <li class="d-flex gap-2 mb-2">
                                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                                <span>
                                                    <span class="fw-semibold">{{ $permission->label ?: $permission->name }}</span>
                                                    <span class="text-secondary d-block">{{ $permission->name }}</span>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Status Akun</h2>
                </div>

                <div class="card-body">
                    @if ($managedUser->is_active)
                        <div class="alert alert-success mb-3" role="status">
                            <div class="fw-semibold">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                Akun aktif
                            </div>
                            <div class="small mt-1">Pengguna dapat masuk dan mengakses fitur sesuai perannya.</div>
                        </div>
                    @else
                        <div class="alert alert-secondary mb-3" role="status">
                            <div class="fw-semibold">
                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                Akun nonaktif
                            </div>
                            <div class="small mt-1">
                                Pengguna tidak dapat masuk. Sesi yang sedang berjalan akan diakhiri pada request berikutnya.
                            </div>
                        </div>
                    @endif

                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-normal">Peran</dt>
                        <dd class="col-6 mb-2 text-end">{{ $role?->name ?? 'Tanpa Peran' }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Jabatan</dt>
                        <dd class="col-6 mb-2 text-end">{{ $managedUser->position ?: 'Tanpa jabatan' }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Status</dt>
                        <dd class="col-6 mb-0 text-end">{{ $managedUser->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Tindakan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Nonaktifkan akun yang tidak lagi digunakan tanpa menghapus data historisnya.</li>
                        <li class="mb-2">Akun sendiri tidak dapat dinonaktifkan agar akses Super User tetap tersedia.</li>
                        <li class="mb-2">Reset password mengirim tautan ke email pengguna, bukan menetapkan password baru.</li>
                        <li>Hubungi pengguna setelah mengirim tautan agar segera mengganti kata sandinya.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
