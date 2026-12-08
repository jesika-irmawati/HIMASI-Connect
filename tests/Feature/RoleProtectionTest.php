<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class RoleProtectionTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * All permissions used by the role management module.
     *
     * @var array<int, string>
     */
    private const ROLE_PERMISSIONS = [
        'role.view',
        'role.create',
        'role.update',
        'role.delete',
        'role.assign-permission',
    ];

    /**
     * Create the Super User role with every role management permission.
     */
    private function superUserRole(): Role
    {
        return $this->createRoleWithPermissions(
            'Super User',
            self::ROLE_PERMISSIONS,
            true
        );
    }

    /**
     * Create an active Super User with every role management permission.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createSuperUser(array $attributes = []): User
    {
        return User::factory()
            ->forRole($this->superUserRole())
            ->create($attributes);
    }

    /**
     * Create an active Super User with exactly the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    private function createSuperUserWithPermissions(array $permissions): User
    {
        $role = $this->createRoleWithPermissions('Super User', $permissions, true);

        return User::factory()->forRole($role)->create();
    }

    /**
     * Return the sorted permission IDs attached to the role.
     *
     * @return array<int, int>
     */
    private function permissionIds(Role $role): array
    {
        return $role->permissions()
            ->pluck('permissions.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    public function test_super_user_role_cannot_be_deleted(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Super User',
        ]);
        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_super_user_permissions_cannot_be_replaced(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);
        $permission = $this->createPermission('forum.view');

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_super_user_permissions_cannot_be_cleared(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [],
            ])
            ->assertForbidden();

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_super_user_permissions_cannot_change_without_permissions_field(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [])
            ->assertForbidden();

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_super_user_permission_payload_manipulation_is_rejected(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);
        $permission = $this->createPermission('forum.view');

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id],
                'name' => 'Super User Baru',
                'is_system' => false,
            ])
            ->assertForbidden();

        $role->refresh();

        $this->assertSame('Super User', $role->name);
        $this->assertTrue($role->isSystem());
        $this->assertSame($before, $this->permissionIds($role));
    }

    public function test_non_super_user_with_all_role_permissions_cannot_manage_super_user(): void
    {
        $role = $this->superUserRole();
        $before = $this->permissionIds($role);
        $actor = $this->createUserWithPermissions(
            self::ROLE_PERMISSIONS,
            [],
            'Pengelola Peran'
        );
        $permission = $this->createPermission('forum.view');

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertForbidden();

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_super_user_without_required_permissions_cannot_manage_super_user(): void
    {
        $actor = $this->createSuperUserWithPermissions(['role.view']);
        $role = $actor->role;
        $before = $this->permissionIds($role);
        $permission = $this->createPermission('forum.view');

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertForbidden();

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_other_system_role_permissions_can_be_updated_but_role_cannot_be_deleted(): void
    {
        $actor = $this->createSuperUser();
        $role = $this->createRoleWithPermissions(
            'Pengurus',
            ['activity.view'],
            true
        );
        $permission = $this->createPermission('announcement.view');

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id],
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Hak akses peran berhasil diperbarui.');

        $this->assertSame(
            ['announcement.view'],
            $role->fresh()->permissions()->pluck('permissions.name')->all()
        );

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'is_system' => true,
        ]);
    }

    public function test_custom_role_can_still_be_deleted_with_its_permissions(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Dihapus']);
        $permission = $this->createPermission('forum.view');
        $role->permissions()->sync([$permission->id]);

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('status', 'Peran berhasil dihapus.');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
    }

    public function test_custom_role_permissions_can_still_be_cleared(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Izin']);
        $permission = $this->createPermission('forum.view');
        $role->permissions()->sync([$permission->id]);

        $this->actingAs($actor)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [],
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Hak akses peran berhasil diperbarui.');

        $this->assertSame(0, $role->fresh()->permissions()->count());
    }

    public function test_reserved_super_user_name_cannot_be_created(): void
    {
        $actor = $this->createSuperUser();

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), [
                'name' => 'Super User',
                'description' => 'Percobaan membuat peran cadangan.',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame(
            1,
            Role::query()->where('name', 'Super User')->count()
        );
    }

    public function test_custom_role_cannot_be_renamed_to_super_user(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Lama']);

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $role), [
                'name' => 'Super User',
                'description' => 'Percobaan mengganti nama peran.',
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Panitia Lama',
        ]);
    }
}
