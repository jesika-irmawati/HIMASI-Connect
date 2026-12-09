@extends('layouts.app')

@section('title', __('Buat Voting — HIMASI Connect'))

@section('content')
    @php
        $optionRows = old('options');

        if (! is_array($optionRows) || $optionRows === []) {
            $optionRows = [
                ['name' => '', 'description' => ''],
                ['name' => '', 'description' => ''],
                ['name' => '', 'description' => ''],
            ];
        }

        $optionRows = array_values($optionRows);

        while (count($optionRows) < 2) {
            $optionRows[] = ['name' => '', 'description' => ''];
        }

        $defaultStartsAt = now()->format('Y-m-d\TH:i');
        $defaultEndsAt = now()->addWeek()->format('Y-m-d\TH:i');
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('voting.index') }}">{{ __('Voting') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Buat Voting') }}</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Voting') }}</span>
            <h1 class="h2 fw-bold mb-2">{{ __('Buat Voting Baru') }}</h1>
            <p class="text-secondary mb-0">
                {{ __('Susun pertanyaan, periode pelaksanaan, dan pilihan jawaban sebelum voting diaktifkan.') }}
            </p>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Voting') }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ __('Lengkapi data voting dan minimal dua pilihan jawaban.') }}
                    </p>
                </div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold mb-1">{{ __('Periksa kembali data voting.') }}</div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('voting.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="title" class="form-label fw-semibold">
                                {{ __('Judul Voting') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                class="form-control @error('title') is-invalid @enderror"
                                id="title"
                                name="title"
                                value="{{ old('title') }}"
                                maxlength="255"
                                placeholder="{{ __('Contoh: Persetujuan Program Kerja Semester Genap') }}"
                                required
                                autofocus
                            >
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">{{ __('Maksimal 255 karakter.') }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="question" class="form-label fw-semibold">
                                {{ __('Pertanyaan Voting') }} <span class="text-danger">*</span>
                            </label>
                            <textarea
                                class="form-control @error('question') is-invalid @enderror"
                                id="question"
                                name="question"
                                rows="5"
                                maxlength="5000"
                                placeholder="{{ __('Tulis pertanyaan yang akan diputuskan melalui voting...') }}"
                                required
                            >{{ old('question') }}</textarea>
                            @error('question')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">{{ __('Maksimal 5.000 karakter.') }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="discussion_id" class="form-label fw-semibold">
                                {{ __('Diskusi Terkait') }} <span class="text-secondary fw-normal">({{ __('opsional') }})</span>
                            </label>
                            <select
                                class="form-select @error('discussion_id') is-invalid @enderror"
                                id="discussion_id"
                                name="discussion_id"
                            >
                                <option value="">{{ __('Tidak terhubung ke diskusi') }}</option>
                                @foreach ($discussions as $discussion)
                                    <option
                                        value="{{ $discussion->id }}"
                                        @if ((string) old('discussion_id') === (string) $discussion->id) selected @endif
                                    >
                                        {{ $discussion->title }} — {{ $discussion->category }}
                                    </option>
                                @endforeach
                            </select>
                            @error('discussion_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                {{ __('Satu diskusi hanya dapat dihubungkan dengan satu voting. Daftar ini hanya memuat diskusi yang belum memiliki voting.') }}
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label for="starts_at" class="form-label fw-semibold">
                                    {{ __('Waktu Mulai') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="datetime-local"
                                    class="form-control @error('starts_at') is-invalid @enderror"
                                    id="starts_at"
                                    name="starts_at"
                                    value="{{ old('starts_at', $defaultStartsAt) }}"
                                    required
                                >
                                @error('starts_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="ends_at" class="form-label fw-semibold">
                                    {{ __('Waktu Selesai') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="datetime-local"
                                    class="form-control @error('ends_at') is-invalid @enderror"
                                    id="ends_at"
                                    name="ends_at"
                                    value="{{ old('ends_at', $defaultEndsAt) }}"
                                    required
                                >
                                @error('ends_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="border-top pt-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">{{ __('Pilihan Jawaban') }}</h3>
                                    <p class="small text-secondary mb-0">
                                        {{ __('Minimal 2 dan maksimal 10 pilihan. Nama pilihan tidak boleh sama.') }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    id="add-option"
                                    @if (count($optionRows) >= 10) disabled @endif
                                >
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                    {{ __('Tambah Pilihan') }}
                                </button>
                            </div>

                            <div id="voting-options" class="d-grid gap-3">
                                @foreach ($optionRows as $index => $option)
                                    @php
                                        $optionName = data_get($option, 'name');
                                        $optionDescription = data_get($option, 'description');
                                    @endphp

                                    <div class="border rounded-3 p-3 bg-light-subtle" data-option-row>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge text-bg-light border">
                                                {{ __('Pilihan') }} <span data-option-number>{{ $index + 1 }}</span>
                                            </span>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-12 col-lg-5">
                                                <label
                                                    for="options_{{ $index }}_name"
                                                    class="form-label small fw-semibold"
                                                >
                                                    {{ __('Nama Pilihan') }} <span class="text-danger">*</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    class="form-control @error('options.'.$index.'.name') is-invalid @enderror"
                                                    id="options_{{ $index }}_name"
                                                    name="options[{{ $index }}][name]"
                                                    value="{{ $optionName }}"
                                                    maxlength="255"
                                                    placeholder="{{ __('Contoh: Setuju') }}"
                                                    @if ($index < 2) required @endif
                                                >
                                                @error('options.'.$index.'.name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-12 col-lg-7">
                                                <label
                                                    for="options_{{ $index }}_description"
                                                    class="form-label small fw-semibold"
                                                >
                                                    {{ __('Deskripsi') }} <span class="text-secondary fw-normal">({{ __('opsional') }})</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    class="form-control @error('options.'.$index.'.description') is-invalid @enderror"
                                                    id="options_{{ $index }}_description"
                                                    name="options[{{ $index }}][description]"
                                                    value="{{ $optionDescription }}"
                                                    maxlength="1000"
                                                    placeholder="{{ __('Penjelasan singkat pilihan') }}"
                                                >
                                                @error('options.'.$index.'.description')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1" aria-hidden="true"></i>
                                {{ __('Buat Voting') }}
                            </button>
                            <a href="{{ route('voting.index') }}" class="btn btn-outline-secondary">{{ __('Batal') }}</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Kewenangan') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Pembuatan voting dibatasi sesuai jabatan.') }}</p>
                </div>

                <div class="card-body">
                    <p class="small text-secondary mb-0">
                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                        {{ __('Hanya Ketua dan Wakil Ketua dari kelompok Pengurus yang dapat membuat voting. Super User tidak memiliki kewenangan membuat voting.') }}
                    </p>
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Membuat Voting') }}</h2>
                </div>

                <div class="card-body">
                    <ol class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">{{ __('Gunakan judul dan pertanyaan yang jelas serta mudah dipahami.') }}</li>
                        <li class="mb-2">{{ __('Tentukan periode voting secara realistis.') }}</li>
                        <li class="mb-2">{{ __('Sediakan minimal dua pilihan jawaban yang berbeda.') }}</li>
                        <li>{{ __('Hubungkan ke diskusi terkait bila voting mendukung pembahasan forum.') }}</li>
                    </ol>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Status Awal') }}</h2>
                </div>

                <div class="card-body">
                    <span class="badge text-bg-success mb-2">{{ __('Aktif') }}</span>
                    <p class="small text-secondary mb-0">
                        {{ __('Voting baru disimpan dengan status aktif. Selama periode berlangsung, pengguna yang memiliki hak suara dapat memberikan satu suara.') }}
                    </p>
                </div>
            </section>
        </div>
    </div>

    <template id="voting-option-template">
        <div class="border rounded-3 p-3 bg-light-subtle" data-option-row>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge text-bg-light border">
                    {{ __('Pilihan') }} <span data-option-number></span>
                </span>
            </div>

            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <label for="options___INDEX___name" class="form-label small fw-semibold">
                        {{ __('Nama Pilihan') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        class="form-control"
                        id="options___INDEX___name"
                        name="options[__INDEX__][name]"
                        maxlength="255"
                        placeholder="{{ __('Contoh: Setuju') }}"
                    >
                </div>

                <div class="col-12 col-lg-7">
                    <label for="options___INDEX___description" class="form-label small fw-semibold">
                        {{ __('Deskripsi') }} <span class="text-secondary fw-normal">({{ __('opsional') }})</span>
                    </label>
                    <input
                        type="text"
                        class="form-control"
                        id="options___INDEX___description"
                        name="options[__INDEX__][description]"
                        maxlength="1000"
                        placeholder="{{ __('Penjelasan singkat pilihan') }}"
                    >
                </div>
            </div>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const optionsContainer = document.getElementById('voting-options');
            const optionTemplate = document.getElementById('voting-option-template');
            const addOptionButton = document.getElementById('add-option');
            const maxOptions = 10;
            let nextOptionIndex = {{ count($optionRows) }};

            const refreshOptions = function () {
                const rows = optionsContainer.querySelectorAll('[data-option-row]');

                rows.forEach(function (row, position) {
                    const number = row.querySelector('[data-option-number]');

                    if (number) {
                        number.textContent = position + 1;
                    }
                });

                if (addOptionButton) {
                    addOptionButton.disabled = rows.length >= maxOptions;
                }
            };

            if (addOptionButton && optionTemplate && optionsContainer) {
                addOptionButton.addEventListener('click', function () {
                    const rows = optionsContainer.querySelectorAll('[data-option-row]');

                    if (rows.length >= maxOptions) {
                        return;
                    }

                    const markup = optionTemplate.innerHTML.replaceAll('__INDEX__', String(nextOptionIndex));
                    optionsContainer.insertAdjacentHTML('beforeend', markup);

                    const newRow = optionsContainer.lastElementChild;
                    const newNameInput = newRow?.querySelector('input[name$="[name]"]');

                    if (newNameInput) {
                        newNameInput.focus();
                    }

                    nextOptionIndex += 1;
                    refreshOptions();
                });

                refreshOptions();
            }
        });
    </script>
@endsection
