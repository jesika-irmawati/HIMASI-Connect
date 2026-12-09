<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ThemeModeTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_all_layouts_bootstrap_the_theme_before_styles_load(): void
    {
        $init = (string) file_get_contents(resource_path('views/partials/theme-init.blade.php'));

        $this->assertStringContainsString("localStorage.getItem('himasi-theme')", $init);
        $this->assertStringContainsString('prefers-color-scheme: dark', $init);
        $this->assertStringContainsString("setAttribute('data-bs-theme'", $init);

        foreach (['layouts/app.blade.php', 'layouts/auth.blade.php', 'errors/layout.blade.php'] as $layout) {
            $source = (string) file_get_contents(resource_path('views/'.$layout));

            $this->assertStringContainsString('data-bs-theme="light"', $source);
            $this->assertStringContainsString("@include('partials.theme-init')", $source);
        }

        $errorLayout = (string) file_get_contents(resource_path('views/errors/layout.blade.php'));
        $this->assertStringContainsString('html[data-bs-theme="dark"] .error-card', $errorLayout);
    }

    public function test_theme_toggle_sits_between_bell_and_profile_menu(): void
    {
        $user = $this->createUserWithPermissions(['notification.view', 'profile.view']);

        $content = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-bs-theme="light"', false)
            ->getContent();

        $bell = strpos($content, 'id="notificationIndicator"');
        $toggle = strpos($content, 'id="themeToggle"');
        $profile = strpos($content, 'aria-label="Menu akun');

        $this->assertNotFalse($bell);
        $this->assertNotFalse($toggle);
        $this->assertNotFalse($profile);
        $this->assertLessThan($toggle, $bell);
        $this->assertLessThan($profile, $toggle);
        $this->assertStringContainsString('bi bi-moon', $content);
    }

    public function test_theme_script_persists_preference_and_follows_system_when_unset(): void
    {
        $script = (string) file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("const THEME_KEY = 'himasi-theme'", $script);
        $this->assertStringContainsString("setAttribute('data-bs-theme', next)", $script);
        $this->assertStringContainsString('localStorage.setItem(THEME_KEY, next)', $script);
        $this->assertStringContainsString('prefers-color-scheme: dark', $script);
        $this->assertStringContainsString('if (!storedTheme()', $script);
    }

    public function test_dark_theme_styles_are_defined_for_application_surfaces(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        foreach ([
            'html[data-bs-theme="dark"]',
            '.auth-page',
            '.app-header .navbar.bg-white',
            '.dashboard-card',
            '.calendar-day',
            '.alert-light',
        ] as $fragment) {
            $this->assertStringContainsString($fragment, $css);
        }
    }

    public function test_login_page_renders_with_theme_shell(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('data-bs-theme="light"', false)
            ->assertSee("localStorage.getItem('himasi-theme')", false);
    }
}
