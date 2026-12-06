@extends('layouts.app')

@section('title', $role->name.' — Peran & Hak Akses — HIMASI Connect')

@section('content')
    @php
        $isSystem = $role->isSystem();
        $isSuperUserRole = $role->name === 'Super User';
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">Manajemen Pengguna dan Hak Akses</a>
                </li>
            @endcan

            <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Peran &amp; Hak Akses</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $role->name }}</li>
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
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill text-bg-light border">Peran &amp; Hak Akses</span>

                        @if ($isSystem)
                            <span class="badge text-bg-info">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Peran Sistem
                            </span>
                        @else
                            <span class="badge text-bg-light border">Peran Kustom</span>
                        @endif

                        @if ($isSuperUserRole)
                            <span class="badge text-bg-warning">
                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                Hak Akses Dikunci
                            </span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $role->name }}</h1>
                    <p class="text-secondary mb-0">
                        {{ $role->description ?: 'Belum ada deskripsi untuk peran ini.' }}
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        Kembali
                    </a>

                    @can('update', $role)
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            Edit
                        </a>
                    @endcan

                    @can('assignPermission', $role)
                        <a href="{{ route('admin.roles.permissions.edit', $role) }}" class="btn btn-outline-primary">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                            Atur Hak Akses
                        </a>
                    @endcan

                    @can('delete', $role)
                        <form
                            method="POST"
                            action="{{ route('admin.roles.destroy', $role) }}"
                            onsubmit="return confirm('Hapus peran {{ $role->name }}? Tindakan ini tidak dapat dibatalkan.')"
                        >
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>
                                Hapus Peran
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Informasi Peran</h2>
                    <p class="small text-secondary mb-0">Data utama dan status perlindungan peran.</p>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Nama Peran</div>
                            <div class="fw-semibold">{{ $role->name }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Tipe Peran</div>
                            <div class="fw-semibold">{{ $isSystem ? 'Sistem' : 'Kustom' }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Jumlah Pengguna</div>
                            <div class="fw-semibold">{{ $usersCount }} pengguna</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Jumlah Hak Akses</div>
                            <div class="fw-semibold">{{ $permissionCount }} izin</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Dibuat</div>
                            <div class="fw-semibold">
                                {{ $role->created_at?->locale('id')->translatedFormat('l, d F Y, H:i') ?? 'Tidak diketahui' }}
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">Terakhir Diperbarui</div>
                            <div class="fw-semibold">
                                {{ $role->updated_at?->locale('id')->translatedFormat('l, d F Y, H:i') ?? 'Tidak diketahui' }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="small text-secondary mb-1">Deskripsi</div>
                        <div class="text-break">
                            {{ $role->description ?: 'Belum ada deskripsi untuk peran ini.' }}
                        </div>
                    </div>

                    @if ($isSuperUserRole)
                        <div class="alert alert-warning mt-4 mb-0" role="note">
                            <div class="fw-semibold">
                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                Peran Super User dilindungi
                            </div>
                            <div class="small mt-1">
                                Nama dan hak akses Super User tidak dapat diubah agar akses administrasi tetap tersedia.
                            </div>
                        </div>
                    @elseif ($isSystem)
                        <div class="alert alert-light border mt-4 mb-0" role="note">
                            <div class="fw-semibold">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                Peran sistem dilindungi
                            </div>
                            <div class="small text-secondary mt-1">
                                Nama peran sistem tidak dapat diubah dan peran tidak dapat dihapus. Hak akses masih
                                dapat disesuaikan kecuali untuk Super User.
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">Hak Akses Peran</h2>
                        <p class="small text-secondary mb-0">
                            Izin yang dimiliki pengguna dengan peran ini.
                        </p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">{{ $permissionCount }} izin</span>
                </div>

                <div class="card-body">
                    @if ($groupedPermissions->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-shield display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                Peran ini belum memiliki hak akses.
                            </p>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($groupedPermissions as $groupName => $permissions)
                                <div class="col-md-6">
                                    <div class="small fw-semibold text-secondary text-uppercase mb-2">
                                        {{ $groupName ?: 'Umum' }}
                                    </div>

                                    <ul class="list-unstyled small mb-0">
                                        @foreach ($permissions as $permission)
                                            <li class="d-flex gap-2 mb-2">
                                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                                <span>
                                                    <span class="fw-semibold">{{ $permission->label ?: $permission->name }}</span>
                                                    <span class="text-secondary d-block">{{ $permission->name }}</span>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">Pengguna dengan Peran Ini</h2>
                        <p class="small text-secondary mb-0">Sebagian akun yang menggunakan peran ini.</p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">{{ $usersCount }} pengguna</span>
                </div>

                <div class="card-body">
                    @if ($users->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-people display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                Belum ada pengguna yang menggunakan peran ini.
                            </p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">Pengguna</th>
                                        <th scope="col">Jabatan</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $managedUser)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $managedUser->name }}</div>
                                                <div class="small text-secondary text-break">{{ $managedUser->email }}</div>
                                            </td>
                                            <td class="small text-secondary">
                                                {{ $managedUser->position ?: 'Tanpa jabatan' }}
                                            </td>
                                            <td>
                                                @if ($managedUser->is_active)
                                                    <span class="badge text-bg-success">Aktif</span>
                                                @else
                                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($usersCount > $users->count())
                            <div class="small text-secondary mt-3">
                                Menampilkan {{ $users->count() }} dari {{ $usersCount }} pengguna.
                            </div>
                        @endif
                    @endif

                    @can('viewAny', App\Models\User::class)
                        <div class="mt-3">
                            <a
                                href="{{ route('admin.users.index', ['role' => $role->id]) }}"
                                class="btn btn-outline-secondary btn-sm"
                            >
                                <i class="bi bi-people me-1" aria-hidden="true"></i>
                                Lihat Pengguna dengan Peran Ini
                            </a>
                        </div>
                    @endcan
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">Ringkasan</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-normal">Tipe</dt>
                        <dd class="col-6 mb-2 text-end">{{ $isSystem ? 'Sistem' : 'Kustom' }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Pengguna</dt>
                        <dd class="col-6 mb-2 text-end">{{ $usersCount }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Hak akses</dt>
                        <dd class="col-6 mb-2 text-end">{{ $permissionCount }}</dd>

                        <dt class="col-6 text-secondary fw-normal">Dapat dihapus</dt>
                        <dd class="col-6 mb-0 text-end">
                            @can('delete', $role)
                                Ya
                            @else
                                Tidak
                            @endcan
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">Panduan Tindakan</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">Peran sistem tidak dapat dihapus dan namanya tidak dapat diubah.</li>
                        <li class="mb-2">Hak akses Super User dikunci agar akses administrasi tidak hilang.</li>
                        <li class="mb-2">Peran yang masih digunakan pengguna tidak dapat dihapus.</li>
                        <li>Perubahan hak akses berlaku pada request berikutnya.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
