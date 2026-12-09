@extends('layouts.app')

@section('title', __('Buat Topik Diskusi — HIMASI Connect'))

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('forum.index') }}">{{ __('Forum Diskusi') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Buat Topik') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Forum Diskusi') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Buat Topik Diskusi') }}</h1>
            <p class="text-secondary mb-0">
                {{ __('Bagikan ide, usulan, atau informasi yang relevan untuk dibahas bersama anggota HIMASI.') }}
            </p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Topik') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Lengkapi judul, kategori, dan deskripsi topik sebelum diterbitkan.') }}
                    </p>
                </div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold mb-1">{{ __('Periksa kembali data topik.') }}</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('forum.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="title" class="form-label fw-semibold">
                                {{ __('Judul Topik') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('title') is-invalid @enderror"
                                id="title"
                                name="title"
                                value="{{ old('title') }}"
                                maxlength="255"
                                placeholder="{{ __('Contoh: Usulan Program Kerja Semester Genap') }}"
                                required
                                autofocus
                            >
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">{{ __('Maksimal 255 karakter.') }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label fw-semibold">
                                {{ __('Kategori') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('category') is-invalid @enderror"
                                id="category"
                                name="category"
                                list="categoryOptions"
                                value="{{ old('category', 'Umum') }}"
                                maxlength="50"
                                placeholder="{{ __('Contoh: Program Kerja') }}"
                                required
                            >
                            <datalist id="categoryOptions">
                                @foreach ($categories as $categoryOption)
                                    <option value="{{ $categoryOption }}"></option>
                                @endforeach
                            </datalist>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                {{ __('Pilih kategori yang sudah ada atau ketik kategori baru (maks. 50 karakter).') }}
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold">
                                {{ __('Deskripsi Topik') }} <span class="text-danger">*</span>
                            </label>
                            <textarea
                                class="form-control @error('description') is-invalid @enderror"
                                id="description"
                                name="description"
                                rows="8"
                                maxlength="5000"
                                placeholder="{{ __('Jelaskan latar belakang, tujuan, atau hal yang ingin didiskusikan...') }}"
                                required
                            >{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">{{ __('Maksimal 5.000 karakter.') }}</div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1" aria-hidden="true"></i>
                                {{ __('Terbitkan Topik') }}
                            </button>
                            <a href="{{ route('forum.index') }}" class="btn btn-outline-secondary">{{ __('Batal') }}</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Membuat Topik') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Bantu anggota lain memahami pembahasan Anda.') }}</p>
                </div>

                <div class="card-body">
                    <ol class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">{{ __('Gunakan judul yang singkat dan menjelaskan isi topik.') }}</li>
                        <li class="mb-2">{{ __('Pilih kategori yang paling sesuai agar mudah ditemukan.') }}</li>
                        <li class="mb-2">{{ __('Tulis deskripsi yang jelas, lengkap, dan tetap ringkas.') }}</li>
                        <li>{{ __('Hindari membagikan data pribadi atau informasi yang bersifat rahasia.') }}</li>
                    </ol>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Status Topik') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Status awal setelah topik diterbitkan.') }}</p>
                </div>

                <div class="card-body">
                    <span class="badge text-bg-success mb-2">{{ __('Terbuka') }}</span>
                    <p class="small text-secondary mb-0">
                        {{ __('Topik baru otomatis berstatus terbuka sehingga dapat dibaca dan ditanggapi oleh anggota yang memiliki akses forum.') }}
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection
