@extends('layouts.app')

@section('title', __('Edit Kegiatan — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">{{ __('Manajemen Kegiatan') }}</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('activities.show', $activity) }}">{{ \Illuminate\Support\Str::limit($activity->title, 40) }}</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Edit') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Kegiatan') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Edit Kegiatan') }}</h1>
            <p class="text-secondary mb-0">{{ $activity->title }}</p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Kegiatan') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Perbarui data kegiatan, gambar, atau keterkaitan voting.') }}
                    </p>
                </div>

                <div class="card-body">
                    @include('activities.partials.form')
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
                        <li class="mb-2">{{ __('Perubahan langsung terlihat pada daftar kegiatan.') }}</li>
                        <li class="mb-2">{{ __('Gambar baru akan menggantikan gambar lama secara aman.') }}</li>
                        <li class="mb-2">{{ __('Centang “Hapus gambar” untuk menghapus gambar tanpa mengunggah pengganti.') }}</li>
                        <li>{{ __('Pastikan status kegiatan sesuai kondisi terbaru.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
