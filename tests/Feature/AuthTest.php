<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])
            ->get('/_test/protected', fn () => 'Halaman terproteksi');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('Masukkan email atau NIM:')
            ->assertSee('Ingat saya');
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
            'last_login_at' => null,
        ]);

        $this->post(route('auth.login.store'), [
            'login' => 'anggota@himasi.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_user_can_login_with_nim(): void
    {
        $user = User::factory()->create([
            'nim' => '2021000099',
        ]);

        $this->post(route('auth.login.store'), [
            'login' => '2021000099',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_login_is_case_insensitive_and_trimmed(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->post(route('auth.login.store'), [
            'login' => '  ANGGOTA@HIMASI.TEST  ',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertSame(__('auth.failed'), session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'nonaktif@himasi.test',
            'last_login_at' => null,
        ]);

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertSame(__('auth.failed'), session('errors')->first('login'));
        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_remember_me_creates_recaller_cookie_and_token(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
            'remember_token' => null,
        ]);

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_me_does_not_create_recaller_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
            'remember_token' => null,
        ]);

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->get(route('auth.login'))->assertOk();
        $sessionIdBeforeLogin = session()->getId();

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_last_login_at_is_updated_after_authentication(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00'));

        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
            'last_login_at' => null,
        ]);

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertTrue($user->fresh()->last_login_at->equalTo(now()));
    }

    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->get('/_test/protected')->assertOk();

        $sessionIdBeforeLogout = session()->getId();
        $tokenBeforeLogout = session()->token();

        $this->post(route('auth.logout'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('status', __('auth.logged_out'));

        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
        $this->assertNotSame($tokenBeforeLogout, session()->token());
    }

    public function test_logout_requires_post_method(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('auth.logout'))
            ->assertStatus(405);
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post(route('auth.logout'))
            ->assertRedirect(route('auth.login'));
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('auth.login.store'), [
                'login' => $user->email,
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('login');

            $this->assertGuest();
        }

        $response = $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_from_protected_route(): void
    {
        $this->get('/_test/protected')
            ->assertRedirect(route('auth.login'));
    }

    public function test_login_redirects_to_intended_url(): void
    {
        $user = User::factory()->create([
            'email' => 'anggota@himasi.test',
        ]);

        $this->get('/_test/protected')->assertRedirect(route('auth.login'));

        $this->post(route('auth.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/_test/protected');

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('auth.login'))
            ->assertRedirect('/dashboard');
    }

    public function test_login_requires_login_and_password(): void
    {
        $this->post(route('auth.login.store'), [])
            ->assertSessionHasErrors(['login', 'password']);

        $this->assertGuest();
    }

    public function test_login_rejects_identifier_longer_than_255_characters(): void
    {
        $this->post(route('auth.login.store'), [
            'login' => str_repeat('a', 256),
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_auth_routes_are_registered_with_expected_names(): void
    {
        $this->assertTrue(Route::has('auth.login'));
        $this->assertTrue(Route::has('auth.login.store'));
        $this->assertTrue(Route::has('auth.logout'));
    }
}
