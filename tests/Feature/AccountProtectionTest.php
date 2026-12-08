<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AccountProtectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class AccountProtectionTest extends TestCase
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
        $role = Role::factory()->create(['name' => 'Anggota']);

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Build a valid update-user payload for the given account.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(User $target, array $overrides = []): array
    {
        return array_merge([
            'name' => $target->name,
            'email' => $target->email,
            'nim' => $target->nim,
            'no_hp' => $target->no_hp,
            'prodi' => $target->prodi,
            'role_id' => $target->role_id,
            'position' => $target->position,
        ], $overrides);
    }

    /**
     * Count the active accounts that hold the Super User role.
     */
    private function activeSuperUserCount(): int
    {
        $role = Role::query()->where('name', 'Super User')->firstOrFail();

        return User::query()
            ->where('role_id', $role->id)
            ->where('is_active', true)
            ->count();
    }

    public function test_super_user_can_demote_another_super_user_and_one_remains(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createSuperUser();
        $memberRole = Role::factory()->create(['name' => 'Anggota Demosi']);

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), $this->updatePayload($target, [
                'role_id' => $memberRole->id,
            ]))
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHas('status', 'Data pengguna berhasil diperbarui.');

        $this->assertSame($memberRole->id, $target->fresh()->role_id);
        $this->assertSame(1, $this->activeSuperUserCount());
        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_super_user_can_deactivate_another_super_user_and_one_remains(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createSuperUser();

        $this->actingAs($actor)
            ->patch(route('admin.users.toggle-active', $target))
            ->assertRedirect()
            ->assertSessionHas('status', 'Akun pengguna berhasil dinonaktifkan.');

        $this->assertFalse($target->fresh()->is_active);
        $this->assertSame(1, $this->activeSuperUserCount());
        $this->assertTrue($actor->fresh()->is_active);
    }

    public function test_super_user_can_promote_user_to_super_user(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createMember();
        $superUserRole = Role::query()->where('name', 'Super User')->firstOrFail();

        $this->actingAs($actor)
            ->put(route('admin.users.update', $target), $this->updatePayload($target, [
                'role_id' => $superUserRole->id,
            ]))
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHas('status', 'Data pengguna berhasil diperbarui.');

        $this->assertSame($superUserRole->id, $target->fresh()->role_id);
        $this->assertSame(2, $this->activeSuperUserCount());
    }

    public function test_super_user_can_reactivate_inactive_super_user(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createSuperUser(['is_active' => false]);

        $this->actingAs($actor)
            ->patch(route('admin.users.toggle-active', $target))
            ->assertRedirect()
            ->assertSessionHas('status', 'Akun pengguna berhasil diaktifkan.');

        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame(2, $this->activeSuperUserCount());
    }

    public function test_toggle_guard_error_is_flashed(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createMember();

        $this->mock(AccountProtectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('toggleActive')
                ->once()
                ->andThrow(ValidationException::withMessages([
                    'is_active' => __('auth.last_super_user'),
                ]));
        });

        $this->actingAs($actor)
            ->from(route('admin.users.show', $target))
            ->patch(route('admin.users.toggle-active', $target))
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHas('error', __('auth.last_super_user'));

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_update_guard_error_is_shown_on_role_field(): void
    {
        $actor = $this->createSuperUser();
        $target = $this->createMember();

        $this->mock(AccountProtectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('updateAccount')
                ->once()
                ->andThrow(ValidationException::withMessages([
                    'role_id' => __('auth.last_super_user'),
                ]));
        });

        $this->actingAs($actor)
            ->from(route('admin.users.edit', $target))
            ->put(route('admin.users.update', $target), $this->updatePayload($target))
            ->assertRedirect(route('admin.users.edit', $target))
            ->assertSessionHasErrors('role_id');

        $this->assertSame(
            __('auth.last_super_user'),
            session('errors')->first('role_id')
        );
        $this->assertSame($target->role_id, $target->fresh()->role_id);
    }
}
