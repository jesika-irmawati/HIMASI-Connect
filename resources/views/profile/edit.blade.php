@extends('layouts.app')

@section('title', __('Profil Saya — HIMASI Connect'))

@section('content')
    @php
        $photoUrl = $user->profilePhotoUrl();
        $roleName = $role?->name ?? __('Tanpa Peran');
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Profil Saya') }}</li>
        </ol>
    </nav>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">{{ __('Periksa kembali data yang Anda masukkan.') }}</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div class="d-flex align-items-start gap-3">
                    @if ($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ __('Foto profil :name', ['name' => $user->name]) }}"
                            class="avatar-photo avatar-photo-lg flex-shrink-0"
                            width="96"
                            height="96"
                        >
                    @else
                        <span class="avatar-initial avatar-initial-lg flex-shrink-0" aria-hidden="true">
                            {{ mb_substr($user->name, 0, 1) }}
                        </span>
                    @endif

                    <div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge text-bg-light border">{{ $roleName }}</span>

                            @if ($user->position)
                                <span class="badge text-bg-light border">{{ $user->position }}</span>
                            @endif

                            @if ($user->is_active)
                                <span class="badge text-bg-success">
                                    <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                    {{ __('Aktif') }}
                                </span>
                            @else
                                <span class="badge text-bg-secondary">
                                    <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                    {{ __('Nonaktif') }}
                                </span>
                            @endif
                        </div>

                        <h1 class="h2 fw-bold mb-2">{{ $user->name }}</h1>
                        <p class="text-secondary mb-0 text-break">
                            <i class="bi bi-envelope me-1" aria-hidden="true"></i>
                            {{ $user->email }}

                            @if ($user->nim)
                                <span class="mx-1">·</span>
                                <i class="bi bi-person-vcard me-1" aria-hidden="true"></i>
                                NIM {{ $user->nim }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="text-lg-end">
                    <span class="badge rounded-pill text-bg-light border mb-2">{{ __('Profil Saya') }}</span>
                    <p class="small text-secondary mb-0">
                        {{ __('Kelola informasi akun dan keamanan kata sandi Anda.') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <aside class="col-lg-4">
            <section class="card dashboard-card h-100">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Profil') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Ringkasan data akun yang tersimpan.') }}</p>
                </div>

                <div class="card-body">
                    <div class="text-center mb-4">
                        @if ($photoUrl)
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ __('Foto profil :name', ['name' => $user->name]) }}"
                                class="avatar-photo avatar-photo-lg mx-auto mb-3"
                                width="96"
                                height="96"
                            >
                        @else
                            <span class="avatar-initial avatar-initial-lg mx-auto mb-3" aria-hidden="true">
                                {{ mb_substr($user->name, 0, 1) }}
                            </span>
                        @endif

                        <div class="fw-semibold">{{ $user->name }}</div>
                        <div class="small text-secondary">{{ $roleName }}</div>
                    </div>

                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">NIM</dt>
                        <dd class="col-7 mb-2 text-end">{{ $user->nim ?: __('Belum diisi') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Program studi') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $user->prodi ?: __('Belum diisi') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Nomor HP') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $user->no_hp ?: __('Belum diisi') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Jabatan') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $user->position ?: __('Tanpa jabatan') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-7 mb-2 text-end">{{ $user->is_active ? __('Aktif') : __('Nonaktif') }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Terakhir masuk') }}</dt>
                        <dd class="col-7 mb-2 text-end">
                            {{ $user->last_login_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? __('Belum pernah') }}
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Bergabung') }}</dt>
                        <dd class="col-7 mb-0 text-end">
                            {{ $user->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '-' }}
                        </dd>
                    </dl>
                </div>
            </section>
        </aside>

        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Edit Profil') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Perbarui data profil dan foto Anda. Kolom bertanda bintang wajib diisi.') }}
                    </p>
                </div>

                <div class="card-body">
                    @if ($canUpdateProfile)
                        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold">
                                    {{ __('Nama Lengkap') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control @error('name') is-invalid @enderror"
                                    id="name"
                                    name="name"
                                    value="{{ old('name', $user->name) }}"
                                    maxlength="255"
                                    placeholder="{{ __('Contoh: Budi Santoso') }}"
                                    autocomplete="name"
                                    required
                                >
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold">
                                        {{ __('Email') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        id="email"
                                        name="email"
                                        value="{{ old('email', $user->email) }}"
                                        maxlength="255"
                                        placeholder="nama@contoh.com"
                                        autocomplete="email"
                                        required
                                    >
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ __('Email digunakan untuk login dan harus unik.') }}</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="nim" class="form-label fw-semibold">
                                        NIM <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control @error('nim') is-invalid @enderror"
                                        id="nim"
                                        name="nim"
                                        value="{{ old('nim', $user->nim) }}"
                                        maxlength="20"
                                        placeholder="{{ __('Contoh: 2021000001') }}"
                                        autocomplete="off"
                                    >
                                    @error('nim')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ __('NIM harus unik jika diisi.') }}</div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="no_hp" class="form-label fw-semibold">
                                        {{ __('Nomor HP') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control @error('no_hp') is-invalid @enderror"
                                        id="no_hp"
                                        name="no_hp"
                                        value="{{ old('no_hp', $user->no_hp) }}"
                                        maxlength="20"
                                        placeholder="{{ __('Contoh: 081234567890') }}"
                                        autocomplete="tel"
                                    >
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="prodi" class="form-label fw-semibold">
                                        {{ __('Program Studi') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control @error('prodi') is-invalid @enderror"
                                        id="prodi"
                                        name="prodi"
                                        value="{{ old('prodi', $user->prodi) }}"
                                        maxlength="255"
                                        placeholder="{{ __('Contoh: Sistem Informasi') }}"
                                        autocomplete="organization-title"
                                    >
                                    @error('prodi')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="photo" class="form-label fw-semibold">
                                    {{ __('Foto Profil') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
                                </label>
                                <input
                                    type="file"
                                    class="form-control @error('photo') is-invalid @enderror"
                                    id="photo"
                                    name="photo"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                >
                                @error('photo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    {{ __('Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB dan 3000 x 3000 piksel. Rasio 1:1 disarankan.') }}
                                </div>

                                @if ($user->foto)
                                    <div class="form-check mt-2">
                                        <input
                                            type="checkbox"
                                            class="form-check-input @error('remove_photo') is-invalid @enderror"
                                            id="remove_photo"
                                            name="remove_photo"
                                            value="1"
                                            @checked(old('remove_photo'))
                                        >
                                        <label class="form-check-label" for="remove_photo">
                                            {{ __('Hapus foto profil saat ini') }}
                                        </label>
                                        @error('remove_photo')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif
                            </div>

                            <div class="alert alert-light border">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <i class="bi bi-shield-check text-primary" aria-hidden="true"></i>
                                    <span class="fw-semibold">{{ __('Peran dan jabatan dikelola oleh Super User.') }}</span>
                                </div>
                                <div class="small text-secondary mt-1">
                                    {{ __('Perubahan pada formulir ini hanya berlaku untuk data profil Anda sendiri.') }}
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1" aria-hidden="true"></i>
                                    {{ __('Simpan Perubahan') }}
                                </button>

                                <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary">
                                    {{ __('Batal') }}
                                </a>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-light border mb-0" role="note">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            {{ __('Anda tidak memiliki izin untuk mengubah profil.') }}
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4 mt-0">
        <div class="col-lg-8">
            <section class="card dashboard-card mt-4" id="ubah-kata-sandi">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Ubah Kata Sandi') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Masukkan kata sandi saat ini, lalu tentukan kata sandi baru.') }}
                    </p>
                </div>

                <div class="card-body">
                    @if ($canChangePassword)
                        <form method="POST" action="{{ route('profile.password.update') }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="current_password" class="form-label fw-semibold">
                                    {{ __('Kata Sandi Saat Ini') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="password"
                                    class="form-control @error('current_password') is-invalid @enderror"
                                    id="current_password"
                                    name="current_password"
                                    autocomplete="current-password"
                                    required
                                >
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label fw-semibold">
                                        {{ __('Kata Sandi Baru') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        id="password"
                                        name="password"
                                        autocomplete="new-password"
                                        required
                                    >
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ __('Minimal 8 karakter dan berbeda dari kata sandi saat ini.') }}</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label fw-semibold">
                                        {{ __('Konfirmasi Kata Sandi Baru') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        class="form-control @error('password_confirmation') is-invalid @enderror"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        autocomplete="new-password"
                                        required
                                    >
                                    @error('password_confirmation')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ __('Ulangi kata sandi baru yang sama.') }}</div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-key me-1" aria-hidden="true"></i>
                                {{ __('Perbarui Kata Sandi') }}
                            </button>
                        </form>
                    @else
                        <div class="alert alert-light border mb-0" role="note">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            {{ __('Anda tidak memiliki izin untuk mengganti kata sandi.') }}
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mt-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Tips Keamanan') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Jaga keamanan akun HIMASI Connect Anda.') }}</p>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Gunakan kata sandi yang panjang dan tidak dipakai di layanan lain.') }}</li>
                        <li class="mb-2">{{ __('Jangan bagikan kata sandi kepada siapa pun, termasuk pengurus.') }}</li>
                        <li class="mb-2">{{ __('Setelah kata sandi diubah, sesi remember me lama akan dihentikan.') }}</li>
                        <li>{{ __('Segera hubungi Super User jika Anda mencurigai akses tidak sah.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
