<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'HIMASI Connect')</title>

    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="container py-4 py-md-5">
        <div class="row justify-content-center align-items-center min-vh-100 g-4">
            <div class="col-12 col-lg-6">
                <div class="auth-hero pe-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img
                            src="{{ asset('images/branding/LOGO HIMASI.png') }}"
                            alt="{{ __('Logo HIMASI') }}"
                            class="auth-hero-logo"
                        >
                        <span class="badge rounded-pill text-bg-light border">{{ __('Sistem Informasi HIMASI') }}</span>
                    </div>

                    <img
                        src="{{ asset('images/branding/FOTO HIMASI.jpg') }}"
                        alt="{{ __('Kegiatan HIMASI') }}"
                        class="img-fluid rounded auth-hero-photo mb-4"
                    >

                    <h1 class="display-6 fw-bold mb-3">
                        {{ __('Terhubung, berdiskusi, dan mengambil keputusan bersama.') }}
                    </h1>

                    <p class="lead mb-4">
                        {{ __('HIMASI Connect membantu pengurus dan anggota mengelola informasi, forum, voting, kegiatan, serta dokumentasi organisasi dalam satu tempat.') }}
                    </p>

                    <ul class="auth-feature-list">
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>{{ __('Forum diskusi dan penyampaian pendapat antaranggota.') }}</span>
                        </li>
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>{{ __('Voting organisasi dengan aturan akses yang jelas.') }}</span>
                        </li>
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>{{ __('Informasi kegiatan, pengumuman, dan dokumentasi terpusat.') }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                <div class="card auth-card">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <img
                                src="{{ asset('images/branding/LOGO HIMASI.png') }}"
                                alt="{{ __('Logo HIMASI') }}"
                                class="auth-brand-logo"
                            >
                            <span class="fw-bold text-primary-emphasis">HIMASI Connect</span>
                        </div>

                        @yield('content')

                        {{-- Posisi tombol Google Login disiapkan untuk Task 6.18. --}}
                        @yield('google')
                    </div>
                </div>

                <p class="small text-secondary text-center mt-3 mb-0">
                    &copy; {{ date('Y') }} HIMASI Connect
                </p>
            </div>
        </div>
    </main>
</body>
</html>
