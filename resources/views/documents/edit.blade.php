@extends('layouts.app')

@section('title', __('Edit Dokumentasi — HIMASI Connect'))

@section('content')


    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Dokumentasi') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Edit Dokumentasi') }}</h1>
            <p class="text-secondary mb-0">{{ $document->title }}</p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Dokumentasi') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Perubahan akan langsung tersimpan setelah formulir dikirim.') }}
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
                    <h2 class="h5 mb-1">{{ __('Panduan Perubahan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Periksa kembali judul, jenis, dan deskripsi sebelum menyimpan.') }}</li>
                        <li class="mb-2">{{ __('File lama tetap dipertahankan jika tidak ada file baru yang dipilih.') }}</li>
                        <li class="mb-2">{{ __('Mengunggah file baru akan mengganti dan menghapus file lama.') }}</li>
                        <li>{{ __('Gunakan tombol hapus pada halaman detail untuk menghapus dokumentasi beserta filenya.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
    @endsection
