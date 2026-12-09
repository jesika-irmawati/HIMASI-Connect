@extends('layouts.app')

@section('title', __('Atur Hak Akses :name — HIMASI Connect', ['name' => $role->name]))

@section('content')
    @php
        $isSystem = $role->isSystem();
        $isSuperUserRole = $role->name === 'Super User';
        $checkedPermissions = old('permissions', $selectedPermissions);
        $checkedPermissions = is_array($checkedPermissions)
            ? array_map('intval', $checkedPermissions)
            : [];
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
            <li class="breadcrumb-item"><a href="{{ route('admin.roles.show', $role) }}">{{ $role->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Atur Hak Akses') }}</li>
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
                    </div>

                    <h1 class="h2 fw-bold mb-2">{{ __('Atur Hak Akses') }}</h1>
                    <p class="text-secondary mb-0">
                        {{ __('Pilih izin yang dimiliki pengguna dengan peran') }}
                        <span class="fw-semibold">{{ $role->name }}</span>{{ __('.') }}
                    </p>
                </div>

                <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                    {{ __('Kembali ke Detail') }}
                </a>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">{{ __('Periksa kembali pilihan hak akses.') }}</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($isSuperUserRole)
        <div class="alert alert-warning" role="alert">
            <div class="fw-semibold">
                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                {{ __('Hak akses Super User dikunci') }}
            </div>
            <div class="small mt-1">
                {{ __('Pemetaan hak akses peran Super User tidak dapat diubah agar akses administrasi tidak hilang.') }}
            </div>
        </div>
    @elseif ($isSystem)
        <div class="alert alert-light border" role="note">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-lock text-primary" aria-hidden="true"></i>
                <span class="fw-semibold">{{ __('Peran sistem dilindungi.') }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ __('Nama peran sistem tidak dapat diubah dan peran tidak dapat dihapus. Hak akses peran sistem selain Super User masih dapat disesuaikan melalui halaman ini.') }}
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.roles.permissions.update', $role) }}" id="role-permissions-form">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                @forelse ($permissionGroups as $groupName => $permissions)
                    <section class="card dashboard-card mb-4">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h2 class="h5 mb-1">{{ $groupName ?: __('Umum') }}</h2>
                                <p class="small text-secondary mb-0">
                                    {{ __(':count hak akses pada kelompok ini.', ['count' => $permissions->count()]) }}
                                </p>
                            </div>

                            <div class="form-check mb-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="permission-group-{{ $loop->index }}"
                                    data-permission-group-toggle="{{ $loop->index }}"
                                >
                                <label class="form-check-label small fw-semibold" for="permission-group-{{ $loop->index }}">
                                    {{ __('Pilih semua') }}
                                </label>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="row g-3">
                                @foreach ($permissions as $permission)
                                    <div class="col-md-6">
                                        <div class="form-check border rounded p-3 h-100">
                                            <input
                                                class="form-check-input mt-1"
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $permission->id }}"
                                                id="permission-{{ $permission->id }}"
                                                data-permission-group="{{ $loop->parent->index }}"
                                                @checked(in_array($permission->id, $checkedPermissions, true))
                                            >
                                            <label class="form-check-label" for="permission-{{ $permission->id }}">
                                                <span class="d-block fw-semibold">
                                                    {{ $permission->label ?: $permission->name }}
                                                </span>
                                                <span class="d-block small text-secondary font-monospace">
                                                    {{ $permission->name }}
                                                </span>

                                                @if ($permission->description)
                                                    <span class="d-block small text-secondary mt-1">
                                                        {{ $permission->description }}
                                                    </span>
                                                @endif
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @empty
                    <section class="card dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-key display-5 text-secondary" aria-hidden="true"></i>
                            <h2 class="h5 mt-3">{{ __('Belum ada hak akses') }}</h2>
                            <p class="text-secondary mb-0">
                                {{ __('Jalankan seeder hak akses terlebih dahulu sebelum mengatur pemetaan peran.') }}
                            </p>
                        </div>
                    </section>
                @endforelse
            </div>

            <aside class="col-lg-4">
                <section class="card dashboard-card mb-4">
                    <div class="card-header">
                        <h2 class="h5 mb-1">{{ __('Ringkasan Pemetaan') }}</h2>
                        <p class="small text-secondary mb-0">{{ __('Simpan setelah memilih hak akses.') }}</p>
                    </div>

                    <div class="card-body">
                        <dl class="row small mb-4">
                            <dt class="col-7 text-secondary fw-normal">{{ __('Peran') }}</dt>
                            <dd class="col-5 mb-2 text-end fw-semibold text-break">{{ $role->name }}</dd>

                            <dt class="col-7 text-secondary fw-normal">{{ __('Tipe') }}</dt>
                            <dd class="col-5 mb-2 text-end">{{ $isSystem ? __('Sistem') : __('Kustom') }}</dd>

                            <dt class="col-7 text-secondary fw-normal">{{ __('Total hak akses') }}</dt>
                            <dd class="col-5 mb-2 text-end">{{ $totalPermissions }}</dd>

                            <dt class="col-7 text-secondary fw-normal">{{ __('Dipilih') }}</dt>
                            <dd class="col-5 mb-0 text-end fw-semibold">
                                <span id="selected-permission-count">{{ count($checkedPermissions) }}</span>
                            </dd>
                        </dl>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1" aria-hidden="true"></i>
                            {{ __('Simpan Hak Akses') }}
                        </button>

                        <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-outline-secondary w-100 mt-2">
                            {{ __('Batal') }}
                        </a>
                    </div>
                </section>

                <section class="card dashboard-card">
                    <div class="card-header">
                        <h2 class="h5 mb-1">{{ __('Panduan Pemetaan') }}</h2>
                    </div>

                    <div class="card-body">
                        <ul class="small text-secondary mb-0 ps-3">
                            <li class="mb-2">{{ __('Hak akses menentukan menu dan tindakan yang dapat dilakukan pengguna.') }}</li>
                            <li class="mb-2">{{ __('Gunakan “Pilih semua” untuk memilih seluruh izin dalam satu kelompok.') }}</li>
                            <li class="mb-2">{{ __('Perubahan berlaku pada request berikutnya setelah disimpan.') }}</li>
                            <li class="mb-2">{{ __('Hak akses Super User dikunci agar akses administrasi tetap tersedia.') }}</li>
                            <li>{{ __('Peran yang masih digunakan pengguna tidak dapat dihapus.') }}</li>
                        </ul>
                    </div>
                </section>
            </aside>
        </div>

        @if ($totalPermissions > 0)
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1" aria-hidden="true"></i>
                    {{ __('Simpan Hak Akses') }}
                </button>

                <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-outline-secondary">
                    {{ __('Batal') }}
                </a>
            </div>
        @endif
    </form>

    @if ($totalPermissions > 0)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var permissionBoxes = Array.prototype.slice.call(
                    document.querySelectorAll('input[name="permissions[]"]')
                );
                var selectedCount = document.getElementById('selected-permission-count');

                var updateSelectedCount = function () {
                    if (!selectedCount) {
                        return;
                    }

                    selectedCount.textContent = permissionBoxes.filter(function (box) {
                        return box.checked;
                    }).length;
                };

                document.querySelectorAll('[data-permission-group-toggle]').forEach(function (toggle) {
                    var group = toggle.getAttribute('data-permission-group-toggle');
                    var groupBoxes = permissionBoxes.filter(function (box) {
                        return box.getAttribute('data-permission-group') === group;
                    });

                    var syncToggle = function () {
                        var checked = groupBoxes.filter(function (box) {
                            return box.checked;
                        }).length;

                        toggle.checked = groupBoxes.length > 0 && checked === groupBoxes.length;
                        toggle.indeterminate = checked > 0 && checked < groupBoxes.length;
                    };

                    toggle.addEventListener('change', function () {
                        groupBoxes.forEach(function (box) {
                            box.checked = toggle.checked;
                        });

                        syncToggle();
                        updateSelectedCount();
                    });

                    groupBoxes.forEach(function (box) {
                        box.addEventListener('change', function () {
                            syncToggle();
                            updateSelectedCount();
                        });
                    });

                    syncToggle();
                });

                updateSelectedCount();
            });
        </script>
    @endif
@endsection
