<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class EnsurePermissionTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'active', 'permission:forum.view'])
            ->get('/_test/forum', fn () => 'Halaman forum');

        Route::middleware(['web', 'auth', 'active', 'permission:forum.view,forum.create'])
            ->get('/_test/forum-manage', fn () => 'Halaman kelola forum');

        Route::middleware(['web', 'permission:forum.view'])
            ->get('/_test/permission-only', fn () => 'Halaman permission saja');
    }

    public function test_user_with_required_permission_can_access_route(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->actingAs($user)
            ->get('/_test/forum')
            ->assertOk()
            ->assertSee('Halaman forum');
    }

    public function test_user_without_required_permission_receives_forbidden_response(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        $this->actingAs($user)
            ->get('/_test/forum')
            ->assertForbidden();
    }

    public function test_multiple_permissions_require_every_permission(): void
    {
        $viewer = $this->createUserWithPermissions(['forum.view'], [], 'Anggota View');
        $manager = $this->createUserWithPermissions(
            ['forum.view', 'forum.create'],
            [],
            'Anggota Kelola'
        );

        $this->actingAs($viewer)
            ->get('/_test/forum-manage')
            ->assertForbidden();

        $this->actingAs($manager)
            ->get('/_test/forum-manage')
            ->assertOk()
            ->assertSee('Halaman kelola forum');
    }

    public function test_inactive_user_is_logged_out_before_permission_is_checked(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], ['is_active' => false]);

        $this->actingAs($user)
            ->get('/_test/forum')
            ->assertRedirect('/login')
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_guest_without_authentication_receives_forbidden_response(): void
    {
        $this->get('/_test/permission-only')->assertForbidden();
    }

    public function test_super_user_does_not_receive_an_automatic_permission_bypass(): void
    {
        $superUser = $this->createUserWithPermissions(['user.view'], [], 'Super User');

        $this->actingAs($superUser)
            ->get('/_test/forum')
            ->assertForbidden();
    }
}
