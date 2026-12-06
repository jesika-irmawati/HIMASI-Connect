@extends('layouts.app')

@section('title', 'Manajemen Pengguna dan Hak Akses — HIMASI Connect')

@section('content')
    @php
        $hasFilter = $search !== ''
            || $roleId !== null
            || $position !== null
            || $status !== null;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page">Manajemen Pengguna dan Hak Akses</li>
        </ol>
    </nav>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            {{ session('error') }}
        </div>
    @endif

    <section class="card dashboard-hero mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
                <div>
                    <span class="badge rounded-pill text-bg-light border mb-3">Pengguna &amp; Hak Akses</span>
                    <h1 class="h2 fw-bold mb-2">Manajemen Pengguna dan Hak Akses</h1>
                    <p class="text-secondary mb-0">
                        Kelola akun, peran, jabatan, dan status akses pengguna HIMASI Connect.
                    </p>
                </div>

                <div class="text-lg-end">
                    <span class="badge text-bg-light border">
                        <i class="bi bi-people me-1" aria-hidden="true"></i>
                        {{ $users->total() }} pengguna
                    </span>

                    @can('create', App\Models\User::class)
                        <a href="{{ route('admin.users.create') }}" class="btn btn-primary mt-3">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                            Tambah Pengguna
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Statistik pengguna">
        @foreach ($stats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="card dashboard-stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="small text-secondary mb-1">{{ $stat['label'] }}</div>
                                <div class="display-6 fw-bold lh-1 mb-2">{{ $stat['value'] }}</div>
                                <div class="small text-secondary">{{ $stat['hint'] }}</div>
                            </div>

                            <span class="stat-icon text-bg-{{ $stat['tone'] }}">
                                <i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </section>

    <section class="card dashboard-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end" role="search">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari pengguna</label>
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
                            placeholder="Cari nama, email, NIM, no. HP, atau prodi..."
                        >
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="role" class="form-label small fw-semibold">Peran</label>
                    <select class="form-select" id="role" name="role">
                        <option value="">Semua peran</option>
                        @foreach ($roles as $roleOption)
                            <option
                                value="{{ $roleOption->id }}"
                                @if ((string) $roleId === (string) $roleOption->id) selected @endif
                            >
                                {{ $roleOption->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="position" class="form-label small fw-semibold">Jabatan</label>
                    <select class="form-select" id="position" name="position">
                        <option value="">Semua jabatan</option>
                        @foreach ($positions as $positionOption)
                            <option value="{{ $positionOption }}" @if ($position === $positionOption) selected @endif>
                                {{ $positionOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $statusValue => $statusLabel)
                            <option value="{{ $statusValue }}" @if ($status === $statusValue) selected @endif>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i>
                        Terapkan
                    </button>

                    @if ($hasFilter)
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h5 mb-1">Daftar Pengguna</h2>
                        <p class="small text-secondary mb-0">
                            @if ($hasFilter)
                                Menampilkan hasil pencarian dan filter yang dipilih.
                            @else
                                Seluruh akun yang terdaftar di HIMASI Connect.
                            @endif
                        </p>
                    </div>

                    @if ($users->count() > 0)
                        <span class="badge rounded-pill text-bg-light border">
                            {{ $users->firstItem() }}–{{ $users->lastItem() }}
                            dari {{ $users->total() }}
                        </span>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Pengguna</th>
                                <th scope="col">Peran &amp; Jabatan</th>
                                <th scope="col">Status</th>
                                <th scope="col">Terakhir Masuk</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $managedUser)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="avatar-initial" aria-hidden="true">
                                                {{ mb_substr($managedUser->name, 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold">{{ $managedUser->name }}</div>
                                                <div class="small text-secondary text-break">{{ $managedUser->email }}</div>
                                                @if ($managedUser->nim)
                                                    <div class="small text-secondary">NIM {{ $managedUser->nim }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-light border">
                                            {{ $managedUser->role?->name ?? 'Tanpa Peran' }}
                                        </span>

                                        @if ($managedUser->position)
                                            <div class="small text-secondary mt-1">{{ $managedUser->position }}</div>
                                        @else
                                            <div class="small text-secondary mt-1">Tanpa jabatan</div>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($managedUser->is_active)
                                            <span class="badge text-bg-success">
                                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge text-bg-secondary">
                                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="small text-secondary">
                                        {{ $managedUser->last_login_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Belum pernah' }}
                                    </td>

                                    <td class="text-end">
                                        <div class="d-flex flex-wrap justify-content-end gap-2">
                                            <a
                                                href="{{ route('admin.users.show', $managedUser) }}"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                                Detail
                                            </a>

                                            @can('update', $managedUser)
                                                <a
                                                    href="{{ route('admin.users.edit', $managedUser) }}"
                                                    class="btn btn-sm btn-outline-secondary"
                                                >
                                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                                    Edit
                                                </a>
                                            @endcan

                                            @can('toggleActive', $managedUser)
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.users.toggle-active', $managedUser) }}"
                                                    onsubmit="return confirm('{{ $managedUser->is_active ? 'Nonaktifkan akun ini? Pengguna tidak akan dapat masuk sampai akun diaktifkan kembali.' : 'Aktifkan akun ini kembali?' }}')"
                                                >
                                                    @csrf
                                                    @method('PATCH')

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm {{ $managedUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    >
                                                        <i class="bi {{ $managedUser->is_active ? 'bi-person-dash' : 'bi-person-check' }} me-1" aria-hidden="true"></i>
                                                        {{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan

                                            @can('resetPassword', $managedUser)
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.users.reset-password', $managedUser) }}"
                                                    onsubmit="return confirm('Kirim tautan reset password ke {{ $managedUser->email }}?')"
                                                >
                                                    @csrf

                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                        <i class="bi bi-key me-1" aria-hidden="true"></i>
                                                        Reset Password
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="text-center py-5">
                                            <i class="bi bi-people display-5 text-secondary" aria-hidden="true"></i>
                                            <h2 class="h5 mt-3">Belum ada pengguna</h2>
                                            <p class="text-secondary mb-3">
                                                {{ $hasFilter ? 'Tidak ada pengguna yang cocok dengan pencarian atau filter.' : 'Belum ada akun pengguna yang tersimpan.' }}
                                            </p>

                                            @if ($hasFilter)
                                                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                                    Tampilkan semua pengguna
                                                </a>
                                            @else
                                                @can('create', App\Models\User::class)
                                                    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                                                        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                                                        Tambah Pengguna
                                                    </a>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="card-body border-top">
                        {{ $users->links() }}
                    </div>
                @endif
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <h2 class="h5 mb-1">Ringkasan Peran</h2>
                        <p class="small text-secondary mb-0">Jumlah pengguna dan izin per peran.</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $roleSummary->count() }}</span>
                </div>

                <div class="card-body">
                    @forelse ($roleSummary as $role)
                        <a
                            href="{{ route('admin.users.index', ['role' => $role->id]) }}"
                            class="d-block text-decoration-none text-body {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}"
                        >
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-semibold">
                                    <i class="bi bi-shield-check me-1 text-secondary" aria-hidden="true"></i>
                                    {{ $role->name }}
                                </span>
                                <span class="badge text-bg-light border">{{ $role->users_count }} pengguna</span>
                            </div>
                            <div class="small text-secondary mt-1">
                                {{ $role->permissions_count }} izin akses
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4">
                            <i class="bi bi-shield-x display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">Belum ada peran.</p>
                        </div>
                    @endforelse

                    @if ($usersWithoutRole > 0)
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center gap-2 small">
                                <span class="text-secondary">Tanpa peran</span>
                                <span class="badge text-bg-light border">{{ $usersWithoutRole }} pengguna</span>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Pengelolaan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Gunakan pencarian dan filter untuk menemukan akun tertentu.</li>
                        <li class="mb-2">Peran menentukan hak akses pengguna di seluruh fitur.</li>
                        <li class="mb-2">Jabatan diisi untuk pengguna yang memiliki posisi organisasi, terutama Pengurus.</li>
                        <li class="mb-2">Akun nonaktif tidak dapat masuk sampai diaktifkan kembali.</li>
                        <li>Reset password mengirim tautan ke email pengguna, bukan menetapkan password baru secara langsung.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
