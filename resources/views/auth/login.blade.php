@extends('layouts.auth')

@section('title', __('Masuk — HIMASI Connect'))

@section('content')
    <h2 class="h3 fw-bold mb-2">{{ __('Masuk ke akun Anda') }}</h2>
    <p class="text-secondary mb-4">
        {{ __('Gunakan email atau NIM beserta kata sandi yang telah terdaftar.') }}
    </p>

    @if (session('status'))
        <x-alert type="success" role="alert">{{ session('status') }}</x-alert>
    @endif

    @if (session('error'))
        <x-alert type="danger" role="alert">{{ session('error') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('auth.login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="login" class="form-label">{{ __('Email atau NIM') }}</label>
            <input
                id="login"
                name="login"
                type="text"
                class="form-control @error('login') is-invalid @enderror"
                value="{{ old('login') }}"
                autocomplete="username"
                autofocus
                required
            >

            @error('login')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Kata sandi') }}</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                autocomplete="current-password"
                required
            >

            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="form-check">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="form-check-input"
                    value="1"
                    @checked(old('remember'))
                >
                <label class="form-check-label" for="remember">{{ __('Ingat saya') }}</label>
            </div>

            <a href="{{ route('auth.password.request') }}" class="small text-decoration-none">
                {{ __('Lupa kata sandi?') }}
            </a>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            {{ __('Masuk') }}
        </button>
    </form>

    <p class="small text-secondary text-center mt-4 mb-0">
        {{ __('Belum memiliki akun? Pendaftaran akun dikelola oleh Super User.') }}
    </p>
@endsection

@section('google')
    {{-- Slot tombol Google Login akan diisi pada Task 6.18. --}}
@endsection
