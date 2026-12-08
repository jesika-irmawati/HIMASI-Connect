<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RoleProtectionService
{
    /**
     * The role name reserved for full system administrators.
     */
    private const SUPER_USER_ROLE = 'Super User';

    /**
     * Delete a role only when it is a custom role without assigned users.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function delete(User $actor, Role $role): void
    {
        DB::transaction(function () use ($actor, $role): void {
            $lockedRole = $this->lockRole($role);
            $lockedActor = $this->lockActor($actor);

            if (! $lockedActor->can('delete', $lockedRole)) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            if ($lockedRole->isSystem()
                || $lockedRole->name === self::SUPER_USER_ROLE
                || $lockedRole->users()->exists()
            ) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            $lockedRole->permissions()->detach();
            $lockedRole->delete();
        }, 3);
    }

    /**
     * Synchronise a role's permissions while keeping Super User locked.
     *
     * Empty payloads are valid for custom and other system roles, but never
     * for the Super User role.
     *
     * @param  array<int, int|string>  $permissionIds
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function syncPermissions(User $actor, Role $role, array $permissionIds): void
    {
        DB::transaction(function () use ($actor, $role, $permissionIds): void {
            $lockedRole = $this->lockRole($role);
            $lockedActor = $this->lockActor($actor);

            if (! $lockedActor->can('assignPermission', $lockedRole)) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            if ($lockedRole->name === self::SUPER_USER_ROLE) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            $lockedRole->permissions()->sync(
                array_values(array_map('intval', $permissionIds))
            );
        }, 3);
    }

    /**
     * Re-fetch and lock the role after the transaction has started.
     */
    private function lockRole(Role $role): Role
    {
        return Role::query()
            ->whereKey($role->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Re-fetch and lock the actor after the role row has been locked.
     */
    private function lockActor(User $actor): User
    {
        return User::query()
            ->whereKey($actor->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }
}
