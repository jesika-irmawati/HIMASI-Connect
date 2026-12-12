@php
    $isEdit = $document !== null;
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">{{ __('Periksa kembali data dokumentasi.') }}</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? route('documents.update', $document) : route('documents.store') }}"
    enctype="multipart/form-data"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
    <label for="title" class="form-label small fw-semibold">
            {{ __('Judul Dokumentasi') }} <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            class="form-control @error('title') is-invalid @enderror"
            id="title"
            name="title"
            value="{{ old('title', $document?->title) }}"
            maxlength="255"
            placeholder="{{ __('Contoh: LPJ Rapat Koordinasi Pengurus') }}"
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
        <label for="type" class="form-label small fw-semibold">
                {{ __('Jenis Dokumentasi') }} <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                class="form-control @error('type') is-invalid @enderror"
                id="type"
                name="type"
                value="{{ old('type', $document?->type ?? 'Umum') }}"
                maxlength="50"
                list="document-types"
                placeholder="{{ __('Contoh: LPJ') }}"
                required
            >
            <datalist id="document-types">
                @foreach ($types as $typeOption)
                    <option value="{{ $typeOption }}" label="{{ \App\Models\Document::typeLabel($typeOption) }}"></option>
                @endforeach
            </datalist>
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Pilih jenis yang tersedia atau tuliskan jenis lain, maksimal 50 karakter.') }}</div>
        </div>

        <div class="col-md-6">
        <label for="activity_id" class="form-label small fw-semibold">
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
                        @if ((string) old('activity_id', $document?->activity_id) === (string) $activityOption->id) selected @endif
                    >
                        {{ $activityOption->title }}
                    </option>
                @endforeach
            </select>
            @error('activity_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Dokumentasi dapat dikaitkan dengan salah satu kegiatan.') }}</div>
        </div>
    </div>

    <div class="mb-3">
    <label for="description" class="form-label small fw-semibold">
            {{ __('Deskripsi Dokumentasi') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
        </label>
        <textarea
            class="form-control @error('description') is-invalid @enderror"
            id="description"
            name="description"
            rows="6"
            maxlength="5000"
            placeholder="{{ __('Jelaskan isi, tujuan, atau konteks dokumentasi ini...') }}"
        >{{ old('description', $document?->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 5.000 karakter.') }}</div>
    </div>

    <div class="mb-4">
    <label for="file" class="form-label small fw-semibold">
            {{ __('File Dokumentasi') }}
            @if (! $isEdit)
                <span class="text-danger">*</span>
            @else
                <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            @endif
        </label>

        @if ($isEdit)
            <div class="alert alert-light border py-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <i class="bi bi-paperclip" aria-hidden="true"></i>
                    <span class="fw-semibold">{{ $document->file_name }}</span>
                    <span class="badge text-bg-light border">{{ $document->fileSizeLabel() }}</span>
                </div>
                <div class="small text-secondary mt-1">
                    {{ __('File saat ini tetap digunakan jika tidak ada file baru yang dipilih.') }}
                </div>
            </div>
        @endif

        <input
            type="file"
            class="form-control @error('file') is-invalid @enderror"
            id="file"
            name="file"
            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png"
            @if (! $isEdit) required @endif
        >
        @error('file')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">
            {{ __('Format PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, JPEG, atau PNG. Maksimal 10 MB.') }}
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
    <button type="submit" class="btn btn-himasi-pink text-white fw-normal">
            <i class="bi bi-upload me-1" aria-hidden="true"></i>
            {{ $isEdit ? __('Simpan Perubahan') : __('Unggah Dokumentasi') }}
        </button>

        <a
href="{{ route('documents.index') }}"
            class="btn btn-outline-secondary"
        >
            {{ __('Batal') }}
        </a>
    </div>
</form>
