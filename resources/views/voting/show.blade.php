@extends('layouts.app')

@section('title', e($voting->title).' — HIMASI Connect')

@section('content')
    @php
        if ($voting->isOpen()) {
            $statusLabel = __('Aktif');
            $statusClass = 'text-bg-success';
            $statusIcon = 'bi-broadcast';
        } elseif ($voting->isUpcoming()) {
            $statusLabel = __('Akan datang');
            $statusClass = 'text-bg-primary';
            $statusIcon = 'bi-hourglass-split';
        } else {
            $statusLabel = __('Selesai');
            $statusClass = 'text-bg-secondary';
            $statusIcon = 'bi-flag';
        }

        $userVoteOption = $userVoteOptionId !== null
            ? $voting->options->firstWhere('id', $userVoteOptionId)
            : null;

        $resultOptions = $results['options'] ?? collect();
        $totalVotes = $results['total_votes'] ?? 0;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('voting.index') }}">{{ __('Voting') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">
                {{ \Illuminate\Support\Str::limit($voting->title, 60) }}
            </li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge {{ $statusClass }}">
                            <i class="bi {{ $statusIcon }} me-1" aria-hidden="true"></i>
                            {{ $statusLabel }}
                        </span>

                        @if ($voting->discussion)
                            <x-badge tone="light" icon="bi-chat-dots" class="border">{{ __('Diskusi terkait') }}</x-badge>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-3">{{ $voting->title }}</h1>

                    <div class="small text-secondary d-flex flex-wrap gap-3">
                        <span>
                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                            {{ $voting->starts_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                            –
                            {{ $voting->ends_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                        <span>
                            <i class="bi bi-list-check me-1" aria-hidden="true"></i>
                            {{ __(':count pilihan jawaban', ['count' => $voting->options->count()]) }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('voting.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        {{ __('Kembali ke Voting') }}
                    </a>

                    @if ($canClose)
                        <x-confirm-modal
                            id="close-voting-{{ $voting->id }}"
                            action="{{ route('voting.close', $voting) }}"
                            method="PATCH"
                            title="{{ __('Tutup Voting') }}"
                            message="{{ __('Tutup voting ini sekarang? Hasil akhir akan tersedia sesuai izin pengguna.') }}"
                            confirm-label="{{ __('Tutup Voting') }}"
                            confirm-icon="bi-lock"
                            trigger-label="{{ __('Tutup Voting') }}"
                            trigger-icon="bi-lock"
                            trigger-class="btn btn-outline-danger"
                        />
                    @endif

                    @if (auth()->user()?->hasPermission('voting.create') && auth()->user()?->isKetuaOrWakilKetua())
                        <a href="{{ route('voting.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            {{ __('Buat Voting Baru') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <x-alert type="success" icon="bi-check-circle" role="status">{{ session('status') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="danger" role="alert">
            <div class="fw-semibold mb-1">{{ __('Periksa kembali pilihan Anda.') }}</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Pertanyaan Voting') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Baca pertanyaan dengan saksama sebelum memberikan suara.') }}</p>
                </div>

                <div class="card-body">
                    <div class="text-break">
                        {!! nl2br(e($voting->question)) !!}
                    </div>

                    @if ($voting->discussion && auth()->user()?->hasPermission('forum.view'))
                        <a
                            href="{{ route('forum.show', $voting->discussion) }}"
                            class="btn btn-sm btn-outline-primary mt-3"
                        >
                            <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>
                            {{ __('Lihat Diskusi Terkait') }}
                        </a>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Pilihan Jawaban') }}</h2>
                        <p class="small text-secondary mb-0">
                            {{ __('Setiap pengguna hanya dapat memberikan satu suara pada voting ini.') }}
                        </p>
                    </div>

                    @if ($hasVoted)
                        <span class="badge text-bg-success">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                            {{ __('Sudah memilih') }}
                        </span>
                    @endif
                </div>

                <div class="card-body">
                    @if ($canVote)
                        <form method="POST" action="{{ route('voting.vote', $voting) }}">
                            @csrf

                            <fieldset>
                                <legend class="form-label fw-semibold fs-6">
                                    {{ __('Pilih salah satu jawaban') }} <span class="text-danger">*</span>
                                </legend>

                                <div class="d-grid gap-2 mb-3">
                                    @foreach ($voting->options as $option)
                                        <div class="form-check border rounded-3 p-3 bg-light-subtle">
                                            <input
                                                class="form-check-input @error('voting_option_id') is-invalid @enderror"
                                                type="radio"
                                                name="voting_option_id"
                                                id="voting-option-{{ $option->id }}"
                                                value="{{ $option->id }}"
                                                @checked((string) old('voting_option_id') === (string) $option->id)
                                                required
                                            >
                                            <label
                                                class="form-check-label fw-semibold"
                                                for="voting-option-{{ $option->id }}"
                                            >
                                                {{ $option->name }}
                                            </label>

                                            @if ($option->description)
                                                <div class="small text-secondary mt-1">
                                                    {{ $option->description }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                @error('voting_option_id')
                                    <div class="text-danger small mb-2">{{ $message }}</div>
                                @enderror
                            </fieldset>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send-check me-1" aria-hidden="true"></i>
                                {{ __('Kirim Suara') }}
                            </button>
                        </form>
                    @else
                        @if ($hasVoted)
                            <div class="alert alert-success" role="status">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                {{ __('Anda sudah memberikan suara pada voting ini.') }}
                                @if ($userVoteOption)
                                    {{ __('Pilihan Anda:') }} <strong>{{ $userVoteOption->name }}</strong>.
                                @endif
                            </div>
                        @elseif ($voting->isUpcoming())
                            <div class="alert alert-info" role="note">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                {{ __('Voting belum dimulai. Pilihan suara dapat dikirim setelah :date WIB.', ['date' => $voting->starts_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i')]) }}
                            </div>
                        @elseif ($voting->isClosed())
                            <div class="alert alert-secondary" role="note">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Voting telah berakhir. Suara baru tidak dapat dikirim.') }}
                            </div>
                        @else
                            <div class="alert alert-warning" role="note">
                                <i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>
                                {{ __('Anda tidak memiliki hak suara pada voting ini.') }}
                            </div>
                        @endif

                        <div class="d-grid gap-2">
                            @foreach ($voting->options as $option)
                                <div class="d-flex gap-3 border rounded-3 p-3">
                                    <i
                                        class="bi {{ (int) $userVoteOptionId === $option->id ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' }}"
                                        aria-hidden="true"
                                    ></i>
                                    <div>
                                        <div class="fw-semibold">{{ $option->name }}</div>
                                        @if ($option->description)
                                            <div class="small text-secondary">{{ $option->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            @if ($canViewResults)
                <section class="card dashboard-card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h2 class="h5 mb-1">{{ __('Hasil Voting') }}</h2>
                            <p class="small text-secondary mb-0">
                                {{ $voting->isClosed() ? __('Rekap suara akhir setelah voting berakhir.') : __('Rekap suara sementara selama voting berlangsung.') }}
                            </p>
                        </div>

                        <span class="badge {{ $voting->isClosed() ? 'text-bg-secondary' : 'text-bg-warning' }}">
                            {{ $voting->isClosed() ? __('Hasil akhir') : __('Hasil sementara') }}
                        </span>
                    </div>

                    <div class="card-body">
                        <p class="small text-secondary">
                            {{ __('Total suara masuk:') }} <strong>{{ $totalVotes }}</strong>
                        </p>

                        @forelse ($resultOptions as $option)
                            @php
                                $optionVotes = (int) $option->votes_count;
                                $percentage = $totalVotes > 0
                                    ? (int) round(($optionVotes / $totalVotes) * 100)
                                    : 0;
                            @endphp

                            <div class="mb-3">
                                <div class="d-flex flex-wrap justify-content-between gap-2 small mb-1">
                                    <span class="fw-semibold">{{ $option->name }}</span>
                                    <span class="text-secondary">
                                        {{ __(':count suara · :percentage%', ['count' => $optionVotes, 'percentage' => $percentage]) }}
                                    </span>
                                </div>

                                <div
                                    class="progress"
                                    role="progressbar"
                                    aria-label="{{ __('Hasil :option', ['option' => $option->name]) }}"
                                    aria-valuenow="{{ $percentage }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                >
                                    <div class="progress-bar" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="small text-secondary mb-0">{{ __('Belum ada pilihan jawaban pada voting ini.') }}</p>
                        @endforelse

                        @if (! $voting->isClosed())
                            <p class="small text-secondary mb-0 mt-3">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                {{ __('Hasil sementara hanya dapat dilihat oleh pembuat voting (Ketua atau Wakil Ketua). Hasil akhir akan tersedia setelah voting berakhir atau ditutup.') }}
                            </p>
                        @endif
                    </div>
                </section>
            @else
                <section class="card dashboard-card">
                    <div class="card-body">
                        <h2 class="h5 mb-2">{{ __('Hasil Voting') }}</h2>

                        @if ($voting->isClosed())
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Hasil akhir hanya dapat dilihat oleh pengguna dengan izin melihat hasil voting.') }}
                            </p>
                        @elseif ($voting->isUpcoming())
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                {{ __('Hasil voting akan tersedia setelah voting dimulai.') }}
                            </p>
                        @else
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Hasil sementara hanya dapat dilihat oleh pembuat voting (Ketua atau Wakil Ketua).') }}
                            </p>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Voting') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Ringkasan pelaksanaan voting.') }}</p>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Dibuat oleh') }}</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->user?->name ?? __('Tidak tercatat') }}
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Mulai') }}</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->starts_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Selesai') }}</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->ends_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Pilihan') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $voting->options->count() }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Hasil') }}</dt>
                        <dd class="col-7 text-end">
                            @if ($canViewResults)
                                <span class="badge {{ $voting->isClosed() ? 'text-bg-secondary' : 'text-bg-warning' }}">
                                    {{ $voting->isClosed() ? __('Hasil akhir') : __('Hasil sementara') }}
                                </span>
                            @else
                                <span class="badge text-bg-light border">{{ __('Belum ditampilkan') }}</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-body">
                    <h2 class="h6 fw-semibold mb-3">{{ __('Partisipasi Anda') }}</h2>

                    @if ($hasVoted)
                        <span class="badge text-bg-success mb-2">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                            {{ __('Sudah memilih') }}
                        </span>
                        <p class="small text-secondary mb-0">
                            @if ($userVoteOption)
                                {{ __('Pilihan Anda:') }} <strong>{{ $userVoteOption->name }}</strong>.
                            @else
                                {{ __('Suara Anda sudah tersimpan.') }}
                            @endif
                        </p>
                    @elseif ($canVote)
                        <span class="badge text-bg-warning mb-2">
                            <i class="bi bi-circle me-1" aria-hidden="true"></i>
                            {{ __('Belum memilih') }}
                        </span>
                        <p class="small text-secondary mb-0">
                            {{ __('Anda dapat memberikan satu suara selama periode voting berlangsung.') }}
                        </p>
                    @elseif ($voting->isOpen())
                        <span class="badge text-bg-secondary mb-2">{{ __('Tidak memiliki hak suara') }}</span>
                        <p class="small text-secondary mb-0">
                            {{ __('Akun Anda dapat melihat informasi voting tanpa memberikan suara.') }}
                        </p>
                    @else
                        <span class="badge text-bg-light border mb-2">{{ __('Voting tidak berlangsung') }}</span>
                        <p class="small text-secondary mb-0">
                            {{ __('Partisipasi hanya dapat dilakukan selama periode voting berlangsung.') }}
                        </p>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Voting') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">{{ __('Baca pertanyaan dan deskripsi pilihan sebelum memilih.') }}</li>
                        <li class="mb-2">{{ __('Setiap pengguna hanya dapat memberikan satu suara.') }}</li>
                        <li class="mb-2">{{ __('Suara yang sudah dikirim tidak dapat diubah atau dihapus.') }}</li>
                        <li class="mb-2">{{ __('Hasil sementara hanya untuk pembuat voting (Ketua/Wakil Ketua).') }}</li>
                        <li>{{ __('Hasil akhir ditampilkan setelah voting berakhir sesuai izin pengguna.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
