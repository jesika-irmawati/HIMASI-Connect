@extends('layouts.app')

@section('title', __('Edit Pengguna — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">{{ __('Manajemen Pengguna dan Hak Akses') }}</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('admin.users.show', $managedUser) }}">{{ $managedUser->name }}</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Edit') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengguna & Hak Akses') }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Edit Pengguna') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Perbarui profil, peran, dan jabatan :name. Status dan kata sandi tidak diubah melalui formulir ini.', ['name' => $managedUser->name]) }}
                    </p>
                </div>

                <div class="text-lg-end">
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
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Akun') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Kolom bertanda bintang wajib diisi.') }}</p>
                </div>

                <div class="card-body">
                    @include('admin.users.partials.form')
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Ringkasan Akun') }}</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">{{ __('Peran saat ini') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $managedUser->role?->name ?? __('Tanpa Peran') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Jabatan') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $managedUser->position ?: __('Tanpa jabatan') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $managedUser->is_active ? __('Aktif') : __('Nonaktif') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Terakhir masuk') }}</dt>
                        <dd class="col-7 mb-0 text-end">
                            {{ $managedUser->last_login_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('Belum pernah') }}
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Perubahan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Perubahan peran langsung memengaruhi hak akses pengguna pada request berikutnya.') }}</li>
                        <li class="mb-2">{{ __('Peran akun sendiri tidak dapat diubah dari halaman ini untuk mencegah kehilangan akses.') }}</li>
                        <li class="mb-2">{{ __('Status akun diubah melalui halaman detail, bukan melalui formulir ini.') }}</li>
                        <li>{{ __('Gunakan tindakan reset password pada halaman detail bila pengguna lupa kata sandinya.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
