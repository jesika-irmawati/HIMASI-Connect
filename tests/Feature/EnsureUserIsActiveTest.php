<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnsureUserIsActiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'active'])
            ->get('/_test/active', fn () => 'Halaman terproteksi');
    }

    public function test_active_user_can_access_protected_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/_test/active')
            ->assertOk()
            ->assertSee('Halaman terproteksi');
    }

    public function test_inactive_user_is_logged_out_and_redirected_to_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get('/_test/active')
            ->assertRedirect('/login')
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_inactive_user_json_request_is_rejected_and_logged_out(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->getJson('/_test/active')
            ->assertForbidden()
            ->assertJson([
                'message' => __('auth.inactive'),
            ]);

        $this->assertGuest();
    }
}
