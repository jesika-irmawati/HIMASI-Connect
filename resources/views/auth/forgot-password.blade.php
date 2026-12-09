@extends('layouts.auth')

@section('title', __('Lupa Kata Sandi — HIMASI Connect'))

@section('content')
    <h1 class="h3 fw-bold mb-2">{{ __('Lupa kata sandi?') }}</h1>
    <p class="text-secondary mb-4">
        {{ __('Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.') }}
    </p>

    @if (session('status'))
        <x-alert type="success" role="alert">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('auth.password.email') }}">
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                autocomplete="email"
                autofocus
                required
            >

            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">
            {{ __('Kirim Tautan Reset') }}
        </button>
    </form>

    <p class="small text-center mt-4 mb-0">
        <a href="{{ route('auth.login') }}" class="text-decoration-none">
            {{ __('Kembali ke halaman masuk') }}
        </a>
    </p>
@endsection
