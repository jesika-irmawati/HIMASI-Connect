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
    <main class="auth-layout">
        {{-- Panel kiri: foto dan sambutan --}}
        <section class="auth-hero">
            <img
                src="{{ asset('images/branding/FOTO HIMASI.jpg') }}"
                alt="{{ __('Kegiatan HIMASI') }}"
                class="auth-hero-background"
            >

            <div class="auth-hero-overlay"></div>

            <div class="auth-hero-content">
                <p class="auth-hero-welcome">
                    {{ __('Selamat Datang di') }}
                </p>

                <h1 class="auth-hero-title">
                    HIMASI <span>Connect</span>
                </h1>

                <p class="auth-hero-tagline">
                    {{ __('Terhubung, berkolaborasi, dan berkembang bersama.') }}
                </p>
            </div>
        </section>

        {{-- Panel kanan: form login --}}
        <section class="auth-panel">
            <div class="auth-panel-content">
                <div class="auth-brand">
                    <img
                        src="{{ asset('images/branding/LOGO HIMASI.png') }}"
                        alt="{{ __('Logo HIMASI') }}"
                        class="auth-brand-logo"
                    >
                </div>

                @yield('content')

                {{-- Slot tombol Google Login untuk Task 6.18 --}}
                @yield('google')
            </div>

            <p class="auth-footer">
                HIMASI Connect
            </p>
        </section>
    </main>
</body>
</html>