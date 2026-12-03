<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Lupa Kata Sandi — HIMASI Connect</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="container py-4 py-md-5">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                <div class="card auth-card">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <span class="auth-brand-mark" aria-hidden="true">H</span>
                            <span class="fw-bold text-primary-emphasis">HIMASI Connect</span>
                        </div>

                        <h1 class="h3 fw-bold mb-2">Lupa kata sandi?</h1>
                        <p class="text-secondary mb-4">
                            Masukkan alamat email akun Anda. Kami akan mengirimkan tautan
                            untuk mengatur ulang kata sandi.
                        </p>

                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('auth.password.email') }}">
                            @csrf

                            <div class="mb-4">
                                <label for="email" class="form-label">Email</label>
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
                                Kirim Tautan Reset
                            </button>
                        </form>

                        <p class="small text-center mt-4 mb-0">
                            <a href="{{ route('auth.login') }}" class="text-decoration-none">
                                Kembali ke halaman masuk
                            </a>
                        </p>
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
