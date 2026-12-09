<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteConfigurationTest extends TestCase
{
    public function test_home_route_is_registered_and_redirects_guests_to_login(): void
    {
        $this->assertTrue(Route::has('home'));

        $this->get('/')->assertRedirect(route('auth.login'));
    }

    public function test_standard_middleware_aliases_are_registered(): void
    {
        $aliases = app('router')->getMiddleware();

        foreach (['auth', 'guest', 'throttle', 'verified', 'active', 'permission'] as $alias) {
            $this->assertArrayHasKey($alias, $aliases);
        }
    }

    public function test_basic_error_pages_are_rendered(): void
    {
        Route::get('/_test/forbidden', fn () => abort(403));
        Route::get('/_test/session-expired', fn () => abort(419));
        Route::get('/_test/server-error', fn () => abort(500));

        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertSee('Akses ditolak');

        $this->get('/_test/session-expired')
            ->assertStatus(419)
            ->assertSee('Sesi telah berakhir');

        $this->get('/_test/server-error')
            ->assertStatus(500)
            ->assertSee('Terjadi kesalahan pada server');

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }
}
