@extends('layouts.app')

@section('title', __('Unggah Dokumentasi — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('documents.index') }}">{{ __('Manajemen Dokumentasi') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Unggah Dokumentasi') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Dokumentasi') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Unggah Dokumentasi Baru') }}</h1>
            <p class="text-secondary mb-0">
                {{ __('Simpan dokumentasi hasil pembahasan, keputusan, dan kegiatan organisasi dalam satu tempat yang aman.') }}
            </p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Dokumentasi') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Kolom bertanda bintang wajib diisi.') }}
                    </p>
                </div>

                <div class="card-body">
                    @include('documents.partials.form')
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Unggah') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan judul yang jelas dan menggambarkan isi dokumentasi.') }}</li>
                        <li class="mb-2">{{ __('Pilih jenis dokumentasi agar mudah ditemukan melalui filter.') }}</li>
                        <li class="mb-2">{{ __('Kaitkan dokumentasi dengan kegiatan bila berkaitan dengan kegiatan tertentu.') }}</li>
                        <li class="mb-2">{{ __('File disimpan secara privat dan hanya dapat diunduh melalui sistem.') }}</li>
                        <li>{{ __('Pastikan file yang diunggah adalah versi final yang benar.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
