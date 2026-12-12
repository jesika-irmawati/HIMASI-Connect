@php
    $isEdit = $announcement !== null;
    $currentImage = $announcement?->image;
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">{{ __('Periksa kembali data pengumuman.') }}</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? route('announcements.update', $announcement) : route('announcements.store') }}"
    enctype="multipart/form-data"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
    <label for="title" class="form-label fw-bold" style="color: #163A8A; font-size: 16px;">
            {{ __('Judul Pengumuman') }} <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            class="form-control @error('title') is-invalid @enderror"
            id="title"
            name="title"
            value="{{ old('title', $announcement?->title) }}"
            maxlength="255"
            placeholder="{{ __('Contoh: Rapat Anggota Bulan Desember') }}"
            required
            autofocus
        >
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 255 karakter.') }}</div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
        <label for="category" class="form-label fw-bold" style="color: #163A8A; font-size: 16px;">
                {{ __('Kategori') }} <span class="text-danger">*</span>
            </label>
            <select
                class="form-select @error('category') is-invalid @enderror"
                id="category"
                name="category"
                required
            >
                @foreach ($categories as $categoryOption)
                    <option
                        value="{{ $categoryOption }}"
                        @if (old('category', $announcement?->category ?? 'Umum') === $categoryOption) selected @endif
                    >
                        {{ $categoryOption }}
                    </option>
                @endforeach
            </select>
            @error('category')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
        <label for="activity_id" class="form-label fw-bold" style="color: #163A8A; font-size: 16px;">
                {{ __('Kegiatan Terkait') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            </label>
            <select
                class="form-select @error('activity_id') is-invalid @enderror"
                id="activity_id"
                name="activity_id"
            >
                <option value="">{{ __('Tidak terhubung ke kegiatan') }}</option>
                @foreach ($activities as $activityOption)
                    <option
                        value="{{ $activityOption->id }}"
                        @if ((string) old('activity_id', $announcement?->activity_id) === (string) $activityOption->id) selected @endif
                    >
                        {{ $activityOption->title }}
                    </option>
                @endforeach
            </select>
            @error('activity_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Pengumuman dapat dikaitkan dengan salah satu kegiatan.') }}</div>
        </div>
    </div>

    <div class="mb-3">
    <label for="content" class="form-label fw-bold" style="color: #163A8A; font-size: 16px;">
            {{ __('Isi Pengumuman') }} <span class="text-danger">*</span>
        </label>
        <textarea
            class="form-control @error('content') is-invalid @enderror"
            id="content"
            name="content"
            rows="8"
            maxlength="10000"
            placeholder="{{ __('Tuliskan informasi resmi yang ingin disampaikan kepada seluruh anggota...') }}"
            required
        >{{ old('content', $announcement?->content) }}</textarea>
        @error('content')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 10.000 karakter.') }}</div>
    </div>

    <div class="form-check mb-4">
        <input
            class="form-check-input"
            type="checkbox"
            name="is_important"
            id="is_important"
            value="1"
            @checked(old('is_important', $announcement?->is_important))
        >
        <label class="form-check-label" for="is_important">
            {{ __('Tandai sebagai pengumuman penting') }}
        </label>
        <div class="form-text">{{ __('Pengumuman penting akan ditampilkan pada panel khusus di halaman pengumuman.') }}</div>
    </div>

    <div class="mb-4">
    <label for="image" class="form-label fw-bold" style="color: #163A8A; font-size: 16px;">
            {{ __('Gambar Pengumuman') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
        </label>

        @if ($currentImage)
            <div class="mb-3">
                <img
                    src="{{ asset('storage/'.$currentImage) }}"
                    alt="{{ __('Gambar :title', ['title' => $announcement->title]) }}"
                    class="img-fluid rounded border"
                    style="max-height: 220px; object-fit: cover;"
                >

                <div class="form-check mt-2">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remove_image"
                        id="remove_image"
                        value="1"
                        @checked(old('remove_image'))
                    >
                    <label class="form-check-label" for="remove_image">
                        {{ __('Hapus gambar saat menyimpan perubahan') }}
                    </label>
                </div>
            </div>
        @endif

        <input
            type="file"
            class="form-control @error('image') is-invalid @enderror"
            id="image"
            name="image"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        >
        @error('image')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.') }}</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-himasi-pink forum-create-button fw-bold text-white">
    <i class="bi bi-save me-1" aria-hidden="true"></i>
    {{ $isEdit ? __('Simpan Perubahan') : __('Simpan sebagai Draf') }}
</button>

        <a
            href="{{ route('announcements.index') }}"
            class="btn btn-outline-secondary"
        >
            {{ __('Batal') }}
        </a>
    </div>
</form>
