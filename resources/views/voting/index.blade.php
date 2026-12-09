@extends('layouts.app')

@section('title', __('Voting — HIMASI Connect'))

@section('content')
    @php
        $tabLinks = [
            'active' => [
                'label' => __('Voting Aktif'),
                'count' => $activeTabCount,
            ],
            'history' => [
                'label' => __('Riwayat Voting'),
                'count' => $historyTabCount,
            ],
        ];

        $hasFilter = $search !== '' || $status !== null || $participation !== null;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Voting') }}</li>
        </ol>
    </nav>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ __('Voting') }}</span>
                    <h1 class="h2 fw-bold mb-2">{{ __('Voting HIMASI') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Pantau voting yang sedang berlangsung dan telusuri riwayat keputusan organisasi HIMASI.') }}
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge {{ $canVote ? 'text-bg-success' : 'text-bg-secondary' }}">
                        <i class="bi {{ $canVote ? 'bi-check2-circle' : 'bi-eye' }} me-1" aria-hidden="true"></i>
                        {{ $canVote ? __('Hak suara aktif') : __('Akses pemantauan') }}
                    </span>
                    <p class="small text-secondary mb-0 mt-2">
                        {{ $canVote ? __('Anda dapat memberikan suara pada voting yang berlangsung.') : __('Anda dapat melihat informasi voting tanpa memberikan suara.') }}
                    </p>

                    @if ($canCreateVoting)
                        <a href="{{ route('voting.create') }}" class="btn btn-primary mt-3">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            {{ __('Buat Voting') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <ul class="nav nav-pills gap-2 mb-3">
        @foreach ($tabLinks as $tabKey => $tabLink)
            <li class="nav-item">
                <a
                    class="nav-link {{ $tab === $tabKey ? 'active' : '' }}"
                    href="{{ route('voting.index', array_filter([
                        'tab' => $tabKey,
                        'search' => $search,
                        'participation' => $participation,
                    ])) }}"
                    @if ($tab === $tabKey) aria-current="page" @endif
                >
                    {{ $tabLink['label'] }}
                    <span class="badge rounded-pill {{ $tab === $tabKey ? 'text-bg-light' : 'text-bg-secondary' }} ms-1">
                        {{ $tabLink['count'] }}
                    </span>
                </a>
            </li>
        @endforeach
    </ul>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('voting.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label small fw-semibold">{{ __('Cari voting') }}</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </span>
                        <input
                            type="search"
                            class="form-control"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="{{ __('Cari judul atau pertanyaan...') }}"
                        >
                    </div>
                </div>

                @if ($tab === 'active')
                    <div class="col-6 col-lg-2">
                        <label for="status" class="form-label small fw-semibold">{{ __('Status') }}</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">{{ __('Semua') }}</option>
                            <option value="open" @if ($status === 'open') selected @endif>{{ __('Berlangsung') }}</option>
                            <option value="upcoming" @if ($status === 'upcoming') selected @endif>{{ __('Akan datang') }}</option>
                        </select>
                    </div>
                @endif

                @if ($canVote)
                    <div class="col-6 col-lg-2">
                        <label for="participation" class="form-label small fw-semibold">{{ __('Partisipasi') }}</label>
                        <select class="form-select" id="participation" name="participation">
                            <option value="">{{ __('Semua') }}</option>
                            <option value="voted" @if ($participation === 'voted') selected @endif>{{ __('Sudah memilih') }}</option>
                            <option value="not_voted" @if ($participation === 'not_voted') selected @endif>{{ __('Belum memilih') }}</option>
                        </select>
                    </div>
                @endif

                <div class="col-12 col-lg d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        {{ __('Terapkan') }}
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('voting.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary">
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">
                            {{ $tab === 'history' ? __('Riwayat Voting') : __('Daftar Voting Aktif') }}
                        </h2>
                        <p class="small text-secondary mb-0">
                            @if ($votings->total() > 0)
                                {{ __('Menampilkan :from–:to dari :total voting.', ['from' => $votings->firstItem(), 'to' => $votings->lastItem(), 'total' => $votings->total()]) }}
                            @else
                                {{ __('Belum ada voting yang sesuai.') }}
                            @endif
                        </p>
                    </div>

                    @if ($hasFilter)
                        <span class="badge rounded-pill text-bg-primary">{{ __('Filter aktif') }}</span>
                    @endif
                </div>

                <div class="list-group list-group-flush">
                    @forelse ($votings as $voting)
                        @php
                            if ($voting->isOpen()) {
                                $votingStatusLabel = __('Aktif');
                                $votingStatusClass = 'text-bg-success';
                                $votingStatusIcon = 'bi-broadcast';
                            } elseif ($voting->isUpcoming()) {
                                $votingStatusLabel = __('Akan datang');
                                $votingStatusClass = 'text-bg-primary';
                                $votingStatusIcon = 'bi-hourglass-split';
                            } else {
                                $votingStatusLabel = __('Selesai');
                                $votingStatusClass = 'text-bg-secondary';
                                $votingStatusIcon = 'bi-flag';
                            }

                            $hasVoted = $voting->user_votes_count > 0;
                        @endphp

                        <article class="list-group-item p-3 p-lg-4">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge {{ $votingStatusClass }}">
                                    <i class="bi {{ $votingStatusIcon }} me-1" aria-hidden="true"></i>
                                    {{ $votingStatusLabel }}
                                </span>

                                @if ($canVote)
                                    <span class="badge {{ $hasVoted ? 'text-bg-success' : 'text-bg-warning' }}">
                                        <i class="bi {{ $hasVoted ? 'bi-check2-circle' : 'bi-circle' }} me-1" aria-hidden="true"></i>
                                        {{ $hasVoted ? __('Sudah memilih') : __('Belum memilih') }}
                                    </span>
                                @endif

                                @if ($voting->discussion)
                                    <span class="badge text-bg-light border">
                                        <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>
                                        {{ __('Diskusi terkait') }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="h6 fw-semibold mb-2">{{ $voting->title }}</h3>

                            <p class="small text-secondary mb-3">
                                {{ \Illuminate\Support\Str::limit($voting->question, 180) }}
                            </p>

                            <div class="d-flex flex-wrap gap-3 small text-secondary">
                                <span>
                                    <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                                    {{ $voting->starts_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                                    –
                                    {{ $voting->ends_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                                <span>
                                    <i class="bi bi-list-check me-1" aria-hidden="true"></i>
                                    {{ __(':count pilihan jawaban', ['count' => $voting->options_count]) }}
                                </span>
                                @if ($voting->discussion && auth()->user()?->hasPermission('forum.view'))
                                    <a
                                        href="{{ route('forum.show', $voting->discussion) }}"
                                        class="text-decoration-none"
                                    >
                                        <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>
                                        {{ __('Lihat diskusi') }}
                                    </a>
                                @endif
                            </div>

                            @if ($voting->isUpcoming())
                                <p class="small text-primary mt-2 mb-0">
                                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                    {{ __('Dimulai :time.', ['time' => $voting->starts_at->locale(app()->getLocale())->diffForHumans()]) }}
                                </p>
                            @elseif ($voting->isOpen())
                                <p class="small text-success mt-2 mb-0">
                                    <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                    {{ __('Berakhir :time.', ['time' => $voting->ends_at->locale(app()->getLocale())->diffForHumans()]) }}
                                </p>
                            @else
                                <p class="small text-secondary mt-2 mb-0">
                                    <i class="bi bi-flag me-1" aria-hidden="true"></i>
                                    {{ __('Selesai pada :date WIB.', ['date' => $voting->ends_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i')]) }}
                                </p>
                            @endif

                            <div class="mt-3">
                                <a href="{{ route('voting.show', $voting) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>
                                    {{ $voting->isOpen() && $canVote && ! $hasVoted ? __('Beri Suara') : __('Lihat Detail') }}
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="list-group-item text-center py-5">
                            <i class="bi bi-check2-square display-6 text-secondary" aria-hidden="true"></i>

                            @if ($hasFilter)
                                <p class="text-secondary mb-1 mt-3">{{ __('Tidak ada voting yang sesuai filter.') }}</p>
                                <a href="{{ route('voting.index', ['tab' => $tab]) }}" class="small text-decoration-none">
                                    {{ __('Reset filter') }}
                                </a>
                            @elseif ($tab === 'history')
                                <p class="text-secondary mb-1 mt-3">{{ __('Belum ada riwayat voting.') }}</p>
                                <p class="small text-secondary mb-0">
                                    {{ __('Voting yang telah selesai akan ditampilkan di sini.') }}
                                </p>
                            @else
                                <p class="text-secondary mb-1 mt-3">{{ __('Belum ada voting aktif.') }}</p>
                                <p class="small text-secondary mb-0">
                                    {{ __('Voting yang sedang berlangsung atau akan datang akan ditampilkan di sini.') }}
                                </p>
                            @endif
                        </div>
                    @endforelse
                </div>

                @if ($votings->hasPages())
                    <div class="card-footer bg-white">
                        {{ $votings->links() }}
                    </div>
                @endif
            </section>
        </div>

        <aside class="col-12 col-xl-4">
            @if ($canVote)
                <section class="card dashboard-card mb-4">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold mb-3">{{ __('Status Partisipasi Anda') }}</h2>

                        <div class="d-flex align-items-end justify-content-between gap-3 mb-2">
                            <div>
                                <span class="fs-3 fw-bold">{{ $votedCount }}/{{ $activeCount }}</span>
                                <span class="small text-secondary">{{ __('voting aktif') }}</span>
                            </div>
                            <span class="badge text-bg-light border">{{ $participationPercentage }}%</span>
                        </div>

                        <div
                            class="progress mb-3"
                            role="progressbar"
                            aria-label="{{ __('Partisipasi voting aktif') }}"
                            aria-valuenow="{{ $participationPercentage }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                            <div class="progress-bar" style="width: {{ $participationPercentage }}%"></div>
                        </div>

                        <p class="small text-secondary mb-0">
                            {{ __('Anda telah memberikan suara pada :voted dari :total voting yang sedang berlangsung.', ['voted' => $votedCount, 'total' => $activeCount]) }}
                        </p>
                    </div>
                </section>
            @else
                <section class="card dashboard-card mb-4">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold mb-3">{{ __('Status Partisipasi') }}</h2>
                        <p class="small text-secondary mb-0">
                            <i class="bi bi-eye me-1" aria-hidden="true"></i>
                            {{ __('Akun Anda tidak memiliki hak memberikan suara, tetapi tetap dapat memantau informasi dan hasil voting sesuai kewenangan.') }}
                        </p>
                    </div>
                </section>
            @endif

            <section class="card dashboard-card mb-4">
                <div class="card-body">
                    <h2 class="h6 fw-semibold mb-3">{{ __('Hasil Voting') }}</h2>

                    @if ($canSeeResults)
                        <p class="small text-secondary mb-0">
                            <i class="bi bi-bar-chart me-1" aria-hidden="true"></i>
                            {{ __('Anda berwenang melihat hasil voting sesuai ketentuan dan waktu publikasi yang berlaku.') }}
                        </p>
                    @else
                        <p class="small text-secondary mb-0">
                            <i class="bi bi-lock me-1" aria-hidden="true"></i>
                            {{ __('Hasil voting hanya ditampilkan kepada pengguna yang memiliki kewenangan.') }}
                        </p>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-body">
                    <h2 class="h6 fw-semibold mb-3">{{ __('Panduan Voting') }}</h2>

                    <ul class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">{{ __('Setiap pengguna hanya dapat memberikan satu suara pada setiap voting.') }}</li>
                        <li class="mb-2">{{ __('Suara hanya dapat diberikan selama periode voting berlangsung.') }}</li>
                        <li class="mb-2">{{ __('Pembina dapat melihat hasil dan memberikan arahan tanpa memberikan suara.') }}</li>
                        <li>{{ __('Hasil voting ditampilkan sesuai kewenangan dan waktu publikasi.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
