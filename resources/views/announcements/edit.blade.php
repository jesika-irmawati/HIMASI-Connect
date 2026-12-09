@extends('layouts.app')

@section('title', __('Edit Pengumuman — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('announcements.index') }}">{{ __('Pengumuman Kegiatan') }}</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('announcements.show', $announcement) }}">
                    {{ \Illuminate\Support\Str::limit($announcement->title, 40) }}
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Edit') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Pengumuman') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Edit Pengumuman') }}</h1>
            <p class="text-secondary mb-0">{{ $announcement->title }}</p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Pengumuman') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Perubahan akan langsung tersimpan setelah formulir dikirim.') }}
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
                    <h2 class="h5 mb-1">{{ __('Panduan Perubahan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Periksa kembali judul, kategori, dan isi sebelum menyimpan.') }}</li>
                        <li class="mb-2">{{ __('Gambar lama tetap dipertahankan jika tidak diganti atau dihapus.') }}</li>
                        <li class="mb-2">{{ __('Status publikasi tidak berubah melalui formulir ini.') }}</li>
                        <li>{{ __('Gunakan tombol terbitkan atau arsipkan pada halaman detail untuk mengubah status.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
