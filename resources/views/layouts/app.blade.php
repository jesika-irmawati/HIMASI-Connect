<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'HIMASI Connect')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-page">
    @php
        $navUser = auth()->user();
        $navRoleLabel = $roleLabel ?? $navUser?->role?->name ?? 'Tanpa Peran';
        $navUnread = $unreadNotifications ?? 0;
        $navCanViewNotifications = $navUser?->hasPermission('notification.view') ?? false;
        $navCanViewProfile = $navUser?->hasPermission('profile.view') ?? false;
        $navPhotoUrl = $navUser?->profilePhotoUrl();
    @endphp

    <header class="app-header sticky-top">
        <nav class="navbar navbar-expand-lg bg-white">
            <div class="container-fluid px-3 px-lg-4">
                <button
                    class="btn btn-light border d-lg-none me-2"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarMenu"
                    aria-controls="sidebarMenu"
                    aria-label="Buka navigasi"
                >
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <a class="navbar-brand d-flex align-items-center gap-2 me-auto" href="{{ route('dashboard') }}">
                    <span class="auth-brand-mark" aria-hidden="true">H</span>
                    <span class="fw-bold text-primary-emphasis">HIMASI Connect</span>
                </a>

                <div class="d-flex align-items-center gap-2">
                    @if ($navCanViewNotifications)
                        <a
                            href="{{ route('notifications.index') }}"
                            id="notificationIndicator"
                            class="notification-indicator text-decoration-none"
                            title="{{ $navUnread }} notifikasi belum dibaca"
                            aria-label="{{ $navUnread }} notifikasi belum dibaca"
                            data-unread-count-url="{{ route('notifications.unread-count') }}"
                        >
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <span
                                id="notificationUnreadBadge"
                                class="badge rounded-pill text-bg-danger {{ $navUnread > 0 ? '' : 'd-none' }}"
                            >{{ $navUnread }}</span>
                        </a>
                    @else
                        <span
                            class="notification-indicator"
                            title="{{ $navUnread }} notifikasi belum dibaca"
                            aria-label="{{ $navUnread }} notifikasi belum dibaca"
                        >
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <span
                                id="notificationUnreadBadge"
                                class="badge rounded-pill text-bg-danger {{ $navUnread > 0 ? '' : 'd-none' }}"
                            >{{ $navUnread }}</span>
                        </span>
                    @endif

                    <div class="dropdown">
                        <button
                            class="btn btn-light border d-flex align-items-center gap-2 dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            @if ($navPhotoUrl)
                                <img
                                    src="{{ $navPhotoUrl }}"
                                    alt="Foto profil {{ $navUser?->name }}"
                                    class="avatar-photo"
                                    width="36"
                                    height="36"
                                >
                            @else
                                <span class="avatar-initial" aria-hidden="true">
                                    {{ mb_substr($navUser?->name ?? 'H', 0, 1) }}
                                </span>
                            @endif
                            <span class="d-none d-md-inline text-start">
                                <span class="d-block small fw-semibold">{{ $navUser?->name }}</span>
                                <span class="d-block text-secondary app-user-role">{{ $navRoleLabel }}</span>
                            </span>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2">
                                <div class="fw-semibold">{{ $navUser?->name }}</div>
                                <div class="small text-secondary">{{ $navRoleLabel }}</div>
                                <div class="small text-secondary">{{ $navUser?->email }}</div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                @if ($navCanViewProfile)
                                    <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                        <i class="bi bi-person-gear me-1" aria-hidden="true"></i> Profil Saya
                                    </a>
                                @else
                                    <span class="dropdown-item-text small text-secondary d-flex justify-content-between align-items-center">
                                        Profil Saya
                                        <span class="badge text-bg-light border">Tidak tersedia</span>
                                    </span>
                                @endif
                            </li>
                            <li>
                                <form method="POST" action="{{ route('auth.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <div class="app-shell">
        <aside class="app-sidebar d-none d-lg-flex flex-column p-3">
            @include('layouts.partials.navigation')
        </aside>

        <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
            <div class="offcanvas-header border-bottom">
                <h2 class="offcanvas-title h5" id="sidebarMenuLabel">Navigasi HIMASI Connect</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-3">
                @include('layouts.partials.navigation')
            </div>
        </div>

        <main class="app-main">
            <div class="container-fluid px-3 px-lg-4 py-4">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
