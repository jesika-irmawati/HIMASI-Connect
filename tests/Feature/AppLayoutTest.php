<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class AppLayoutTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_bell_stays_next_to_profile_with_unread_count_and_single_link(): void
    {
        $user = $this->createUserWithPermissions(['notification.view', 'profile.view']);
        Notification::factory()->unread()->create(['user_id' => $user->id]);

        $content = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $bell = strpos($content, 'id="notificationIndicator"');
        $profile = strpos($content, 'aria-label="Menu akun');

        $this->assertNotFalse($bell);
        $this->assertNotFalse($profile);
        $this->assertLessThan($profile, $bell);
        $this->assertStringContainsString('id="notificationUnreadBadge"', $content);
        $this->assertStringContainsString('data-unread-count-url="'.route('notifications.unread-count').'"', $content);
        $this->assertStringContainsString('1 notifikasi belum dibaca', $content);
        $this->assertSame(1, substr_count($content, 'href="'.route('notifications.index').'"'));
    }

    public function test_sidebar_has_no_notification_entry_and_offcanvas_is_present(): void
    {
        $user = $this->createUserWithPermissions(['notification.view', 'forum.view']);

        $content = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('>Notifikasi<', $content);
        $this->assertStringContainsString('id="sidebarMenu"', $content);
        $this->assertStringContainsString('data-bs-target="#sidebarMenu"', $content);
        $this->assertStringContainsString('aria-controls="sidebarMenu"', $content);
        $this->assertStringContainsString('Menu disesuaikan dengan hak akses akun Anda.', $content);
        $this->assertStringNotContainsString('Menu fitur lain akan aktif secara bertahap', $content);
    }

    public function test_permission_based_navigation_and_profile_menu_are_preserved(): void
    {
        $plainUser = User::factory()->create();

        $content = $this->actingAs($plainUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Beranda', $content);
        $this->assertStringNotContainsString('Forum Diskusi', $content);
        $this->assertStringNotContainsString('Manajemen Pengguna dan Hak Akses', $content);
        $this->assertStringNotContainsString(route('profile.edit'), $content);

        $superRole = $this->createRoleWithPermissions('Super User', ['user.view', 'role.view', 'profile.view'], true);
        $superUser = User::factory()->forRole($superRole)->create();

        $content = $this->actingAs($superUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('admin.users.index'), $content);
        $this->assertStringContainsString(route('admin.roles.index'), $content);
        $this->assertStringContainsString(route('profile.edit'), $content);
    }

    public function test_layout_exposes_theme_and_locale_hooks(): void
    {
        $user = $this->createUserWithPermissions(['notification.view']);

        $content = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-theme-slot', $content);
        $this->assertStringContainsString('data-locale-slot', $content);
        $this->assertStringContainsString('data-bs-theme="light"', $content);
        $this->assertStringContainsString('localStorage.getItem(\'himasi-theme\')', $content);
    }
}
