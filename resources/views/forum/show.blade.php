@extends('layouts.app')

@section('title', e($discussion->title).' — HIMASI Connect')

@section('content')
    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge text-bg-light border">{{ $discussion->category }}</span>
                        <span class="badge {{ $discussion->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $discussion->isOpen() ? __('Terbuka') : __('Ditutup') }}
                        </span>
                    </div>

                    <h1 class="h2 fw-bold mb-3 text-break">{{ $discussion->title }}</h1>

                    <div class="small text-secondary d-flex flex-wrap align-items-center gap-3">
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="avatar-initial" aria-hidden="true">
                                {{ mb_substr($discussion->user?->name ?? 'H', 0, 1) }}
                            </span>
                            {{ $discussion->user?->name ?? __('Pengguna') }}
                        </span>
                        <span>
                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                            {{ $discussion->created_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }} WIB
                        </span>
                        <span>
                            <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>
                            {{ __(':count tanggapan', ['count' => $discussion->messages_count]) }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                @if (request()->query('return_to') === 'voting_detail')
    <a href="{{ url()->previous() }}" class="btn fw-bold forum-back-button">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
        {{ __('Kembali') }}
    </a>
@elseif (request()->query('return_to') === 'voting')
    <a href="{{ route('voting.index') }}" class="btn fw-bold forum-back-button">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
        {{ __('Kembali') }}
    </a>
@else
    <a href="{{ route('voting.index') }}" class="btn fw-bold forum-back-button">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
        {{ __('Kembali') }}
    </a>
@endif
                    @can('close', $discussion)
                        <x-confirm-modal
                            id="close-discussion-{{ $discussion->id }}"
                            :action="route('forum.close', $discussion)"
                            method="PATCH"
                            :title="__('Tutup Topik')"
                            :message="__('Tutup topik ini sekarang?')"
                            :confirm-label="__('Tutup Topik')"
                            confirm-icon="bi-lock"
                            :trigger-label="__('Tutup Topik')"
                            trigger-icon="bi-lock"
                            trigger-class="btn btn-outline-danger"
                        />
                    @endcan

                    @if (
    ! in_array(request()->query('return_to'), ['voting', 'voting_detail'], true)
    && auth()->user()?->hasPermission('forum.create')

)   
 <a href="{{ route('forum.create') }}" class="btn btn-himasi-pink forum-create-button">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
        {{ __('Buat Topik Baru') }}
    </a>
@endif
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <x-alert type="success" icon="bi-check-circle">{{ session('status') }}</x-alert>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Deskripsi Topik') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Penjelasan awal dari pembuat topik.') }}</p>
                </div>

                <div class="card-body">
                    <div class="text-break">
                        {!! nl2br(e($discussion->description)) !!}
                    </div>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Tanggapan') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Diskusi antaranggota pada topik ini.') }}</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">
                        {{ __(':count tanggapan', ['count' => $discussion->messages_count]) }}
                    </span>
                </div>

                <div class="list-group list-group-flush">
                    @forelse ($discussion->messages as $message)
                        <article class="list-group-item p-3 p-lg-4">
                            <div class="d-flex gap-3">
                                <span class="avatar-initial flex-shrink-0">
                                    {{ mb_substr($message->user?->name ?? 'H', 0, 1) }}
                                </span>

                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="d-flex flex-wrap justify-content-between gap-2">
                                        <div>
                                            <span class="fw-semibold small">
                                                {{ $message->user?->name ?? __('Pengguna') }}
                                            </span>
                                            <span class="small text-secondary">
                                                · {{ __('Tanggapan #:number', ['number' => $loop->iteration]) }}
                                            </span>
                                        </div>
                                        <span class="small text-secondary">
                                            {{ $message->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                                        </span>
                                    </div>

                                    <div class="mt-2 text-break">
                                        {!! nl2br(e($message->body)) !!}
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="list-group-item">
                            <x-empty-state icon="bi-chat-square-text" class="py-5">
                                <p class="text-secondary mb-1 mt-3">{{ __('Belum ada tanggapan pada topik ini.') }}</p>
                                <p class="small text-secondary mb-0">
                                    {{ __('Tanggapan dari anggota lain akan ditampilkan di sini.') }}
                                </p>
                            </x-empty-state>
                        </div>
                    @endforelse
                </div>

                <div class="card-body border-top">
                    @if ($discussion->isOpen())
                        @can('reply', $discussion)
                            <form method="POST" action="{{ route('forum.messages.store', $discussion) }}">
                                @csrf

                                @if ($errors->any())
                                    <x-alert type="danger" icon="bi-exclamation-triangle">
                                        {{ __('Periksa kembali tanggapan Anda.') }}
                                    </x-alert>
                                @endif

                                <div class="mb-3">
                                    <label for="body" class="form-label fw-semibold">
                                        {{ __('Tanggapan') }} <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        class="form-control @error('body') is-invalid @enderror"
                                        id="body"
                                        name="body"
                                        rows="4"
                                        maxlength="5000"
                                        placeholder="{{ __('Tulis tanggapan Anda...') }}"
                                        required
                                    >{{ old('body') }}</textarea>
                                    @error('body')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">{{ __('Maksimal 5.000 karakter.') }}</div>
                                </div>

                                <button type="submit" class="btn btn-primary forum-reply-button">
                                    <i class="bi bi-send me-1" aria-hidden="true"></i>
                                    {{ __('Kirim Tanggapan') }}
                                </button>
                            </form>
                        @else
                            <x-alert type="light" icon="bi-info-circle" class="small mb-0">
                                {{ __('Anda tidak memiliki izin untuk menanggapi topik ini.') }}
                            </x-alert>
                        @endcan
                    @else
                        <x-alert type="secondary" icon="bi-lock" class="small mb-0">
                            {{ __('Topik ini telah ditutup.') }}
                        </x-alert>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Topik') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Ringkasan data diskusi.') }}</p>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary fw-normal">{{ __('Kategori') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $discussion->category }}</dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Status') }}</dt>
                        <dd class="col-7 text-end">
                            <span class="badge {{ $discussion->isOpen() ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $discussion->isOpen() ? __('Terbuka') : __('Ditutup') }}
                            </span>
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Pembuat') }}</dt>
                        <dd class="col-7 text-end fw-semibold">
                            {{ $discussion->user?->name ?? __('Pengguna') }}
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Dibuat') }}</dt>
                        <dd class="col-7 text-end">
                            {{ $discussion->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                        </dd>

                        <dt class="col-5 text-secondary fw-normal">{{ __('Tanggapan') }}</dt>
                        <dd class="col-7 text-end fw-semibold">{{ $discussion->messages_count }}</dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Diskusi') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Jaga pembahasan tetap sopan dan produktif.') }}</p>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary ps-3 mb-0">
                        <li class="mb-2">{{ __('Baca deskripsi dan tanggapan sebelum ikut membahas.') }}</li>
                        <li class="mb-2">{{ __('Sampaikan pendapat secara jelas dan menghargai perbedaan.') }}</li>
                        <li class="mb-2">{{ __('Hindari membagikan data pribadi atau informasi rahasia.') }}</li>
                        <li>{{ __('Gunakan topik baru untuk pembahasan yang berbeda.') }}</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
@endsection
