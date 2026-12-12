@php
    $isEdit = $managedUser !== null;
    $isSelf = $isEdit && auth()->id() === $managedUser->id;
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">{{ __('Periksa kembali data pengguna.') }}</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? route('admin.users.update', $managedUser) : route('admin.users.store') }}"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="name" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
            {{ __('Nama Lengkap') }} <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            class="form-control @error('name') is-invalid @enderror"
            id="name"
            name="name"
            value="{{ old('name', $managedUser?->name) }}"
            maxlength="255"
            placeholder="{{ __('Contoh: Budi Santoso') }}"
            autocomplete="name"
            required
            autofocus
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 255 karakter.') }}</div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="email" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                {{ __('Email') }} <span class="text-danger">*</span>
            </label>
            <input
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                id="email"
                name="email"
                value="{{ old('email', $managedUser?->email) }}"
                maxlength="255"
                placeholder="nama@contoh.com"
                autocomplete="email"
                required
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Email harus unik dan digunakan untuk login.') }}</div>
        </div>
        <div class="col-md-6">
    <label for="nim/nip" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
        NIM / NIP <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
    </label>
    <input
        type="text"
        class="form-control @error('nim/nip') is-invalid @enderror"
        id="nim/nip"
        name="nim/nip"
        value="{{ old('nim/nip', $managedUser ? $managedUser->{'nim/nip'} : '') }}"
        maxlength="20"
        placeholder="{{ __('Masukkan NIM atau NIP') }}"
        autocomplete="off"
    >
    @error('nim/nip')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text">{{ __('NIM untuk mahasiswa atau NIP untuk dosen. Nomor harus unik jika diisi.') }}</div>
</div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="no_hp" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                {{ __('Nomor HP') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            </label>
            <input
                type="text"
                class="form-control @error('no_hp') is-invalid @enderror"
                id="no_hp"
                name="no_hp"
                value="{{ old('no_hp', $managedUser?->no_hp) }}"
                maxlength="20"
                placeholder="{{ __('Contoh: 081234567890') }}"
                autocomplete="tel"
            >
            @error('no_hp')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="prodi" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                {{ __('Program Studi') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            </label>
            <input
                type="text"
                class="form-control @error('prodi') is-invalid @enderror"
                id="prodi"
                name="prodi"
                value="{{ old('prodi', $managedUser?->prodi) }}"
                maxlength="255"
                placeholder="{{ __('Contoh: Sistem Informasi') }}"
                autocomplete="organization-title"
            >
            @error('prodi')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="role_id" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                {{ __('Peran') }} <span class="text-danger">*</span>
            </label>

            @if ($isSelf)
                <div class="form-control-plaintext fw-semibold">
                    {{ $managedUser->role?->name ?? __('Tanpa Peran') }}
                </div>
                <input type="hidden" name="role_id" value="{{ $managedUser->role_id }}">
                <div class="form-text">{{ __('Peran akun sendiri tidak dapat diubah dari halaman ini.') }}</div>
            @else
                <select
                    class="form-select @error('role_id') is-invalid @enderror"
                    id="role_id"
                    name="role_id"
                    required
                >
                    <option value="">{{ __('Pilih peran') }}</option>
                    @foreach ($roles as $roleOption)
                        <option
                            value="{{ $roleOption->id }}"
                            @if ((string) old('role_id', $managedUser?->role_id) === (string) $roleOption->id) selected @endif
                        >
                            {{ $roleOption->name }}
                        </option>
                    @endforeach
                </select>
                @error('role_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">{{ __('Peran menentukan hak akses pengguna.') }}</div>
            @endif

            @if ($isSelf)
                @error('role_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            @endif
        </div>

        <div class="col-md-6">
            <label for="position" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                {{ __('Jabatan') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            </label>
            <input
                type="text"
                class="form-control @error('position') is-invalid @enderror"
                id="position"
                name="position"
                value="{{ old('position', $managedUser?->position) }}"
                maxlength="255"
                list="position-options"
                placeholder="{{ __('Contoh: Ketua, Wakil Ketua, Sekretaris') }}"
            >
            <datalist id="position-options">
                @foreach ($positions as $positionOption)
                    <option value="{{ $positionOption }}"></option>
                @endforeach
            </datalist>
            @error('position')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Jabatan organisasi, umumnya untuk pengguna dengan peran Pengurus.') }}</div>
        </div>
    </div>

    @if ($isEdit)
        <div class="alert alert-light border">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-info-circle text-primary" aria-hidden="true"></i>
                <span class="fw-semibold">{{ __('Status akun') }}: {{ $managedUser->is_active ? __('Aktif') : __('Nonaktif') }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ __('Status dan password tidak diubah dari formulir ini. Gunakan tindakan pada halaman detail untuk mengubah status akun atau mengirim tautan reset password.') }}
            </div>
        </div>
    @else
        <div class="alert alert-light border">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-info-circle text-primary" aria-hidden="true"></i>
                <span class="fw-semibold">{{ __('Akun baru langsung aktif.') }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ __('Status akun dapat dinonaktifkan setelah pengguna dibuat. Password awal wajib diisi dan sebaiknya segera diubah oleh pengguna.') }}
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="password" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                    {{ __('Kata Sandi') }} <span class="text-danger">*</span>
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
                <div class="form-text">{{ __('Minimal 8 karakter dan memenuhi aturan keamanan kata sandi.') }}</div>
            </div>

            <div class="col-md-6">
                <label for="password_confirmation" class="form-label fw-semibold" style="color: #163A8A; font-size: 16px;">
                    {{ __('Konfirmasi Kata Sandi') }} <span class="text-danger">*</span>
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
                <div class="form-text">{{ __('Ulangi kata sandi yang sama.') }}</div>
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-2">
    <button
    type="submit"
    class="btn btn-himasi-pink text-white fw-bold"
>
            <i class="bi bi-save me-1" aria-hidden="true"></i>
            {{ $isEdit ? __('Simpan Perubahan') : __('Simpan Pengguna') }}
        </button>

        <a
    href="{{ route('admin.users.index') }}"
    class="btn btn-outline-secondary"
>
    {{ __('Batal') }}
</a>
    </div>
</form>
