<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuthLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_shared_layout_and_himasi_branding(): void
    {
        $logo = asset('images/branding/LOGO HIMASI.png');
        $photo = asset('images/branding/FOTO HIMASI.jpg');

        $this->assertFileExists(public_path('images/branding/LOGO HIMASI.png'));
        $this->assertFileExists(public_path('images/branding/FOTO HIMASI.jpg'));

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee($logo, false)
            ->assertSee($photo, false)
            ->assertSee('auth-hero-logo', false)
            ->assertSee('auth-hero-photo', false)
            ->assertSee('auth-brand-logo', false)
            ->assertSee('class="col-12 col-lg-6"', false)
            ->assertSee('Masuk ke akun Anda')
            ->assertSee('Email atau NIM')
            ->assertSee('Ingat saya')
            ->assertSee('Lupa kata sandi?')
            ->assertDontSee('d-none d-lg-block', false);
    }

    public function test_forgot_password_page_uses_the_same_branding(): void
    {
        $this->get(route('auth.password.request'))
            ->assertOk()
            ->assertSee(asset('images/branding/LOGO HIMASI.png'), false)
            ->assertSee(asset('images/branding/FOTO HIMASI.jpg'), false)
            ->assertSee('Lupa kata sandi?');
    }

    public function test_auth_views_extend_shared_layout_without_duplicate_shell(): void
    {
        foreach (File::allFiles(resource_path('views/auth')) as $view) {
            $source = (string) file_get_contents($view->getPathname());

            $this->assertStringContainsString("@extends('layouts.auth')", $source);
            $this->assertStringNotContainsString('<!DOCTYPE html>', $source);
            $this->assertStringNotContainsString('@vite(', $source);
            $this->assertStringNotContainsString('auth.google', $source);
        }

        $login = (string) file_get_contents(resource_path('views/auth/login.blade.php'));
        $this->assertStringContainsString("@section('google')", $login);
    }
}
