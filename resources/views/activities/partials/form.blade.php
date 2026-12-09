@php
    $isEdit = $activity !== null;
    $currentImage = $activity?->image;
    $startsAtValue = old(
        'starts_at',
        $activity?->starts_at?->format('Y-m-d\TH:i') ?? now()->addDay()->format('Y-m-d\TH:i')
    );
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">{{ __('Periksa kembali data kegiatan.') }}</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? route('activities.update', $activity) : route('activities.store') }}"
    enctype="multipart/form-data"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="title" class="form-label fw-semibold">
            {{ __('Nama Kegiatan') }} <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            class="form-control @error('title') is-invalid @enderror"
            id="title"
            name="title"
            value="{{ old('title', $activity?->title) }}"
            maxlength="255"
            placeholder="{{ __('Contoh: Workshop Laravel Dasar') }}"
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
            <label for="type" class="form-label fw-semibold">{{ __('Jenis Kegiatan') }}</label>
            <input
                type="text"
                class="form-control @error('type') is-invalid @enderror"
                id="type"
                name="type"
                value="{{ old('type', $activity?->type) }}"
                maxlength="50"
                list="activity-types"
                placeholder="{{ __('Contoh: Workshop') }}"
            >
            <datalist id="activity-types">
                <option value="Rapat"></option>
                <option value="Workshop"></option>
                <option value="Seminar"></option>
                <option value="Lomba"></option>
                <option value="Bakti Sosial"></option>
            </datalist>
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="status" class="form-label fw-semibold">
                {{ __('Status Kegiatan') }} <span class="text-danger">*</span>
            </label>
            <select
                class="form-select @error('status') is-invalid @enderror"
                id="status"
                name="status"
                required
            >
                @foreach ($statuses as $statusValue => $statusLabel)
                    <option
                        value="{{ $statusValue }}"
                        @if (old('status', $activity?->status ?? 'upcoming') === $statusValue) selected @endif
                    >
                        {{ $statusLabel }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <label for="starts_at" class="form-label fw-semibold">
            {{ __('Waktu Kegiatan') }} <span class="text-danger">*</span>
        </label>
        <input
            type="datetime-local"
            class="form-control @error('starts_at') is-invalid @enderror"
            id="starts_at"
            name="starts_at"
            value="{{ $startsAtValue }}"
            required
        >
        @error('starts_at')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="location" class="form-label fw-semibold">{{ __('Lokasi') }}</label>
            <input
                type="text"
                class="form-control @error('location') is-invalid @enderror"
                id="location"
                name="location"
                value="{{ old('location', $activity?->location) }}"
                maxlength="255"
                placeholder="{{ __('Contoh: Aula Kampus') }}"
            >
            @error('location')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="voting_id" class="form-label fw-semibold">
                {{ __('Voting Terkait') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
            </label>
            <select
                class="form-select @error('voting_id') is-invalid @enderror"
                id="voting_id"
                name="voting_id"
            >
                <option value="">{{ __('Tidak terhubung ke voting') }}</option>
                @foreach ($votings as $voting)
                    <option
                        value="{{ $voting->id }}"
                        @if ((string) old('voting_id', $activity?->voting_id) === (string) $voting->id) selected @endif
                    >
                        {{ $voting->title }}
                    </option>
                @endforeach
            </select>
            @error('voting_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">{{ __('Satu voting hanya dapat terhubung ke satu kegiatan.') }}</div>
        </div>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label fw-semibold">
            {{ __('Deskripsi Kegiatan') }} <span class="text-danger">*</span>
        </label>
        <textarea
            class="form-control @error('description') is-invalid @enderror"
            id="description"
            name="description"
            rows="6"
            maxlength="5000"
            placeholder="{{ __('Jelaskan tujuan, agenda, dan informasi penting kegiatan...') }}"
            required
        >{{ old('description', $activity?->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">{{ __('Maksimal 5.000 karakter.') }}</div>
    </div>

    <div class="mb-4">
        <label for="image" class="form-label fw-semibold">
            {{ __('Gambar Kegiatan') }} <span class="text-secondary fw-normal">{{ __('(opsional)') }}</span>
        </label>

        @if ($currentImage)
            <div class="mb-3">
                <img
                    src="{{ asset('storage/'.$currentImage) }}"
                    alt="{{ __('Gambar :title', ['title' => $activity->title]) }}"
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
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1" aria-hidden="true"></i>
            {{ $isEdit ? __('Simpan Perubahan') : __('Simpan Kegiatan') }}
        </button>

        <a
            href="{{ $isEdit ? route('activities.show', $activity) : route('activities.index') }}"
            class="btn btn-outline-secondary"
        >
            {{ __('Batal') }}
        </a>
    </div>
</form>
