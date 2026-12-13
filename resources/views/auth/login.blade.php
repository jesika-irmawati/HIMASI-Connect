@extends('layouts.auth')

@section('title', __('Masuk — HIMASI Connect'))

@section('content')
    <h2 class="auth-login-title">{{ __('Masuk ke akun Anda') }}</h2>

    <p class="auth-login-description">
        {{ __('Silakan masuk untuk melanjutkan') }}
    </p>

    @if (session('status'))
    <div class="auth-toast auth-toast-success" role="status" data-auth-toast>
        <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="auth-toast auth-toast-danger" role="alert" data-auth-toast>
        <i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i>
        {{ session('error') }}
    </div>
@endif
@if ($errors->any())
    <div class="auth-toast auth-toast-danger" role="alert" data-auth-toast>
        <i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i>
        <div>
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    </div>
@endif

    <form method="POST" action="{{ route('auth.login.store') }}">
        @csrf

        <div class="auth-form-group">
            <label for="login" class="form-label">
                {{ __('Masukkan email atau NIM/NIP:') }}
            </label>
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

           
        </div>

        <div class="auth-form-group">
            <label for="password" class="form-label">
                {{ __('Masukkan kata sandi:') }}
            </label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                autocomplete="current-password"
                required
            >

            
        </div>

        <div class="auth-login-options">
            <div class="form-check">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="form-check-input"
                    value="1"
                    @checked(old('remember'))
                >
                <label class="form-check-label" for="remember">
                    {{ __('Ingat saya') }}
                </label>
            </div>

            <a href="{{ route('auth.password.request') }}">
                {{ __('Lupa kata sandi?') }}
            </a>
        </div>

        <div class="auth-submit-wrap">
            <button type="submit" class="btn btn-primary auth-submit-button">
                {{ __('Masuk') }}
            </button>
        </div>
    </form>

@endsection

@section('google')
    <div class="auth-google-section">
        <div class="auth-divider">
            <span>{{ __('atau') }}</span>
        </div>

        <a href="{{ route('auth.google.redirect') }}" class="d-block text-decoration-none">
            <div class="auth-google-placeholder">
            <svg class="auth-google-icon" viewBox="0 0 48 48" aria-hidden="true">
    <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.6c3.9-3.6 6.1-8.8 6.1-15z"/>
    <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.8l-6.6-5.1c-1.8 1.2-4.1 2-6.9 2-5.3 0-9.8-3.6-11.4-8.4H5.8v5.3A20 20 0 0 0 24 44z"/>
    <path fill="#FBBC05" d="M12.6 27.7a12 12 0 0 1 0-7.4V15H5.8a20 20 0 0 0 0 18l6.8-5.3z"/>
    <path fill="#EA4335" d="M24 12.1c3 0 5.7 1 7.8 3.1l5.8-5.8C34.1 6.1 29.5 4 24 4A20 20 0 0 0 5.8 15l6.8 5.3c1.6-4.8 6.1-8.2 11.4-8.2z"/>
</svg>
                <span class="fw-semibold">{{ __('auth.google_button') }}</span>
            </div>
        </a>
    </div>
@endsection