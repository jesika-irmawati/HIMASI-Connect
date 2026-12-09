<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class InteractsWithPermissionsTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_helper_creates_role_with_exact_permissions(): void
    {
        $role = $this->createRoleWithPermissions(
            'Pengurus Uji',
            ['forum.view', 'voting.vote'],
            true
        );

        $this->assertTrue($role->isSystem());
        $this->assertSame(2, $role->permissions()->count());
        $this->assertTrue($role->permissions->contains('name', 'forum.view'));
        $this->assertTrue($role->permissions->contains('name', 'voting.vote'));
    }

    public function test_helper_synchronises_permissions_when_called_again(): void
    {
        $first = $this->createRoleWithPermissions('Anggota Uji', ['forum.view']);
        $second = $this->createRoleWithPermissions('Anggota Uji', ['voting.vote']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $second->permissions()->count());
        $this->assertTrue($second->permissions->contains('name', 'voting.vote'));
        $this->assertFalse($second->permissions->contains('name', 'forum.view'));
    }

    public function test_helper_creates_user_with_role_and_permissions(): void
    {
        $user = $this->createUserWithPermissions(['forum.view'], ['name' => 'Pengguna Uji']);

        $this->assertSame('Pengguna Uji', $user->name);
        $this->assertInstanceOf(Role::class, $user->role);
        $this->assertSame('Anggota', $user->role->name);
        $this->assertTrue($user->hasPermission('forum.view'));
        $this->assertFalse($user->hasPermission('forum.create'));
    }

    public function test_helper_creates_user_for_existing_role_without_changing_permissions(): void
    {
        $role = $this->createRoleWithPermissions('Pembina Uji', ['voting.result']);
        $user = $this->createUserWithRole('Pembina Uji');

        $this->assertTrue($user->role->is($role));
        $this->assertTrue($user->hasPermission('voting.result'));
    }
}
