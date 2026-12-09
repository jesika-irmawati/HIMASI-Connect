@extends('layouts.auth')

@section('title', __('Atur Ulang Kata Sandi — HIMASI Connect'))

@section('content')
    <h1 class="h3 fw-bold mb-2">{{ __('Atur ulang kata sandi') }}</h1>
    <p class="text-secondary mb-4">
        {{ __('Buat kata sandi baru untuk akun Anda. Gunakan minimal 8 karakter dan pastikan konfirmasinya sama.') }}
    </p>

    @error('token')
        <x-alert type="danger" role="alert">{{ $message }}</x-alert>
    @enderror

    <form method="POST" action="{{ route('auth.password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $request->email) }}"
                autocomplete="email"
                required
            >

            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Kata sandi baru') }}</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                autocomplete="new-password"
                autofocus
                required
            >

            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">
                {{ __('Konfirmasi kata sandi baru') }}
            </label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary w-100">
            {{ __('Simpan Kata Sandi Baru') }}
        </button>
    </form>

    <p class="small text-center mt-4 mb-0">
        <a href="{{ route('auth.login') }}" class="text-decoration-none">
            {{ __('Kembali ke halaman masuk') }}
        </a>
    </p>
@endsection
