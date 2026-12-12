@php
    $isEdit = $role !== null;
    $isSystem = $isEdit && $role->isSystem();
    $isSuperUserRole = $isEdit && $role->name === 'Super User';
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">{{ __('Periksa kembali data peran.') }}</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="name" class="form-label fw-semibold">
            {{ __('Nama Peran') }} <span class="text-danger">*</span>
        </label>

        @if ($isSystem)
            <div class="form-control-plaintext fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-lock text-secondary" aria-hidden="true"></i>
                {{ $role->name }}
            </div>
            <div class="form-text">
                {{ __('Nama peran sistem tidak dapat diubah agar aturan akses dan pengecekan peran tetap konsisten.') }}
            </div>
        @else
            <input
                type="text"
                class="form-control @error('name') is-invalid @enderror"
                id="name"
                name="name"
                value="{{ old('name', $role?->name) }}"
                maxlength="255"
                placeholder="{{ __('Contoh: Panitia Kegiatan') }}"
                autocomplete="off"
                required
                autofocus
            >
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Nama peran harus unik, maksimal 255 karakter.') }}</div>
        @endif
    </div>

    <div class="mb-4">
        <label for="description" class="form-label fw-semibold">
            {{ __('Deskripsi') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
        </label>
        <textarea
            class="form-control @error('description') is-invalid @enderror"
            id="description"
            name="description"
            rows="4"
            maxlength="255"
            placeholder="{{ __('Jelaskan tujuan atau cakupan peran ini...') }}"
            @if ($isSystem) autofocus @endif
        >{{ old('description', $role?->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 255 karakter. Deskripsi membantu Super User memahami fungsi peran.') }}</div>
    </div>

    @if ($isSuperUserRole)
        <div class="alert alert-warning" role="alert">
            <div class="fw-semibold">
                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                {{ __('Peran Super User dikunci') }}
            </div>
            <div class="small mt-1">
                {{ __('Nama dan pemetaan hak akses Super User tidak dapat diubah agar akses administrasi tidak hilang. Deskripsi masih dapat diperbarui.') }}
            </div>
        </div>
    @elseif ($isSystem)
        <div class="alert alert-light border">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-lock text-primary" aria-hidden="true"></i>
                <span class="fw-semibold">{{ __('Peran sistem dilindungi.') }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ __('Nama peran sistem tidak dapat diubah dan peran tidak dapat dihapus. Hak akses peran sistem selain Super User masih dapat disesuaikan.') }}
            </div>
        </div>
    @else
        <div class="alert alert-light border">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-info-circle text-primary" aria-hidden="true"></i>
                <span class="fw-semibold">{{ $isEdit ? __('Peran kustom dapat dikelola.') : __('Peran baru dibuat sebagai peran kustom.') }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ $isEdit
                    ? __('Nama dan deskripsi dapat diubah selama peran belum dilindungi sistem.')
                    : __('Hak akses diatur setelah peran disimpan melalui halaman pemetaan hak akses.') }}
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-himasi-pink text-white fw-bold">
            <i class="bi bi-save me-1" aria-hidden="true"></i>
            {{ $isEdit ? __('Simpan Perubahan') : __('Simpan Peran') }}
        </button>

        <a
            href="{{ $isEdit ? route('admin.roles.index', $role) : route('admin.roles.index') }}"
            class="btn btn-outline-secondary"
        >
            {{ __('Batal') }}
        </a>
    </div>
</form>
