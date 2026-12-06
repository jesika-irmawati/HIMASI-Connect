<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class PermissionGateTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_gate_allows_active_user_with_required_permission(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->assertTrue(Gate::forUser($user)->allows('permission', 'forum.view'));
        $this->assertTrue(Gate::forUser($user)->allows('permission', ['forum.view']));
    }

    public function test_gate_denies_active_user_without_required_permission(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->assertFalse(Gate::forUser($user)->allows('permission', 'forum.create'));
    }

    public function test_gate_requires_every_permission_when_multiple_are_given(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->assertFalse(
            Gate::forUser($user)->allows('permission', ['forum.view', 'forum.create'])
        );

        $manager = $this->createUserWithPermissions(
            ['forum.view', 'forum.create'],
            [],
            'Pengurus Uji'
        );

        $this->assertTrue(
            Gate::forUser($manager)->allows('permission', ['forum.view', 'forum.create'])
        );
    }

    public function test_gate_denies_guest(): void
    {
        $this->assertFalse(Gate::forUser(null)->allows('permission', 'forum.view'));
    }

    public function test_gate_denies_inactive_user_even_when_role_has_permission(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view'],
            ['is_active' => false]
        );

        $this->assertFalse(Gate::forUser($user)->allows('permission', 'forum.view'));
    }

    public function test_gate_denies_empty_permission_list(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->assertFalse(Gate::forUser($user)->allows('permission', []));
    }

    public function test_gate_does_not_grant_super_user_an_automatic_bypass(): void
    {
        $superUser = $this->createUserWithPermissions(['user.view'], [], 'Super User');

        $this->assertFalse(Gate::forUser($superUser)->allows('permission', 'forum.view'));
        $this->assertTrue(Gate::forUser($superUser)->allows('permission', 'user.view'));
    }

    public function test_blade_permission_directive_renders_content_for_authorized_user(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $this->actingAs($user);

        $rendered = Blade::render(<<<'BLADE'
@permission('forum.view')
Boleh
@endpermission
BLADE);

        $this->assertStringContainsString('Boleh', $rendered);
    }

    public function test_blade_permission_directive_hides_content_for_unauthorized_user(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $this->actingAs($user);

        $rendered = Blade::render(<<<'BLADE'
@permission('forum.create')
Boleh
@endpermission
BLADE);

        $this->assertStringNotContainsString('Boleh', $rendered);
    }

    public function test_blade_permission_directive_hides_content_for_guest(): void
    {
        $rendered = Blade::render(<<<'BLADE'
@permission('forum.view')
Boleh
@endpermission
BLADE);

        $this->assertStringNotContainsString('Boleh', $rendered);
    }

    public function test_blade_permission_directive_hides_content_for_inactive_user(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view'],
            ['is_active' => false]
        );
        $this->actingAs($user);

        $rendered = Blade::render(<<<'BLADE'
@permission('forum.view')
Boleh
@endpermission
BLADE);

        $this->assertStringNotContainsString('Boleh', $rendered);
    }

    public function test_blade_permission_directive_supports_else_and_unless(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $this->actingAs($user);

        $else = Blade::render(<<<'BLADE'
@permission('forum.create')
Buat
@else
Lihat
@endpermission
BLADE);

        $this->assertStringContainsString('Lihat', $else);
        $this->assertStringNotContainsString('Buat', $else);

        $elseif = Blade::render(<<<'BLADE'
@permission('forum.create')
Buat
@elsepermission('forum.view')
Lihat
@endpermission
BLADE);

        $this->assertStringContainsString('Lihat', $elseif);
        $this->assertStringNotContainsString('Buat', $elseif);

        $unless = Blade::render(<<<'BLADE'
@unlesspermission('forum.create')
Tidak Boleh
@endpermission
BLADE);

        $this->assertStringContainsString('Tidak Boleh', $unless);
    }

    public function test_blade_permission_directive_accepts_variadic_and_array_permissions(): void
    {
        $user = $this->createUserWithPermissions(
            ['forum.view', 'forum.create'],
            [],
            'Pengurus Uji'
        );
        $this->actingAs($user);

        $variadic = Blade::render(<<<'BLADE'
@permission('forum.view', 'forum.create')
Kelola
@endpermission
BLADE);

        $array = Blade::render(<<<'BLADE'
@permission(['forum.view', 'forum.create'])
Kelola
@endpermission
BLADE);

        $this->assertStringContainsString('Kelola', $variadic);
        $this->assertStringContainsString('Kelola', $array);
    }

    public function test_blade_permission_directive_requires_every_permission(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);
        $this->actingAs($user);

        $variadic = Blade::render(<<<'BLADE'
@permission('forum.view', 'forum.create')
Kelola
@endpermission
BLADE);

        $array = Blade::render(<<<'BLADE'
@permission(['forum.view', 'forum.create'])
Kelola
@endpermission
BLADE);

        $this->assertStringNotContainsString('Kelola', $variadic);
        $this->assertStringNotContainsString('Kelola', $array);
    }
}
