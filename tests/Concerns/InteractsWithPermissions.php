<?php

namespace Tests\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

trait InteractsWithPermissions
{
    /**
     * Create or update a role and synchronise the given permissions.
     *
     * @param  array<int, string>  $permissionNames
     */
    protected function createRoleWithPermissions(
        string $name,
        array $permissionNames = [],
        bool $isSystem = false
    ): Role {
        $role = Role::firstOrCreate(
            ['name' => $name],
            [
                'description' => "Peran pengujian {$name}.",
                'is_system' => $isSystem,
            ]
        );

        if ($isSystem && ! $role->is_system) {
            $role->update(['is_system' => true]);
        }

        $permissionIds = array_map(
            fn (string $permissionName): int => $this->createPermission($permissionName)->id,
            $permissionNames
        );

        $role->permissions()->sync($permissionIds);

        return $role->load('permissions');
    }

    /**
     * Create a permission when it does not exist yet.
     */
    protected function createPermission(string $name, string $groupName = 'Pengujian'): Permission
    {
        return Permission::firstOrCreate(
            ['name' => $name],
            [
                'label' => $name,
                'group_name' => $groupName,
                'description' => null,
            ]
        );
    }

    /**
     * Create a user assigned to a role without changing that role's permissions.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createUserWithRole(string $roleName, array $attributes = []): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName],
            [
                'description' => "Peran pengujian {$roleName}.",
                'is_system' => false,
            ]
        );

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Create a user whose role has exactly the given permissions.
     *
     * @param  array<int, string>  $permissionNames
     * @param  array<string, mixed>  $attributes
     */
    protected function createUserWithPermissions(
        array $permissionNames,
        array $attributes = [],
        string $roleName = 'Anggota'
    ): User {
        $role = $this->createRoleWithPermissions($roleName, $permissionNames);

        return User::factory()->forRole($role)->create($attributes);
    }
}
