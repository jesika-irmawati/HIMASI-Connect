@extends('layouts.app')

@section('title', __(':name — Peran & Hak Akses — HIMASI Connect', ['name' => $role->name]))

@section('content')
    @php
        $isSystem = $role->isSystem();
        $isSuperUserRole = $role->name === 'Super User';
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>

            @can('viewAny', App\Models\User::class)
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.users.index') }}">{{ __('Manajemen Pengguna dan Hak Akses') }}</a>
                </li>
            @endcan

            <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">{{ __('Peran & Hak Akses') }}</a></li>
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
                        <span class="badge rounded-pill text-bg-light border">{{ __('Peran & Hak Akses') }}</span>

                        @if ($isSystem)
                            <span class="badge text-bg-info">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Peran Sistem') }}
                            </span>
                        @else
                            <span class="badge text-bg-light border">{{ __('Peran Kustom') }}</span>
                        @endif

                        @if ($isSuperUserRole)
                            <span class="badge text-bg-warning">
                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                {{ __('Hak Akses Dikunci') }}
                            </span>
                        @endif
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ $role->name }}</h1>
                    <p class="text-secondary mb-0">
                        {{ $role->description ?: __('Belum ada deskripsi untuk peran ini.') }}
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                        {{ __('Kembali') }}
                    </a>

                    @can('update', $role)
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-primary">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                            {{ __('Edit') }}
                        </a>
                    @endcan

                    @can('assignPermission', $role)
                        <a href="{{ route('admin.roles.permissions.edit', $role) }}" class="btn btn-outline-primary">
                            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                            {{ __('Atur Hak Akses') }}
                        </a>
                    @endcan

                    @can('delete', $role)
                        <x-confirm-modal
                            id="delete-role-{{ $role->id }}"
                            action="{{ route('admin.roles.destroy', $role) }}"
                            method="DELETE"
                            title="{{ __('Hapus peran') }}"
                            message="{{ __('Hapus peran :name? Tindakan ini tidak dapat dibatalkan.', ['name' => $role->name]) }}"
                            confirm-label="{{ __('Hapus') }}"
                            confirm-icon="bi-trash"
                            trigger-label="{{ __('Hapus Peran') }}"
                            trigger-icon="bi-trash"
                            trigger-class="btn btn-outline-danger"
                        />
                    @endcan
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Informasi Peran') }}</h2>
                    <p class="small text-secondary mb-0">{{ __('Data utama dan status perlindungan peran.') }}</p>
                </div>

                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Nama Peran') }}</div>
                            <div class="fw-semibold">{{ $role->name }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Tipe Peran') }}</div>
                            <div class="fw-semibold">{{ $isSystem ? __('Sistem') : __('Kustom') }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Jumlah Pengguna') }}</div>
                            <div class="fw-semibold">{{ __(':count pengguna', ['count' => $usersCount]) }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Jumlah Hak Akses') }}</div>
                            <div class="fw-semibold">{{ __(':count izin', ['count' => $permissionCount]) }}</div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Dibuat') }}</div>
                            <div class="fw-semibold">
                                {{ $role->created_at?->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') ?? __('Tidak diketahui') }}
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="small text-secondary mb-1">{{ __('Terakhir Diperbarui') }}</div>
                            <div class="fw-semibold">
                                {{ $role->updated_at?->locale(app()->getLocale())->translatedFormat('l, d F Y, H:i') ?? __('Tidak diketahui') }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="small text-secondary mb-1">{{ __('Deskripsi') }}</div>
                        <div class="text-break">
                            {{ $role->description ?: __('Belum ada deskripsi untuk peran ini.') }}
                        </div>
                    </div>

                    @if ($isSuperUserRole)
                        <div class="alert alert-warning mt-4 mb-0" role="note">
                            <div class="fw-semibold">
                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                {{ __('Peran Super User dilindungi') }}
                            </div>
                            <div class="small mt-1">
                                {{ __('Nama dan hak akses Super User tidak dapat diubah agar akses administrasi tetap tersedia.') }}
                            </div>
                        </div>
                    @elseif ($isSystem)
                        <div class="alert alert-light border mt-4 mb-0" role="note">
                            <div class="fw-semibold">
                                <i class="bi bi-lock me-1" aria-hidden="true"></i>
                                {{ __('Peran sistem dilindungi') }}
                            </div>
                            <div class="small text-secondary mt-1">
                                {{ __('Nama peran sistem tidak dapat diubah dan peran tidak dapat dihapus. Hak akses masih dapat disesuaikan kecuali untuk Super User.') }}
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card dashboard-card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <h2 class="h5 mb-1">{{ __('Hak Akses Peran') }}</h2>
                        <p class="small text-secondary mb-0">
                            {{ __('Izin yang dimiliki pengguna dengan peran ini.') }}
                        </p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">{{ __(':count izin', ['count' => $permissionCount]) }}</span>
                </div>

                <div class="card-body">
                    @if ($groupedPermissions->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-shield display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                {{ __('Peran ini belum memiliki hak akses.') }}
                            </p>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($groupedPermissions as $groupName => $permissions)
                                <div class="col-md-6">
                                    <div class="small fw-semibold text-secondary text-uppercase mb-2">
                                        {{ $groupName ?: __('Umum') }}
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
                        <h2 class="h5 mb-1">{{ __('Pengguna dengan Peran Ini') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Sebagian akun yang menggunakan peran ini.') }}</p>
                    </div>

                    <span class="badge rounded-pill text-bg-light border">{{ __(':count pengguna', ['count' => $usersCount]) }}</span>
                </div>

                <div class="card-body">
                    @if ($users->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-people display-6 text-secondary" aria-hidden="true"></i>
                            <p class="text-secondary mb-0 mt-2">
                                {{ __('Belum ada pengguna yang menggunakan peran ini.') }}
                            </p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">{{ __('Pengguna') }}</th>
                                        <th scope="col">{{ __('Jabatan') }}</th>
                                        <th scope="col">{{ __('Status') }}</th>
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
                                                {{ $managedUser->position ?: __('Tanpa jabatan') }}
                                            </td>
                                            <td>
                                                @if ($managedUser->is_active)
                                                    <span class="badge text-bg-success">{{ __('Aktif') }}</span>
                                                @else
                                                    <span class="badge text-bg-secondary">{{ __('Nonaktif') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($usersCount > $users->count())
                            <div class="small text-secondary mt-3">
                                {{ __('Menampilkan :shown dari :total pengguna.', ['shown' => $users->count(), 'total' => $usersCount]) }}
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
                                {{ __('Lihat Pengguna dengan Peran Ini') }}
                            </a>
                        </div>
                    @endcan
                </div>
            </section>
        </div>

        <aside class="col-lg-4">
            <section class="card dashboard-card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Ringkasan') }}</h2>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-6 text-secondary fw-normal">{{ __('Tipe') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $isSystem ? __('Sistem') : __('Kustom') }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Pengguna') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $usersCount }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Hak akses') }}</dt>
                        <dd class="col-6 mb-2 text-end">{{ $permissionCount }}</dd>

                        <dt class="col-6 text-secondary fw-normal">{{ __('Dapat dihapus') }}</dt>
                        <dd class="col-6 mb-0 text-end">
                            @can('delete', $role)
                                {{ __('Ya') }}
                            @else
                                {{ __('Tidak') }}
                            @endcan
                        </dd>
                    </dl>
                </div>
            </section>

            <section class="card dashboard-card">
                <div class="card-header">
                    <h2 class="h5 mb-1">{{ __('Panduan Tindakan') }}</h2>
                </div>

                <div class="card-body">
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2">{{ __('Peran sistem tidak dapat dihapus dan namanya tidak dapat diubah.') }}</li>
                        <li class="mb-2">{{ __('Hak akses Super User dikunci agar akses administrasi tidak hilang.') }}</li>
                        <li class="mb-2">{{ __('Peran yang masih digunakan pengguna tidak dapat dihapus.') }}</li>
                        <li>{{ __('Perubahan hak akses berlaku pada request berikutnya.') }}</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
@endsection
