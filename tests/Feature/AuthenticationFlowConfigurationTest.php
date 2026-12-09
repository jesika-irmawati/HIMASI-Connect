<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationFlowConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])
            ->get('/_test/authenticated', fn () => 'Halaman terautentikasi');
        Route::middleware(['web', 'guest'])
            ->get('/_test/guest', fn () => 'Halaman tamu');
    }

    public function test_guest_is_redirected_to_named_login_route(): void
    {
        $this->get('/_test/authenticated')->assertRedirect('/login');
    }

    public function test_unauthenticated_json_request_receives_unauthorized_response(): void
    {
        $this->getJson('/_test/authenticated')->assertUnauthorized();
    }

    public function test_authenticated_user_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/_test/guest')
            ->assertRedirect('/dashboard');
    }

    public function test_home_constant_points_to_dashboard(): void
    {
        $this->assertSame('/dashboard', RouteServiceProvider::HOME);
    }

    public function test_guest_visiting_home_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('auth.login'));
    }

    public function test_active_user_visiting_home_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_inactive_user_visiting_home_is_logged_out_and_redirected_to_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }
}
