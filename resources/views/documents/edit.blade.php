@extends('layouts.app')

@section('title', 'Edit Dokumentasi — HIMASI Connect')

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('documents.index') }}">Manajemen Dokumentasi</a></li>
            <li class="breadcrumb-item">
                <a href="{{ route('documents.show', $document) }}">
                    {{ \Illuminate\Support\Str::limit($document->title, 40) }}
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">Dokumentasi</span>
            <h1 class="h2 fw-bold mb-2">Edit Dokumentasi</h1>
            <p class="text-secondary mb-0">{{ $document->title }}</p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Dokumentasi</h2>
                    <p class="small text-secondary mb-0">
                        Perubahan akan langsung tersimpan setelah formulir dikirim.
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
                    <h2 class="h5 mb-1">Panduan Perubahan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Periksa kembali judul, jenis, dan deskripsi sebelum menyimpan.</li>
                        <li class="mb-2">File lama tetap dipertahankan jika tidak ada file baru yang dipilih.</li>
                        <li class="mb-2">Mengunggah file baru akan mengganti dan menghapus file lama.</li>
                        <li>Gunakan tombol hapus pada halaman detail untuk menghapus dokumentasi beserta filenya.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
    @endsection
