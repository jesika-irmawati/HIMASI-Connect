<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_from_landing_route_to_login(): void
    {
        $this->get('/')->assertRedirect(route('auth.login'));
    }
}
