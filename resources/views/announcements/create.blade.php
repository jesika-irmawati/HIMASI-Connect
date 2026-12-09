@extends('layouts.app')

@section('title', __('Buat Pengumuman — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('announcements.index') }}">{{ __('Pengumuman Kegiatan') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Buat Pengumuman') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengumuman') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Buat Pengumuman Baru') }}</h1>
            <p class="text-secondary mb-0">
                {{ __('Susun informasi resmi organisasi. Pengumuman akan tersimpan sebagai draf dan dapat diterbitkan setelah ditinjau.') }}
            </p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Pengumuman') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Kolom bertanda bintang wajib diisi.') }}
                    </p>
                </div>

                <div class="card-body">
                    @include('announcements.partials.form')
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Pengisian') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan judul yang jelas dan menggambarkan isi pengumuman.') }}</li>
                        <li class="mb-2">{{ __('Pilih kategori agar pengumuman mudah ditemukan melalui filter.') }}</li>
                        <li class="mb-2">{{ __('Kaitkan dengan kegiatan bila informasi tersebut berkaitan dengan kegiatan tertentu.') }}</li>
                        <li class="mb-2">{{ __('Tandai sebagai penting hanya untuk informasi yang memerlukan perhatian khusus.') }}</li>
                        <li>{{ __('Gambar akan disimpan dengan nama aman dan dapat diganti kapan saja.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
