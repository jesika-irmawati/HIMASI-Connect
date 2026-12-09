@extends('layouts.app')

@section('title', __('Tambah Pengguna — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">{{ __('Manajemen Pengguna dan Hak Akses') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Tambah Pengguna') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengguna & Hak Akses') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Tambah Pengguna Baru') }}</h1>
            <p class="text-secondary mb-0">
                {{ __('Buat akun baru dan tentukan peran serta jabatannya. Akun baru langsung aktif dan dapat digunakan untuk masuk.') }}
            </p>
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
                    <h2 class="h5 mb-1">{{ __('Panduan Pengisian') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan nama lengkap agar akun mudah dikenali pada daftar pengguna.') }}</li>
                        <li class="mb-2">{{ __('Email harus unik dan akan digunakan sebagai salah satu identitas masuk.') }}</li>
                        <li class="mb-2">{{ __('NIM dan nomor HP bersifat opsional, tetapi harus unik bila diisi.') }}</li>
                        <li class="mb-2">{{ __('Peran menentukan hak akses pengguna di seluruh fitur HIMASI Connect.') }}</li>
                        <li class="mb-2">{{ __('Jabatan umumnya diisi untuk Pengurus, misalnya Ketua, Wakil Ketua, atau Sekretaris.') }}</li>
                        <li>{{ __('Bagikan kata sandi awal kepada pengguna melalui saluran yang aman.') }}</li>
                    </ul>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Catatan Keamanan') }}</h2>
                </div>

                <div class="card-body">
                    <div class="d-flex gap-3">
                        <i class="bi bi-shield-lock text-primary fs-4" aria-hidden="true"></i>
                        <p class="small text-secondary mb-0">
                            {{ __('Hanya Super User yang dapat menambah, mengubah, dan menonaktifkan akun. Pengguna tidak dapat mendaftar sendiri melalui halaman publik.') }}
                        </p>
                    </div>
                </div>
            </section>
        </aside>
    </div>
@endsection
