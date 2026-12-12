@extends('layouts.app')

@section('title', __(':name — Manajemen Pengguna — HIMASI Connect', ['name' => $managedUser->name]))

@section('content')
    @php
        $role = $managedUser->role;
        $groupedPermissions = $role?->permissions
            ? $role->permissions->sortBy('label')->groupBy('group_name')
            : collect();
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
                <div class="d-flex align-items-start gap-3">
                    <span class="avatar-initial avatar-initial-lg" aria-hidden="true">
                        {{ mb_substr($managedUser->name, 0, 1) }}
                    </span>

                    <div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge text-bg-light border">{{ $role?->name ?? __('Tanpa Peran') }}</span>

                            @if ($managedUser->position)
                                <span class="badge text-bg-light border">{{ $managedUser->position }}</span>
                            @endif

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

                        <h1 class="h2 fw-bold mb-2">{{ $managedUser->name }}</h1>
                        <p class="text-secondary mb-0 text-break">
                            <i class="bi bi-envelope me-1" aria-hidden="true"></i>
                            {{ $managedUser->email }}

                            @if ($managedUser->{'nim/nip'})
                            <span class="mx-1">·</span>
                            <i class="bi bi-person-vcard me-1" aria-hidden="true"></i>
                             NIM / NIP {{ $managedUser->{'nim/nip'} }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-himasi-pink">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        {{ __('Kembali') }}
                    </a>

                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Akun') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Data profil dan identitas pengguna.') }}</p>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Nama Lengkap') }}</div>
                            <div class="fw-semibold text-break">{{ $managedUser->name }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Email') }}</div>
                            <div class="fw-semibold text-break">{{ $managedUser->email }}</div>
                        </div>

                        <div class="col-sm-6">
                        <div class="small text-secondary mb-1">{{ __('NIM / NIP') }}</div>
                         <div class="fw-semibold">{{ $managedUser->{'nim/nip'} ?: __('Belum diisi') }}</div>

                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Nomor HP') }}</div>
                            <div class="fw-semibold">{{ $managedUser->no_hp ?: __('Belum diisi') }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Program Studi') }}</div>
                            <div class="fw-semibold">{{ $managedUser->prodi ?: __('Belum diisi') }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Jabatan') }}</div>
                            <div class="fw-semibold">
    {{ $role?->name === 'Pembina' ? 'Pembina Organisasi Mahasiswa' : ($managedUser->position ?: __('Tanpa jabatan')) }}
</div>
</div>
                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Terakhir Masuk') }}</div>
                            <div class="fw-semibold">
                                {{ $managedUser->last_login_at?->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') ?? __('Belum pernah masuk') }}
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Akun Dibuat') }}</div>
                            <div class="fw-semibold">
                                {{ $managedUser->created_at?->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') ?? __('Tidak diketahui') }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Hak Akses Peran') }}</h2>
                        <p class="small text-secondary mb-0">
                            {{ __('Hak akses mengikuti peran dan dikelola melalui menu peran pada task terpisah.') }}
                        </p>
                    </div>

                    @if ($role)
                        <span class="badge rounded-pill text-bg-light border">
                            {{ __(':count izin', ['count' => $role->permissions->count()]) }}
                        </span>
                    @endif
                </div>

                <div class="card-body">
                    @if (! $role)
                        <div class="text-center py-4">
                            <i class="bi bi-shield-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                {{ __('Pengguna ini belum memiliki peran, sehingga belum memiliki hak akses fitur.') }}
                            </p>
                        </div>
                    @elseif ($groupedPermissions->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-shield display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                {{ __('Peran :role belum memiliki izin akses.', ['role' => $role->name]) }}
                            </p>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($groupedPermissions as $groupName => $permissions)
                                <div class="col-md-6">
                                    <div class="small fw-semibold text-secondary text-uppercase mb-2">
                                        {{ $groupName ?: __('Umum') }}
                                    </div>

                                    <ul class="list-unstyled small mb-0">
                                        @foreach ($permissions as $permission)
                                            <li class="d-flex gap-2 mb-2">
                                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                                <span>
                                                    <span class="fw-semibold">{{ $permission->displayLabel() }}</span>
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
                    <h2 class="h5 mb-1">{{ __('Status Akun') }}</h2>
                </div>

                <div class="card-body">
                    @if ($managedUser->is_active)
                        <div class="alert alert-success mb-3" role="status">
                            <div class="fw-semibold">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                {{ __('Akun aktif') }}
                            </div>
                            <div class="small mt-1">{{ __('Pengguna dapat masuk dan mengakses fitur sesuai perannya.') }}</div>
                        </div>
                    @else
                        <div class="alert alert-secondary mb-3" role="status">
                            <div class="fw-semibold">
                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                {{ __('Akun nonaktif') }}
                            </div>
                            <div class="small mt-1">
                                {{ __('Pengguna tidak dapat masuk. Sesi yang sedang berjalan akan diakhiri pada request berikutnya.') }}
                            </div>
                        </div>
                    @endif

                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-normal">{{ __('Peran') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $role?->name ?? __('Tanpa Peran') }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Jabatan') }}</dt>
                        <dd class="col-6 mb-2 text-end">
    {{ $role?->name === 'Pembina' ? 'Pembina Organisasi Mahasiswa' : ($managedUser->position ?: __('Tanpa jabatan')) }}
</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-6 mb-0 text-end">{{ $managedUser->is_active ? __('Aktif') : __('Nonaktif') }}</dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Tindakan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Nonaktifkan akun yang tidak lagi digunakan tanpa menghapus data historisnya.') }}</li>
                        <li class="mb-2">{{ __('Akun sendiri tidak dapat dinonaktifkan agar akses Super User tetap tersedia.') }}</li>
                        <li class="mb-2">{{ __('Reset password mengirim tautan ke email pengguna, bukan menetapkan password baru.') }}</li>
                        <li>{{ __('Hubungi pengguna setelah mengirim tautan agar segera mengganti kata sandinya.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
