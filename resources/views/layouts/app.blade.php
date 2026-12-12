<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-app="himasi-connect" data-bs-theme="light" data-theme-slot data-locale-slot>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'HIMASI Connect')</title>

    {{-- Hook integrasi Task 6.17 (bahasa) pada atribut <html> di atas. --}}
    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-page">
    @php
        $navUser = auth()->user();
        $navRoleLabel = $roleLabel ?? $navUser?->role?->name ?? __('Tanpa Peran');
        $navUnread = $unreadNotifications ?? 0;
        $navCanViewNotifications = $navUser?->hasPermission('notification.view') ?? false;
        $navCanViewProfile = $navUser?->hasPermission('profile.view') ?? false;
        $navPhotoUrl = $navUser?->profilePhotoUrl();
    @endphp

    <header class="app-header sticky-top">
        <nav class="navbar navbar-expand-lg app-navbar">
            <div class="container-fluid px-3 px-lg-4">
                <button
                    class="btn btn-light border d-lg-none me-2"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#sidebarMenu"
                    aria-controls="sidebarMenu"
                    aria-label="{{ __('Buka navigasi') }}"
                >
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>

                <a class="navbar-brand app-brand d-flex align-items-center gap-3 me-auto" href="{{ route('dashboard') }}">
                    <img
                        src="{{ asset('images/branding/LOGO HIMASI.png') }}"
                        alt="{{ __('Logo HIMASI') }}"
                        class="app-brand-logo"
                    >

                    <span class="app-brand-text">
                        <span class="app-brand-title">HIMASI Connect</span>
                        <span class="app-brand-subtitle">{{ __('Komunikasi dan Koordinasi HIMASI') }}</span>
                    </span>
                </a>

                <div class="d-flex align-items-center gap-2">
                    @if ($navCanViewNotifications)
                        <a
                            href="{{ route('notifications.index') }}"
                            id="notificationIndicator"
                            class="notification-indicator text-decoration-none"
                            title="{{ __(':count notifikasi belum dibaca', ['count' => $navUnread]) }}"
                            aria-label="{{ __(':count notifikasi belum dibaca', ['count' => $navUnread]) }}"
                            data-unread-count-url="{{ route('notifications.unread-count') }}"
                        >
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <x-badge
                                id="notificationUnreadBadge"
                                tone="danger"
                                pill
                                class="{{ $navUnread > 0 ? '' : 'd-none' }}"
                            >{{ $navUnread }}</x-badge>
                        </a>
                    @else
                        <span
                            class="notification-indicator"
                            title="{{ __(':count notifikasi belum dibaca', ['count' => $navUnread]) }}"
                            aria-label="{{ __(':count notifikasi belum dibaca', ['count' => $navUnread]) }}"
                        >
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <x-badge
                                id="notificationUnreadBadge"
                                tone="danger"
                                pill
                                class="{{ $navUnread > 0 ? '' : 'd-none' }}"
                            >{{ $navUnread }}</x-badge>
                        </span>
                    @endif

                    <button
                        id="themeToggle"
                        type="button"
                        class="btn btn-light border theme-toggle"
                        title="{{ __('Aktifkan Dark Mode') }}"
                        aria-label="{{ __('Aktifkan Dark Mode') }}"
                        data-action-light="{{ __('Aktifkan Light Mode') }}"
                        data-action-dark="{{ __('Aktifkan Dark Mode') }}"
                        data-text-light="{{ __('Terang') }}"
                        data-text-dark="{{ __('Gelap') }}"
                    >
                        <i class="bi bi-moon" aria-hidden="true"></i>
                        <span class="d-none d-md-inline" data-theme-label>{{ __('Gelap') }}</span>
                    </button>

                    <div class="dropdown">
                        <button
                            class="btn btn-light border d-flex align-items-center gap-2 dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="{{ __('Menu akun :name', ['name' => $navUser?->name]) }}"
                        >
                            @if ($navPhotoUrl)
                                <img
                                    src="{{ $navPhotoUrl }}"
                                    alt="{{ __('Foto profil :name', ['name' => $navUser?->name]) }}"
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
                            <li class="px-3 py-2 d-flex align-items-center gap-2 app-dropdown-identity">
                                @if ($navPhotoUrl)
                                    <img
                                        src="{{ $navPhotoUrl }}"
                                        alt="{{ __('Foto profil :name', ['name' => $navUser?->name]) }}"
                                        class="avatar-photo flex-shrink-0"
                                        width="36"
                                        height="36"
                                    >
                                @else
                                    <span class="avatar-initial flex-shrink-0" aria-hidden="true">
                                        {{ mb_substr($navUser?->name ?? 'H', 0, 1) }}
                                    </span>
                                @endif
                                <div>
                                    <div class="fw-semibold text-truncate">{{ $navUser?->name }}</div>
                                    <div class="small text-secondary">{{ $navRoleLabel }}</div>
                                    <div class="small text-secondary text-truncate">{{ $navUser?->email }}</div>
                                </div>
                            </li>

                            <li class="px-3 pb-2 small text-secondary">{{ __('Bahasa') }}</li>
                            <li>
                                <a
                                    href="{{ route('locale.update', 'id') }}"
                                    class="dropdown-item {{ app()->getLocale() === 'id' ? 'active' : '' }}"
                                >Indonesia</a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('locale.update', 'en') }}"
                                    class="dropdown-item {{ app()->getLocale() === 'en' ? 'active' : '' }}"
                                >English</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                @if ($navCanViewProfile)
                                    <a href="{{ route('profile.edit') }}" class="dropdown-item">
                                        <i class="bi bi-person-gear me-1" aria-hidden="true"></i> {{ __('Profil Saya') }}
                                    </a>
                                @else
                                    <span class="dropdown-item-text small text-secondary d-flex justify-content-between align-items-center">
                                        {{ __('Profil Saya') }}
                                        <span class="badge text-bg-light border">{{ __('Tidak tersedia') }}</span>
                                    </span>
                                @endif
                            </li>
                            <li>
                                <form method="POST" action="{{ route('auth.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> {{ __('Keluar') }}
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
                <h2 class="offcanvas-title h5" id="sidebarMenuLabel">{{ __('Navigasi HIMASI Connect') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Tutup') }}"></button>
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