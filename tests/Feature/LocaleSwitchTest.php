<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_indonesian_is_the_default_locale(): void
    {
        $this->assertSame('id', app()->getLocale());

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('Masukkan email atau NIM:')
            ->assertSee('Ingat saya');
    }

    public function test_switching_to_english_updates_session_and_cookie_but_login_stays_indonesian(): void
    {
        $this->from(route('auth.login'))
            ->get(route('locale.update', 'en'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('locale', 'en')
            ->assertPlainCookie('himasi_locale', 'en');

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('Masukkan email atau NIM:')
            ->assertDontSee('Sign in to your account');
    }

    public function test_locale_persists_across_navigation_and_can_be_restored(): void
    {
        $user = $this->createUserWithPermissions(['profile.view']);

        $this->from(route('dashboard'))
            ->get(route('locale.update', 'en'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Home')
            ->assertSee('English')
            ->assertSee('data-bs-theme="light"', false);

        $this->from(route('dashboard'))
            ->get(route('locale.update', 'id'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Beranda')
            ->assertDontSee('Welcome,');
    }

    public function test_invalid_locale_falls_back_to_default(): void
    {
        $this->from(route('auth.login'))
            ->get(route('locale.update', 'fr'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('locale', 'id');
    }

    public function test_auth_and_validation_messages_follow_the_locale(): void
    {
        $this->assertStringContainsString('incorrect', __('auth.failed', [], 'en'));

        $required = __('validation.required', [
            'attribute' => __('validation.attributes.email', [], 'en'),
        ], 'en');

        $this->assertStringContainsString('required', $required);
    }

    public function test_error_pages_are_translated_and_keep_the_theme_shell(): void
    {
        $this->withUnencryptedCookie('himasi_locale', 'en')
            ->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to Home')
            ->assertSee('data-bs-theme="light"', false);
    }

    public function test_login_page_has_no_language_switcher(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('href="'.route('locale.update', 'id').'"', false)
            ->assertDontSee('href="'.route('locale.update', 'en').'"', false);
    }

    public function test_login_page_is_indonesian_even_when_english_is_stored(): void
    {
        $this->withUnencryptedCookie('himasi_locale', 'en')
            ->withSession(['locale' => 'en'])
            ->get(route('auth.login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda')
            ->assertDontSee('Sign in to your account');
    }

    public function test_session_choice_takes_precedence_over_a_stale_cookie(): void
    {
        $user = $this->createUserWithPermissions(['profile.view']);

        $this->withUnencryptedCookie('himasi_locale', 'id')
            ->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Home')
            ->assertDontSee('Beranda');
    }
}
