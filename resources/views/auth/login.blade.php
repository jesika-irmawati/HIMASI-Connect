<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Masuk — HIMASI Connect</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="container py-4 py-md-5">
        <div class="row justify-content-center align-items-center min-vh-100 g-4">
            <div class="col-lg-6 d-none d-lg-block">
                <div class="auth-hero pe-lg-5">
                    <span class="badge rounded-pill text-bg-light border mb-3">Sistem Informasi HIMASI</span>

                    <h1 class="display-6 fw-bold mb-3">
                        Terhubung, berdiskusi, dan mengambil keputusan bersama.
                    </h1>

                    <p class="lead mb-4">
                        HIMASI Connect membantu pengurus dan anggota mengelola informasi,
                        forum, voting, kegiatan, serta dokumentasi organisasi dalam satu tempat.
                    </p>

                    <ul class="auth-feature-list">
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>Forum diskusi dan penyampaian pendapat antaranggota.</span>
                        </li>
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>Voting organisasi dengan aturan akses yang jelas.</span>
                        </li>
                        <li>
                            <span class="auth-feature-dot" aria-hidden="true"></span>
                            <span>Informasi kegiatan, pengumuman, dan dokumentasi terpusat.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                <div class="card auth-card">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <span class="auth-brand-mark" aria-hidden="true">H</span>
                            <span class="fw-bold text-primary-emphasis">HIMASI Connect</span>
                        </div>

                        <h2 class="h3 fw-bold mb-2">Masuk ke akun Anda</h2>
                        <p class="text-secondary mb-4">
                            Gunakan email atau NIM beserta kata sandi yang telah terdaftar.
                        </p>

                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('auth.login.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="login" class="form-label">Email atau NIM</label>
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
                                <label for="password" class="form-label">Kata sandi</label>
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
                                    <label class="form-check-label" for="remember">Ingat saya</label>
                                </div>

                                <a href="{{ route('auth.password.request') }}" class="small text-decoration-none">
                                    Lupa kata sandi?
                                </a>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Masuk
                            </button>
                        </form>

                        <p class="small text-secondary text-center mt-4 mb-0">
                            Belum memiliki akun? Pendaftaran akun dikelola oleh Super User.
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
