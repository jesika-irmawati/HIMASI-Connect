@extends('layouts.app')

@section('title', e($voting->title).' — HIMASI Connect')

@section('content')
    @php
        if ($voting->isOpen()) {
            $statusLabel = 'Aktif';
            $statusClass = 'text-bg-success';
            $statusIcon = 'bi-broadcast';
        } elseif ($voting->isUpcoming()) {
            $statusLabel = 'Akan datang';
            $statusClass = 'text-bg-primary';
            $statusIcon = 'bi-hourglass-split';
        } else {
            $statusLabel = 'Selesai';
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
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('voting.index') }}">Voting</a></li>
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
                            <span class="badge text-bg-light border">
                                <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>
                                Diskusi terkait
                            </span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-3">{{ $voting->title }}</h1>

                    <div class="small text-secondary d-flex flex-wrap gap-3">
                        <span>
                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                            {{ $voting->starts_at->locale('id')->translatedFormat('d M Y, H:i') }}
                            –
                            {{ $voting->ends_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                        <span>
                            <i class="bi bi-list-check me-1" aria-hidden="true"></i>
                            {{ $voting->options->count() }} pilihan jawaban
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('voting.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Kembali ke Voting
                    </a>

                    @if ($canClose)
                        <form method="POST" action="{{ route('voting.close', $voting) }}">
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="btn btn-outline-danger"
                                onclick="return confirm('Tutup voting ini sekarang? Hasil akhir akan tersedia sesuai izin pengguna.')"
                            >
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Tutup Voting
                            </button>
                        </form>
                    @endif

                    @if (auth()->user()?->hasPermission('voting.create') && auth()->user()?->isKetuaOrWakilKetua())
                        <a href="{{ route('voting.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            Buat Voting Baru
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Periksa kembali pilihan Anda.</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Pertanyaan Voting</h2>
                    <p class="small text-secondary mb-0">Baca pertanyaan dengan saksama sebelum memberikan suara.</p>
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
                            Lihat Diskusi Terkait
                        </a>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Pilihan Jawaban</h2>
                        <p class="small text-secondary mb-0">
                            Setiap pengguna hanya dapat memberikan satu suara pada voting ini.
                        </p>
                    </div>

                    @if ($hasVoted)
                        <span class="badge text-bg-success">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                            Sudah memilih
                        </span>
                    @endif
                </div>

                <div class="card-body">
                    @if ($canVote)
                        <form method="POST" action="{{ route('voting.vote', $voting) }}">
                            @csrf

                            <fieldset>
                                <legend class="form-label fw-semibold fs-6">
                                    Pilih salah satu jawaban <span class="text-danger">*</span>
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
                                Kirim Suara
                            </button>
                        </form>
                    @else
                        @if ($hasVoted)
                            <div class="alert alert-success" role="status">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                Anda sudah memberikan suara pada voting ini.
                                @if ($userVoteOption)
                                    Pilihan Anda: <strong>{{ $userVoteOption->name }}</strong>.
                                @endif
                            </div>
                        @elseif ($voting->isUpcoming())
                            <div class="alert alert-info" role="note">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                Voting belum dimulai. Pilihan suara dapat dikirim setelah
                                {{ $voting->starts_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB.
                            </div>
                        @elseif ($voting->isClosed())
                            <div class="alert alert-secondary" role="note">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Voting telah berakhir. Suara baru tidak dapat dikirim.
                            </div>
                        @else
                            <div class="alert alert-warning" role="note">
                                <i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>
                                Anda tidak memiliki hak suara pada voting ini.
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
                            <h2 class="h5 mb-1">Hasil Voting</h2>
                            <p class="small text-secondary mb-0">
                                {{ $voting->isClosed() ? 'Rekap suara akhir setelah voting berakhir.' : 'Rekap suara sementara selama voting berlangsung.' }}
                            </p>
                        </div>

                        <span class="badge {{ $voting->isClosed() ? 'text-bg-secondary' : 'text-bg-warning' }}">
                            {{ $voting->isClosed() ? 'Hasil akhir' : 'Hasil sementara' }}
                        </span>
                    </div>

                    <div class="card-body">
                        <p class="small text-secondary">
                            Total suara masuk: <strong>{{ $totalVotes }}</strong>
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
                                        {{ $optionVotes }} suara · {{ $percentage }}%
                                    </span>
                                </div>

                                <div
                                    class="progress"
                                    role="progressbar"
                                    aria-label="Hasil {{ $option->name }}"
                                    aria-valuenow="{{ $percentage }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                >
                                    <div class="progress-bar" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="small text-secondary mb-0">Belum ada pilihan jawaban pada voting ini.</p>
                        @endforelse

                        @if (! $voting->isClosed())
                            <p class="small text-secondary mb-0 mt-3">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Hasil sementara hanya dapat dilihat oleh pembuat voting (Ketua atau Wakil Ketua). Hasil akhir akan
                                tersedia setelah voting berakhir atau ditutup.
                            </p>
                        @endif
                    </div>
                </section>
            @else
                <section class="card dashboard-card">
                    <div class="card-body">
                        <h2 class="h5 mb-2">Hasil Voting</h2>

                        @if ($voting->isClosed())
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Hasil akhir hanya dapat dilihat oleh pengguna dengan izin melihat hasil voting.
                            </p>
                        @elseif ($voting->isUpcoming())
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                Hasil voting akan tersedia setelah voting dimulai.
                            </p>
                        @else
                            <p class="small text-secondary mb-0">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Hasil sementara hanya dapat dilihat oleh pembuat voting (Ketua atau Wakil Ketua).
                            </p>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Voting</h2>
                    <p class="small text-secondary mb-0">Ringkasan pelaksanaan voting.</p>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">Status</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Dibuat oleh</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->user?->name ?? 'Tidak tercatat' }}
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Mulai</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->starts_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Selesai</dt>
                        <dd class="col-7 text-end">
                            {{ $voting->ends_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">Pilihan</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $voting->options->count() }}</dd>

                        <dt class="col-5 text-secondary fw-normal">Hasil</dt>
                        <dd class="col-7 text-end">
                            @if ($canViewResults)
                                <span class="badge {{ $voting->isClosed() ? 'text-bg-secondary' : 'text-bg-warning' }}">
                                    {{ $voting->isClosed() ? 'Hasil akhir' : 'Hasil sementara' }}
                                </span>
                            @else
                                <span class="badge text-bg-light border">Belum ditampilkan</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-body">
                    <h2 class="h6 fw-semibold mb-3">Partisipasi Anda</h2>

                    @if ($hasVoted)
                        <span class="badge text-bg-success mb-2">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                            Sudah memilih
                        </span>
                        <p class="small text-secondary mb-0">
                            @if ($userVoteOption)
                                Pilihan Anda: <strong>{{ $userVoteOption->name }}</strong>.
                            @else
                                Suara Anda sudah tersimpan.
                            @endif
                        </p>
                    @elseif ($canVote)
                        <span class="badge text-bg-warning mb-2">
                            <i class="bi bi-circle me-1" aria-hidden="true"></i>
                            Belum memilih
                        </span>
                        <p class="small text-secondary mb-0">
                            Anda dapat memberikan satu suara selama periode voting berlangsung.
                        </p>
                    @elseif ($voting->isOpen())
                        <span class="badge text-bg-secondary mb-2">Tidak memiliki hak suara</span>
                        <p class="small text-secondary mb-0">
                            Akun Anda dapat melihat informasi voting tanpa memberikan suara.
                        </p>
                    @else
                        <span class="badge text-bg-light border mb-2">Voting tidak berlangsung</span>
                        <p class="small text-secondary mb-0">
                            Partisipasi hanya dapat dilakukan selama periode voting berlangsung.
                        </p>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Voting</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">Baca pertanyaan dan deskripsi pilihan sebelum memilih.</li>
                        <li class="mb-2">Setiap pengguna hanya dapat memberikan satu suara.</li>
                        <li class="mb-2">Suara yang sudah dikirim tidak dapat diubah atau dihapus.</li>
                        <li class="mb-2">Hasil sementara hanya untuk pembuat voting (Ketua/Wakil Ketua).</li>
                        <li>Hasil akhir ditampilkan setelah voting berakhir sesuai izin pengguna.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
