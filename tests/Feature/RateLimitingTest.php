<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_login_lockout_is_scoped_to_the_login_identifier(): void
    {
        $blocked = User::factory()->create(['email' => 'terblokir@himasi.test']);
        $other = User::factory()->create(['email' => 'lain@himasi.test']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
                ->post(route('auth.login.store'), [
                    'login' => $blocked->email,
                    'password' => 'kata-sandi-salah',
                ])->assertSessionHasErrors('login');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
            ->post(route('auth.login.store'), [
                'login' => $other->email,
                'password' => 'password',
            ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($other);
    }

    public function test_login_lockout_is_scoped_to_the_client_ip(): void
    {
        $user = User::factory()->create(['email' => 'anggota@himasi.test']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.10'])
                ->post(route('auth.login.store'), [
                    'login' => $user->email,
                    'password' => 'kata-sandi-salah',
                ])->assertSessionHasErrors('login');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.11'])
            ->post(route('auth.login.store'), [
                'login' => $user->email,
                'password' => 'password',
            ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_clears_previous_failed_attempts(): void
    {
        $user = User::factory()->create(['email' => 'anggota@himasi.test']);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->post(route('auth.login.store'), [
                'login' => $user->email,
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('login');
        }

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->post(route('auth.logout'))->assertRedirect(route('auth.login'));

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('auth.login.store'), [
                'login' => $user->email,
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors([
                'login' => __('auth.failed'),
            ]);
        }

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_write_routes_use_the_expected_throttle_middleware(): void
    {
        $expected = [
            'forum.store' => 'writes',
            'forum.messages.store' => 'writes',
            'forum.close' => 'writes',
            'voting.store' => 'writes',
            'voting.vote' => 'writes',
            'voting.close' => 'writes',
            'activities.store' => 'writes',
            'activities.update' => 'writes',
            'activities.destroy' => 'writes',
            'activities.tasks.store' => 'writes',
            'activities.tasks.update' => 'writes',
            'activities.tasks.destroy' => 'writes',
            'announcements.store' => 'writes',
            'announcements.update' => 'writes',
            'announcements.destroy' => 'writes',
            'announcements.publish' => 'writes',
            'announcements.archive' => 'writes',
            'documents.store' => 'writes',
            'documents.update' => 'writes',
            'documents.destroy' => 'writes',
            'notifications.mark-all-read' => 'writes',
            'notifications.mark-read' => 'writes',
            'profile.update' => 'writes',
            'profile.password.update' => 'sensitive-writes',
            'admin.users.store' => 'admin-writes',
            'admin.users.update' => 'admin-writes',
            'admin.users.toggle-active' => 'admin-writes',
            'admin.users.reset-password' => 'sensitive-writes',
            'admin.roles.store' => 'admin-writes',
            'admin.roles.permissions.update' => 'admin-writes',
            'admin.roles.update' => 'admin-writes',
            'admin.roles.destroy' => 'admin-writes',
        ];

        foreach ($expected as $name => $limiter) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            $throttles = array_values(array_filter(
                $middleware,
                fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'throttle:')
            ));

            $this->assertSame(
                ['throttle:'.$limiter],
                $throttles,
                "Route {$name} harus memakai tepat satu throttle:{$limiter}."
            );
        }
    }

    public function test_read_routes_are_not_throttled(): void
    {
        $readRoutes = [
            'home',
            'auth.login',
            'auth.password.request',
            'auth.password.reset',
            'dashboard',
            'forum.index',
            'forum.create',
            'forum.show',
            'voting.index',
            'voting.create',
            'voting.show',
            'activities.index',
            'activities.create',
            'activities.show',
            'activities.edit',
            'announcements.index',
            'announcements.create',
            'announcements.show',
            'announcements.edit',
            'documents.index',
            'documents.create',
            'documents.download',
            'documents.show',
            'documents.edit',
            'notifications.index',
            'notifications.unread-count',
            'profile.edit',
            'admin.users.index',
            'admin.users.create',
            'admin.users.show',
            'admin.users.edit',
            'admin.roles.index',
            'admin.roles.create',
            'admin.roles.permissions.edit',
            'admin.roles.show',
            'admin.roles.edit',
        ];

        foreach ($readRoutes as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

            $this->assertEmpty(
                array_filter(
                    $middleware,
                    fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'throttle:')
                ),
                "Route baca {$name} tidak boleh memakai throttle."
            );
        }
    }

    public function test_auth_actions_do_not_add_duplicate_route_throttles(): void
    {
        foreach ([
            'auth.login.store',
            'auth.password.email',
            'auth.password.store',
            'auth.logout',
        ] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

            $this->assertEmpty(
                array_filter(
                    $middleware,
                    fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'throttle:')
                ),
                "Route {$name} sudah memiliki throttle internal dan tidak boleh memakai throttle route tambahan."
            );
        }
    }

    public function test_content_write_is_throttled_after_thirty_requests(): void
    {
        $user = $this->createUserWithPermissions(['forum.reply']);
        $discussion = Discussion::factory()->create(['status' => 'open']);

        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->post(route('forum.messages.store', $discussion), [
                'body' => "Balasan uji {$attempt}.",
            ])->assertRedirect(route('forum.show', $discussion));
        }

        $this->post(route('forum.messages.store', $discussion), [
            'body' => 'Balasan yang melewati batas.',
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan');

        $response = $this->postJson(route('forum.messages.store', $discussion), [
            'body' => 'Balasan JSON yang melewati batas.',
        ]);

        $response->assertStatus(429);
        $this->assertStringContainsString('Terlalu banyak permintaan', $response->json('message'));
    }

    public function test_admin_write_is_throttled_after_twenty_requests(): void
    {
        $role = $this->createRoleWithPermissions('Super User', ['user.toggle-active'], true);
        $admin = User::factory()->forRole($role)->create();
        $target = User::factory()->create();

        $this->actingAs($admin);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->patch(route('admin.users.toggle-active', $target))
                ->assertRedirect();
        }

        $this->patch(route('admin.users.toggle-active', $target))
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan');
    }

    public function test_sensitive_write_is_throttled_after_five_requests(): void
    {
        $user = $this->createUserWithPermissions(['profile.change-password']);

        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->patch(route('profile.password.update'), [
                'current_password' => 'kata-sandi-salah',
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ])->assertSessionHasErrors('current_password');
        }

        $this->patch(route('profile.password.update'), [
            'current_password' => 'kata-sandi-salah',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan');
    }
}
