<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * Mock the Google provider so it returns the given identity.
     */
    private function mockGoogleUser(?string $email, bool $verified = true): void
    {
        $googleUser = SocialiteUser::fake([
            'email' => $email,
            'email_verified' => $verified,
        ]);

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }

    /**
     * Create a local account with an explicit verification state.
     */
    private function createMember(
        string $email = 'anggota@himasi.test',
        bool $verified = true,
        bool $active = true
    ): User {
        $user = User::factory()->create([
            'email' => $email,
            'is_active' => $active,
        ]);

        $user->forceFill([
            'email_verified_at' => $verified ? now() : null,
        ])->save();

        return $user->refresh();
    }

    public function test_google_redirect_route_returns_the_provider_redirect(): void
    {
        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('redirect')->once()->andReturn(
            new SymfonyRedirectResponse('https://accounts.google.com/o/oauth2/auth?client_id=test')
        );

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth?client_id=test');
    }

    public function test_verified_google_email_matching_a_local_account_logs_in(): void
    {
        $user = $this->createMember();

        $this->mockGoogleUser($user->email);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_session_is_regenerated_after_google_login(): void
    {
        $user = $this->createMember();

        $this->get(route('auth.login'))->assertOk();
        $sessionIdBeforeLogin = session()->getId();

        $this->mockGoogleUser($user->email);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $user = $this->createMember();

        $this->mockGoogleUser($user->email, false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.google_unverified'));

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_unknown_google_email_is_rejected_without_creating_an_account(): void
    {
        $countBefore = User::query()->count();

        $this->mockGoogleUser('tidak-terdaftar@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.google_not_registered'));

        $this->assertGuest();
        $this->assertSame($countBefore, User::query()->count());
    }

    public function test_inactive_local_account_is_rejected(): void
    {
        $user = $this->createMember('nonaktif@himasi.test', true, false);

        $this->mockGoogleUser($user->email);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.google_inactive'));

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_local_account_without_verified_email_is_rejected(): void
    {
        $user = $this->createMember('belum-verifikasi@himasi.test', false);

        $this->mockGoogleUser($user->email);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.google_account_unverified'));

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_google_email_is_trimmed_and_lowercased_before_matching(): void
    {
        $user = $this->createMember('anggota@himasi.test');

        $this->mockGoogleUser('  Anggota@HIMASI.Test  ');

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_only_last_login_at_changes_after_google_login(): void
    {
        $role = $this->createRoleWithPermissions('Anggota');
        $user = User::factory()->forRole($role)->create([
            'name' => 'Nama Asli',
            'email' => 'data-asli@himasi.test',
            'position' => 'Sekretaris',
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user = $user->refresh();

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'position' => $user->position,
            'is_active' => $user->is_active,
            'password' => $user->password,
            'email_verified_at' => $user->email_verified_at->toDateTimeString(),
            'updated_at' => $user->updated_at->toDateTimeString(),
        ];

        $this->mockGoogleUser('DATA-ASLI@himasi.test');

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $after = $user->fresh();

        $this->assertNotNull($after->last_login_at);
        $this->assertSame($before['name'], $after->name);
        $this->assertSame($before['email'], $after->email);
        $this->assertSame($before['role_id'], $after->role_id);
        $this->assertSame($before['position'], $after->position);
        $this->assertSame($before['is_active'], $after->is_active);
        $this->assertSame($before['password'], $after->password);
        $this->assertSame($before['email_verified_at'], $after->email_verified_at->toDateTimeString());
        $this->assertSame($before['updated_at'], $after->updated_at->toDateTimeString());
    }

    public function test_google_login_does_not_bypass_role_or_permission_rules(): void
    {
        $role = $this->createRoleWithPermissions('Anggota');
        $user = User::factory()->forRole($role)->create();
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->mockGoogleUser($user->email);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasPermission('user.view'));
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_oauth_failure_is_handled_without_leaking_details(): void
    {
        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andThrow(new RuntimeException('client_secret=rahasia'));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.google_failed'));

        $this->assertGuest();
        $this->assertStringNotContainsString('rahasia', (string) session('error'));
    }

    public function test_login_page_shows_the_google_button(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee(route('auth.google.redirect'), false)
            ->assertSee(__('auth.google_button'));
    }

    public function test_email_or_nim_password_login_still_works(): void
    {
        $user = User::factory()->create(['email' => 'login-biasa@himasi.test']);

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_still_works(): void
    {
        $user = User::factory()->create([
            'email' => 'ingat-saya@himasi.test',
            'remember_token' => null,
        ]);

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])
            ->assertRedirect('/dashboard')
            ->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_password_reset_pages_still_work(): void
    {
        $this->get(route('auth.password.request'))->assertOk();
    }

    public function test_authenticated_users_cannot_access_the_guest_google_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('auth.google.redirect'))->assertRedirect('/dashboard');
        $this->actingAs($user)->get(route('auth.google.callback'))->assertRedirect('/dashboard');
        $this->actingAs($user)->get(route('auth.login'))->assertRedirect('/dashboard');
    }
}
