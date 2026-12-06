<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
     * Determine whether the user can view the role list.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageRoles($user, 'role.view');
    }

    /**
     * Determine whether the user can view the given role.
     */
    public function view(User $user, Role $role): bool
    {
        return $this->canManageRoles($user, 'role.view');
    }

    /**
     * Determine whether the user can create a role.
     */
    public function create(User $user): bool
    {
        return $this->canManageRoles($user, 'role.create');
    }

    /**
     * Determine whether the user can update the given role.
     */
    public function update(User $user, Role $role): bool
    {
        return $this->canManageRoles($user, 'role.update');
    }

    /**
     * Determine whether the user can delete the given role.
     */
    public function delete(User $user, Role $role): bool
    {
        return $this->canManageRoles($user, 'role.delete')
            && ! $this->isProtectedRole($role)
            && $role->users()->doesntExist();
    }

    /**
     * Determine whether the user can map permissions to the given role.
     */
    public function assignPermission(User $user, Role $role): bool
    {
        return $this->canManageRoles($user, 'role.assign-permission')
            && ! $this->isSuperUserRole($role);
    }

    /**
     * Check the shared Super User and permission requirements.
     */
    private function canManageRoles(User $user, string $permission): bool
    {
        return $user->isActive()
            && $user->isSuperUser()
            && $user->hasPermission($permission);
    }

    /**
     * Determine whether the role is a protected system role.
     */
    private function isProtectedRole(Role $role): bool
    {
        return $role->isSystem() || $this->isSuperUserRole($role);
    }

    /**
     * Determine whether the role is the Super User role.
     */
    private function isSuperUserRole(Role $role): bool
    {
        return $role->name === 'Super User';
    }
}
