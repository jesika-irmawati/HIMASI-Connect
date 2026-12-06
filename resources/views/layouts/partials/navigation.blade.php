@php
    $navUser = auth()->user();

    $navigationItems = [
        [
            'label' => 'Beranda',
            'icon' => 'bi-house-door',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard'),
            'available' => true,
            'permissions' => [],
        ],
        [
            'label' => 'Forum Diskusi',
            'icon' => 'bi-chat-dots',
            'route' => 'forum.index',
            'active' => request()->routeIs('forum.*'),
            'available' => true,
            'permissions' => ['forum.view'],
        ],
        [
            'label' => 'Voting',
            'icon' => 'bi-check2-square',
            'route' => 'voting.index',
            'active' => request()->routeIs('voting.*'),
            'available' => true,
            'permissions' => ['voting.view'],
        ],
        [
            'label' => 'Manajemen Kegiatan',
            'icon' => 'bi-calendar-event',
            'route' => 'activities.index',
            'active' => request()->routeIs('activities.*'),
            'available' => true,
            'permissions' => ['activity.view'],
        ],
        [
            'label' => 'Pengumuman Kegiatan',
            'icon' => 'bi-megaphone',
            'route' => 'announcements.index',
            'active' => request()->routeIs('announcements.*'),
            'available' => true,
            'permissions' => ['announcement.view'],
        ],
        [
            'label' => 'Manajemen Dokumentasi',
            'icon' => 'bi-folder2-open',
            'route' => 'documents.index',
            'active' => request()->routeIs('documents.*'),
            'available' => true,
            'permissions' => ['document.view'],
        ],
        [
            'label' => 'Notifikasi',
            'icon' => 'bi-bell',
            'route' => 'notifications.index',
            'active' => request()->routeIs('notifications.*'),
            'available' => true,
            'permissions' => ['notification.view'],
        ],
        [
            'label' => 'Manajemen Pengguna dan Hak Akses',
            'icon' => 'bi-people',
            'route' => 'admin.users.index',
            'active' => request()->routeIs('admin.users.*'),
            'available' => true,
            'permissions' => ['user.view'],
            'super_user_only' => true,
        ],
        [
            'label' => 'Peran & Hak Akses',
            'icon' => 'bi-shield-lock',
            'route' => 'admin.roles.index',
            'active' => request()->routeIs('admin.roles.*'),
            'available' => true,
            'permissions' => ['role.view'],
            'super_user_only' => true,
        ],
    ];

    $visibleNavigationItems = array_filter($navigationItems, function (array $item) use ($navUser): bool {
        if (($item['super_user_only'] ?? false) && ($navUser === null || ! $navUser->isSuperUser())) {
            return false;
        }

        if ($item['permissions'] === []) {
            return true;
        }

        if ($navUser === null) {
            return false;
        }

        foreach ($item['permissions'] as $permission) {
            if ($navUser->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    });
@endphp

<p class="sidebar-section-label px-2 mb-2">Menu Utama</p>

<ul class="nav flex-column gap-1">
    @foreach ($visibleNavigationItems as $item)
        <li class="nav-item">
            @if ($item['available'])
                <a
                    class="nav-link {{ $item['active'] ? 'active' : '' }}"
                    href="{{ route($item['route']) }}"
                    @if ($item['active']) aria-current="page" @endif
                >
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @else
                <span class="nav-link disabled d-flex align-items-center gap-2" aria-disabled="true">
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $item['label'] }}</span>
                    <span class="badge rounded-pill text-bg-light border ms-auto">Segera</span>
                </span>
            @endif
        </li>
    @endforeach
</ul>

<div class="sidebar-note mt-auto pt-4">
    <div class="alert alert-light border small mb-0" role="note">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Menu fitur lain akan aktif secara bertahap sesuai pengembangan.
    </div>
</div>
