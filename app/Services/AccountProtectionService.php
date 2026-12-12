<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountProtectionService
{
    /**
     * The role name reserved for full system administrators.
     */
    private const SUPER_USER_ROLE = 'Super User';

    /**
     * Fields that may be changed through account updates.
     *
     * @var array<int, string>
     */
    private const UPDATABLE_FIELDS = [
        'name',
        'email',
        'nim/nip',
        'no_hp',
        'prodi',
        'role_id',
        'position',
    ];

    /**
     * Update an account while preserving at least one active Super User.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function updateAccount(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $superUserRole = $this->lockSuperUserRole();

            [$lockedActor, $lockedTarget] = $this->lockUsers($actor, $target);

            if (! $lockedActor->can('update', $lockedTarget)) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            $payload = Arr::only($data, self::UPDATABLE_FIELDS);
            $currentRoleId = $lockedTarget->role_id !== null
                ? (int) $lockedTarget->role_id
                : null;
            $requestedRoleId = $this->requestedRoleId($payload, $currentRoleId);
            $newRoleId = $lockedActor->is($lockedTarget)
                ? $currentRoleId
                : $requestedRoleId;

            if ($newRoleId !== $currentRoleId) {
                $this->assertRoleExists($newRoleId);
            }

            $this->assertCanChangeRoleWithRole($lockedTarget, $newRoleId, $superUserRole);

            $payload['role_id'] = $newRoleId;

            $lockedTarget->update($payload);

            return $lockedTarget;
        }, 3);
    }

    /**
     * Toggle an account's active status while preserving at least one active Super User.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function toggleActive(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $superUserRole = $this->lockSuperUserRole();

            [$lockedActor, $lockedTarget] = $this->lockUsers($actor, $target);

            if (! $lockedActor->can('toggleActive', $lockedTarget)) {
                throw new AuthorizationException(__('auth.forbidden'));
            }

            $this->assertCanDeactivateWithRole($lockedTarget, $superUserRole);

            $lockedTarget->update([
                'is_active' => ! $lockedTarget->is_active,
            ]);

            return $lockedTarget;
        }, 3);
    }

    /**
     * Ensure demoting the target would not remove the last active Super User.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function assertCanChangeRole(User $target, ?int $newRoleId): void
    {
        $this->assertCanChangeRoleWithRole($target, $newRoleId, $this->superUserRole());
    }

    /**
     * Ensure deactivating the target would not remove the last active Super User.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function assertCanDeactivate(User $target): void
    {
        $this->assertCanDeactivateWithRole($target, $this->superUserRole());
    }

    /**
     * Check the role-change invariant against the locked Super User role.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function assertCanChangeRoleWithRole(
        User $target,
        ?int $newRoleId,
        Role $superUserRole
    ): void {
        $currentRoleId = $target->role_id !== null
            ? (int) $target->role_id
            : null;

        if ($currentRoleId !== (int) $superUserRole->getKey()
            || ! $target->is_active
            || $newRoleId === $currentRoleId
        ) {
            return;
        }

        if ($this->otherActiveSuperUserCount($target, $superUserRole) === 0) {
            throw ValidationException::withMessages([
                'role_id' => __('auth.last_super_user'),
            ]);
        }
    }

    /**
     * Check the deactivation invariant against the locked Super User role.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function assertCanDeactivateWithRole(User $target, Role $superUserRole): void
    {
        if (! $target->is_active
            || (int) $target->role_id !== (int) $superUserRole->getKey()
        ) {
            return;
        }

        if ($this->otherActiveSuperUserCount($target, $superUserRole) === 0) {
            throw ValidationException::withMessages([
                'is_active' => __('auth.last_super_user'),
            ]);
        }
    }

    /**
     * Count active Super Users other than the target.
     */
    private function otherActiveSuperUserCount(User $target, Role $superUserRole): int
    {
        return User::query()
            ->where('role_id', $superUserRole->getKey())
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->lockForUpdate()
            ->get(['id'])
            ->count();
    }

    /**
     * Resolve the requested role, preserving the current role when omitted.
     *
     * @param  array<string, mixed>  $payload
     */
    private function requestedRoleId(array $payload, ?int $currentRoleId): ?int
    {
        if (! array_key_exists('role_id', $payload)
            || $payload['role_id'] === null
            || $payload['role_id'] === ''
        ) {
            return $currentRoleId;
        }

        return (int) $payload['role_id'];
    }

    /**
     * Ensure a new role exists before assigning it.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    private function assertRoleExists(?int $roleId): void
    {
        if ($roleId === null) {
            return;
        }

        if (! Role::query()->whereKey($roleId)->exists()) {
            throw ValidationException::withMessages([
                'role_id' => __('Peran pengguna yang dipilih tidak ditemukan.'),
            ]);
        }
    }

    /**
     * Lock the Super User role row as the mutation mutex.
     */
    private function lockSuperUserRole(): Role
    {
        return Role::query()
            ->where('name', self::SUPER_USER_ROLE)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Re-fetch the actor and target after the mutex has been acquired.
     *
     * @return array{0: User, 1: User}
     */
    private function lockUsers(User $actor, User $target): array
    {
        $lockedActor = User::query()
            ->whereKey($actor->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $lockedTarget = $lockedActor->is($target)
            ? $lockedActor
            : User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

        return [$lockedActor, $lockedTarget];
    }

    /**
     * Resolve the Super User role for public invariant checks.
     */
    private function superUserRole(): Role
    {
        return Role::query()
            ->where('name', self::SUPER_USER_ROLE)
            ->firstOrFail();
    }
}
