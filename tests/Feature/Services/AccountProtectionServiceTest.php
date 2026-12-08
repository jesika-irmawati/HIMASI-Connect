<?php

namespace Tests\Feature\Services;

use App\Models\Role;
use App\Models\User;
use App\Services\AccountProtectionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class AccountProtectionServiceTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * All permissions used by the user management module.
     *
     * @var array<int, string>
     */
    private const USER_PERMISSIONS = [
        'user.view',
        'user.create',
        'user.update',
        'user.toggle-active',
        'user.reset-password',
    ];

    private AccountProtectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(AccountProtectionService::class);
    }

    /**
     * Create the Super User role with every user management permission.
     */
    private function superUserRole(): Role
    {
        return $this->createRoleWithPermissions(
            'Super User',
            self::USER_PERMISSIONS,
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
     * Create a regular member account.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createMember(array $attributes = []): User
    {
        $role = $this->createRoleWithPermissions('Anggota', []);

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Assert that a guard callback reports a validation error on the field.
     */
    private function assertGuardMessage(string $field, callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertSame(
                __('auth.last_super_user'),
                $exception->validator->errors()->first($field)
            );

            return;
        }

        $this->fail("ValidationException untuk field {$field} tidak dilempar.");
    }

    public function test_update_account_uses_update_ability_inside_transaction(): void
    {
        $actor = $this->createUserWithPermissions(
            ['user.toggle-active'],
            [],
            'Super User'
        );
        $target = $this->createMember();

        $this->expectException(AuthorizationException::class);

        $this->service->updateAccount($actor, $target, [
            'name' => 'Tidak Boleh Diubah',
            'role_id' => $target->role_id,
        ]);
    }

    public function test_toggle_active_uses_toggle_active_ability_inside_transaction(): void
    {
        $actor = $this->createUserWithPermissions(
            ['user.update'],
            [],
            'Super User'
        );
        $target = $this->createMember();

        $this->expectException(AuthorizationException::class);

        $this->service->toggleActive($actor, $target);
    }

    public function test_update_account_refetches_actor_after_lock(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();
        $memberRole = Role::factory()->create();

        User::query()
            ->whereKey($actor->getKey())
            ->update(['role_id' => $memberRole->id]);

        $this->expectException(AuthorizationException::class);

        $this->service->updateAccount($actor, $target, [
            'name' => 'Tidak Boleh Diubah',
            'role_id' => $memberRole->id,
        ]);
    }

    public function test_toggle_active_refetches_actor_after_lock(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();

        User::query()
            ->whereKey($actor->getKey())
            ->update(['is_active' => false]);

        $this->expectException(AuthorizationException::class);

        $this->service->toggleActive($actor, $target);
    }

    public function test_toggle_active_uses_fresh_target_status(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();

        User::query()
            ->whereKey($target->getKey())
            ->update(['is_active' => false]);

        $result = $this->service->toggleActive($actor, $target);

        $this->assertTrue($result->is_active);
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_update_account_preserves_own_role(): void
    {
        $actor = $this->createSuperUser();
        $memberRole = Role::factory()->create();

        $result = $this->service->updateAccount($actor, $actor, [
            'name' => 'Nama Super User Baru',
            'role_id' => $memberRole->id,
        ]);

        $this->assertSame($actor->role_id, $result->role_id);
        $this->assertSame('Nama Super User Baru', $result->name);
        $this->assertSame($actor->role_id, $actor->fresh()->role_id);
    }

    public function test_update_account_preserves_role_when_payload_omits_role_id(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createMember();

        $result = $this->service->updateAccount($actor, $target, [
            'name' => 'Nama Tanpa Peran',
        ]);

        $this->assertSame($target->role_id, $result->role_id);
        $this->assertSame('Nama Tanpa Peran', $target->fresh()->name);
    }

    public function test_toggle_active_rejects_own_account(): void
    {
        $actor = $this->createSuperUser();

        try {
            $this->service->toggleActive($actor, $actor);
            $this->fail('Penonaktifan akun sendiri seharusnya ditolak.');
        } catch (AuthorizationException) {
            // Expected: the policy forbids self-deactivation.
        }

        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_guard_rejects_demoting_last_active_super_user(): void
    {
        $target = $this->createSuperUser();
        $memberRole = Role::factory()->create();

        $this->assertGuardMessage('role_id', function () use ($target, $memberRole): void {
            $this->service->assertCanChangeRole($target, $memberRole->id);
        });

        $this->assertSame($target->role_id, $target->fresh()->role_id);
    }

    public function test_guard_rejects_deactivating_last_active_super_user(): void
    {
        $target = $this->createSuperUser();

        $this->assertGuardMessage('is_active', function () use ($target): void {
            $this->service->assertCanDeactivate($target);
        });

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_guard_allows_change_when_another_active_super_user_exists(): void
    {
        $superUserRole = $this->superUserRole();
        $target = User::factory()->forRole($superUserRole)->create();
        User::factory()->forRole($superUserRole)->create();
        $memberRole = Role::factory()->create();

        $this->service->assertCanChangeRole($target, $memberRole->id);

        $this->assertSame(
            2,
            User::query()
                ->where('role_id', $superUserRole->id)
                ->where('is_active', true)
                ->count()
        );
    }

    public function test_guard_ignores_inactive_super_user(): void
    {
        $superUserRole = $this->superUserRole();
        $target = User::factory()
            ->forRole($superUserRole)
            ->create(['is_active' => false]);

        $this->service->assertCanChangeRole($target, $superUserRole->id);
        $this->service->assertCanDeactivate($target);

        $this->assertFalse($target->fresh()->is_active);
        $this->assertSame($superUserRole->id, $target->fresh()->role_id);
    }

    public function test_guard_ignores_non_super_user(): void
    {
        $this->superUserRole();
        $target = $this->createMember();
        $otherRole = Role::factory()->create();

        $this->service->assertCanChangeRole($target, $otherRole->id);
        $this->service->assertCanDeactivate($target);

        $this->assertSame($target->role_id, $target->fresh()->role_id);
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_mutual_demotion_leaves_one_active_super_user(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();
        $memberRole = Role::factory()->create();

        $this->service->updateAccount($actor, $target, [
            'role_id' => $memberRole->id,
        ]);

        try {
            $this->service->updateAccount($target, $actor, [
                'role_id' => $memberRole->id,
            ]);
            $this->fail('Aktor yang sudah diturunkan seharusnya ditolak.');
        } catch (AuthorizationException) {
            // Expected: the actor is re-fetched and no longer allowed.
        }

        $this->assertSame($superUserRole->id, $actor->fresh()->role_id);
        $this->assertSame(
            1,
            User::query()
                ->where('role_id', $superUserRole->id)
                ->where('is_active', true)
                ->count()
        );
    }

    public function test_mutual_deactivation_leaves_one_active_super_user(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();

        $this->service->toggleActive($actor, $target);

        try {
            $this->service->toggleActive($target, $actor);
            $this->fail('Aktor yang sudah dinonaktifkan seharusnya ditolak.');
        } catch (AuthorizationException) {
            // Expected: the actor is re-fetched and no longer active.
        }

        $this->assertTrue($actor->fresh()->is_active);
        $this->assertSame(
            1,
            User::query()
                ->where('role_id', $superUserRole->id)
                ->where('is_active', true)
                ->count()
        );
    }

    public function test_blocked_change_does_not_modify_target(): void
    {
        $superUserRole = $this->superUserRole();
        $actor = User::factory()->forRole($superUserRole)->create();
        $target = User::factory()->forRole($superUserRole)->create();
        $memberRole = Role::factory()->create();

        User::query()
            ->whereKey($actor->getKey())
            ->update(['role_id' => $memberRole->id]);

        try {
            $this->service->updateAccount($actor, $target, [
                'name' => 'Tidak Boleh Diubah',
                'role_id' => $memberRole->id,
            ]);
            $this->fail('Aktor yang sudah diturunkan seharusnya ditolak.');
        } catch (AuthorizationException) {
            // Expected: the actor is re-fetched and no longer allowed.
        }

        $target->refresh();

        $this->assertNotSame('Tidak Boleh Diubah', $target->name);
        $this->assertSame($superUserRole->id, $target->role_id);
        $this->assertTrue($target->is_active);
    }
}
