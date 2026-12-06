<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the user list.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageUsers($user, 'user.view');
    }

    /**
     * Determine whether the user can view the given account.
     */
    public function view(User $user, User $target): bool
    {
        return $this->canManageUsers($user, 'user.view');
    }

    /**
     * Determine whether the user can create an account.
     */
    public function create(User $user): bool
    {
        return $this->canManageUsers($user, 'user.create');
    }

    /**
     * Determine whether the user can update the given account.
     */
    public function update(User $user, User $target): bool
    {
        return $this->canManageUsers($user, 'user.update');
    }

    /**
     * Determine whether the user can activate or deactivate the given account.
     */
    public function toggleActive(User $user, User $target): bool
    {
        return $this->canManageUsers($user, 'user.toggle-active')
            && ! $user->is($target);
    }

    /**
     * Determine whether the user can send a password reset link to the account.
     */
    public function resetPassword(User $user, User $target): bool
    {
        return $this->canManageUsers($user, 'user.reset-password');
    }

    /**
     * Check the shared Super User and permission requirements.
     */
    private function canManageUsers(User $user, string $permission): bool
    {
        return $user->isActive()
            && $user->isSuperUser()
            && $user->hasPermission($permission);
    }
}
