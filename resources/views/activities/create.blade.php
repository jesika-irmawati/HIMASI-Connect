@extends('layouts.app')

@section('title', __('Buat Kegiatan — HIMASI Connect'))

@section('content')


    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Kegiatan') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Buat Kegiatan Baru') }}</h1>
            <p class="mb-0" style="color: #163A8A;">
                {{ __('Lengkapi informasi kegiatan agar seluruh pengguna dapat mengikuti jadwal dan persiapannya.') }}
            </p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Kegiatan') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Kolom bertanda bintang wajib diisi.') }}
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
                    <h2 class="h5 mb-1">{{ __('Panduan Pengisian') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan nama kegiatan yang jelas dan mudah dikenali.') }}</li>
                        <li class="mb-2">{{ __('Tentukan waktu kegiatan sesuai jadwal sebenarnya.') }}</li>
                        <li class="mb-2">{{ __('Status awal biasanya “Akan datang”.') }}</li>
                        <li class="mb-2">{{ __('Gambar akan disimpan dengan nama aman dan dapat diganti kapan saja.') }}</li>
                        <li>{{ __('Voting terkait bersifat opsional dan tidak dapat dipakai dua kegiatan.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
