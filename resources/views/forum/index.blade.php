@extends('layouts.app')

@section('title', 'Forum Diskusi — HIMASI Connect')

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Forum Diskusi</li>
        </ol>
    </nav>

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">Forum Diskusi</span>
                    <h1 class="h2 fw-bold mb-2">Forum Diskusi HIMASI</h1>
                    <p class="text-secondary mb-0">
                        Diskusikan ide, kegiatan, dan informasi organisasi bersama seluruh anggota HIMASI.
                    </p>
                </div>

                @if (auth()->user()?->hasPermission('forum.create'))
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('forum.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                            Buat Topik Baru
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('forum.index') }}" class="row g-3 align-items-end">
                        <div class="col-12 col-lg-5">
                            <label for="search" class="form-label small fw-semibold">Cari diskusi</label>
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
                                    placeholder="Cari judul atau deskripsi..."
                                >
                            </div>
                        </div>

                        <div class="col-6 col-lg-2">
                            <label for="category" class="form-label small fw-semibold">Kategori</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Semua</option>
                                @foreach ($categories as $categoryOption)
                                    <option value="{{ $categoryOption }}" @if ($category === $categoryOption) selected @endif>
                                        {{ $categoryOption }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-lg-2">
                            <label for="status" class="form-label small fw-semibold">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Semua</option>
                                <option value="open" @if ($status === 'open') selected @endif>Terbuka</option>
                                <option value="closed" @if ($status === 'closed') selected @endif>Ditutup</option>
                            </select>
                        </div>

                        <div class="col-12 col-lg-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                                Terapkan
                            </button>

                            @if ($search !== '' || $category !== null || $status !== null)
                                <a href="{{ route('forum.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Daftar Topik</h2>
                        <p class="small text-secondary mb-0">
                            @if ($discussions->total() > 0)
                                Menampilkan {{ $discussions->firstItem() }}–{{ $discussions->lastItem() }}
                                dari {{ $discussions->total() }} topik.
                            @else
                                Belum ada topik yang sesuai.
                            @endif
                        </p>
                    </div>

                    @if ($search !== '' || $category !== null || $status !== null)
                        <span class="badge rounded-pill text-bg-primary">Filter aktif</span>
                    @endif
                </div>

                <div class="list-group list-group-flush">
                    @forelse ($discussions as $discussion)
                        <article class="list-group-item p-3 p-lg-4">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge text-bg-light border">{{ $discussion->category }}</span>
                                <span class="badge {{ $discussion->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $discussion->isOpen() ? 'Terbuka' : 'Ditutup' }}
                                </span>
                            </div>

                            <h3 class="h6 fw-semibold mb-2">
                                <a href="{{ route('forum.show', $discussion) }}" class="text-decoration-none text-reset">
                                    {{ $discussion->title }}
                                </a>
                            </h3>

                            <p class="small text-secondary mb-3">
                                {{ \Illuminate\Support\Str::limit($discussion->description, 180) }}
                            </p>

                            <div class="d-flex flex-wrap gap-3 small text-secondary">
                                <span>
                                    <i class="bi bi-person me-1" aria-hidden="true"></i>
                                    {{ $discussion->user?->name ?? 'Pengguna' }}
                                </span>
                                <span>
                                    <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                    {{ $discussion->created_at->locale('id')->diffForHumans() }}
                                </span>
                                <span>
                                    <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>
                                    {{ $discussion->messages_count }} tanggapan
                                </span>
                            </div>
                        </article>
                    @empty
                        <div class="list-group-item text-center py-5">
                            <i class="bi bi-chat-square-text display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-1 mt-3">Tidak ada topik diskusi yang ditemukan.</p>
                            <p class="small text-secondary mb-0">
                                Coba ubah kata kunci atau filter yang digunakan.
                            </p>
                        </div>
                    @endforelse
                </div>

                @if ($discussions->hasPages())
                    <div class="card-footer bg-white border-top-0 pt-0">
                        {{ $discussions->links() }}
                    </div>
                @endif
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Topik Populer</h2>
                    <p class="small text-secondary mb-0">Berdasarkan tanggapan dalam 30 hari terakhir.</p>
                </div>

                @if ($popularDiscussions->isEmpty())
                    <div class="card-body text-center py-4">
                        <i class="bi bi-graph-up display-6 text-secondary" aria-hidden="true"></i>
                        <p class="small text-secondary mb-0 mt-2">
                            Belum ada topik populer dalam 30 hari terakhir.
                        </p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($popularDiscussions as $popularDiscussion)
                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex gap-3">
                                    <span class="avatar-initial flex-shrink-0">{{ $loop->iteration }}</span>

                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-semibold small text-break">
                                            <a href="{{ route('forum.show', $popularDiscussion) }}" class="text-decoration-none text-reset">
                                                {{ $popularDiscussion->title }}
                                            </a>
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            {{ $popularDiscussion->recent_messages_count }} tanggapan
                                            · {{ $popularDiscussion->user?->name ?? 'Pengguna' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Forum</h2>
                    <p class="small text-secondary mb-0">Jaga diskusi tetap nyaman dan bermanfaat.</p>
                </div>

                <div class="card-body">
                    <ol class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">Gunakan bahasa yang sopan dan menghargai pendapat anggota lain.</li>
                        <li class="mb-2">Pastikan topik relevan dengan kegiatan atau kebutuhan HIMASI.</li>
                        <li class="mb-2">Hindari membagikan data pribadi atau informasi yang bersifat rahasia.</li>
                        <li>Gunakan fitur pencarian sebelum membuka pembahasan baru.</li>
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection
