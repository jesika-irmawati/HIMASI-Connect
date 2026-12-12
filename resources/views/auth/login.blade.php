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
                <i class="bi bi-google" aria-hidden="true"></i>
                <span class="fw-semibold">{{ __('auth.google_button') }}</span>
            </div>
        </a>
    </div>
@endsection