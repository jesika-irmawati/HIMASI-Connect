<?php

namespace Tests\Feature\Services;

use App\Models\Role;
use App\Models\User;
use App\Services\RoleProtectionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class RoleProtectionServiceTest extends TestCase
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

    private RoleProtectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(RoleProtectionService::class);
    }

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
     * Create an active Super User.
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
     * Assert that a service callback is rejected by authorization.
     */
    private function assertDenied(callable $callback): void
    {
        try {
            $callback();
        } catch (AuthorizationException) {
            return;
        }

        $this->fail('AuthorizationException tidak dilempar.');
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

    public function test_delete_rejects_super_user_role_and_keeps_permissions(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $role->permissions()->attach($this->createPermission('forum.view')->id);
        $before = $this->permissionIds($role);

        $this->assertDenied(fn () => $this->service->delete($actor, $role));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_delete_rejects_other_system_role(): void
    {
        $actor = $this->createSuperUser();
        $role = $this->createRoleWithPermissions(
            'Pengurus',
            ['activity.view'],
            true
        );

        $this->assertDenied(fn () => $this->service->delete($actor, $role));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame(['activity.view'], $this->permissionNames($role->fresh()));
    }

    public function test_delete_rejects_role_assigned_to_a_user(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Digunakan']);
        User::factory()->forRole($role)->create();

        $this->assertDenied(fn () => $this->service->delete($actor, $role));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_delete_removes_custom_role_and_detaches_permissions(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Dihapus']);
        $permission = $this->createPermission('forum.view');
        $role->permissions()->sync([$permission->id]);

        $this->service->delete($actor, $role);

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
    }

    public function test_delete_refetches_actor_after_lock(): void
    {
        $actor = $this->createSuperUser();
        $target = Role::factory()->create(['name' => 'Panitia Sasaran']);
        $memberRole = Role::factory()->create(['name' => 'Anggota']);

        User::query()
            ->whereKey($actor->getKey())
            ->update(['role_id' => $memberRole->id]);

        $this->assertDenied(fn () => $this->service->delete($actor, $target));

        $this->assertDatabaseHas('roles', ['id' => $target->id]);
    }

    public function test_delete_refetches_role_after_lock(): void
    {
        $actor = $this->createSuperUser();
        $target = Role::factory()->create([
            'name' => 'Panitia Menjadi Sistem',
            'is_system' => false,
        ]);

        Role::query()
            ->whereKey($target->getKey())
            ->update(['is_system' => true]);

        $this->assertDenied(fn () => $this->service->delete($actor, $target));

        $this->assertDatabaseHas('roles', [
            'id' => $target->id,
            'is_system' => true,
        ]);
    }

    public function test_permissions_cannot_be_replaced_on_super_user_role(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);
        $permission = $this->createPermission('forum.view');

        $this->assertDenied(fn () => $this->service->syncPermissions(
            $actor,
            $role,
            [$permission->id]
        ));

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_empty_permissions_cannot_clear_super_user_role(): void
    {
        $actor = $this->createSuperUser();
        $role = $actor->role;
        $before = $this->permissionIds($role);

        $this->assertDenied(fn () => $this->service->syncPermissions(
            $actor,
            $role,
            []
        ));

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_other_system_role_permissions_can_be_replaced_and_cleared(): void
    {
        $actor = $this->createSuperUser();
        $role = $this->createRoleWithPermissions(
            'Pengurus',
            ['activity.view'],
            true
        );
        $permission = $this->createPermission('announcement.view');

        $this->service->syncPermissions($actor, $role, [$permission->id]);

        $this->assertSame(['announcement.view'], $this->permissionNames($role->fresh()));

        $this->service->syncPermissions($actor, $role, []);

        $this->assertSame([], $this->permissionNames($role->fresh()));
    }

    public function test_custom_role_permissions_can_be_replaced_and_cleared(): void
    {
        $actor = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Izin']);
        $first = $this->createPermission('forum.view');
        $second = $this->createPermission('activity.view');
        $role->permissions()->sync([$first->id]);

        $this->service->syncPermissions($actor, $role, [$second->id]);

        $this->assertSame(['activity.view'], $this->permissionNames($role->fresh()));

        $this->service->syncPermissions($actor, $role, []);

        $this->assertSame([], $this->permissionNames($role->fresh()));
    }

    public function test_permissions_refetch_actor_after_lock(): void
    {
        $actor = $this->createSuperUser();
        $role = $this->createRoleWithPermissions(
            'Pengurus',
            ['activity.view'],
            true
        );
        $memberRole = Role::factory()->create(['name' => 'Anggota']);
        $before = $this->permissionIds($role);

        User::query()
            ->whereKey($actor->getKey())
            ->update(['role_id' => $memberRole->id]);

        $permission = $this->createPermission('announcement.view');

        $this->assertDenied(fn () => $this->service->syncPermissions(
            $actor,
            $role,
            [$permission->id]
        ));

        $this->assertSame($before, $this->permissionIds($role->fresh()));
    }

    public function test_non_super_user_with_all_role_permissions_is_denied(): void
    {
        $actor = $this->createUserWithPermissions(
            self::ROLE_PERMISSIONS,
            [],
            'Pengelola Peran'
        );
        $role = Role::factory()->create(['name' => 'Panitia']);
        $permission = $this->createPermission('forum.view');

        $this->assertDenied(fn () => $this->service->delete($actor, $role));
        $this->assertDenied(fn () => $this->service->syncPermissions(
            $actor,
            $role,
            [$permission->id]
        ));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame([], $this->permissionIds($role->fresh()));
    }

    public function test_actor_without_required_permission_is_denied(): void
    {
        $actor = $this->createUserWithPermissions(
            ['role.view'],
            [],
            'Super User'
        );
        $role = Role::factory()->create(['name' => 'Panitia']);
        $permission = $this->createPermission('forum.view');

        $this->assertDenied(fn () => $this->service->delete($actor, $role));
        $this->assertDenied(fn () => $this->service->syncPermissions(
            $actor,
            $role,
            [$permission->id]
        ));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertSame([], $this->permissionIds($role->fresh()));
    }

    /**
     * Return the sorted permission names attached to the role.
     *
     * @return array<int, string>
     */
    private function permissionNames(Role $role): array
    {
        return $role->permissions()
            ->orderBy('permissions.name')
            ->pluck('permissions.name')
            ->all();
    }
}
