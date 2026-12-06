<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * All permissions used by the user management module.
     *
     * @return array<int, string>
     */
    private function allUserPermissions(): array
    {
        return [
            'user.view',
            'user.create',
            'user.update',
            'user.toggle-active',
            'user.reset-password',
        ];
    }

    /**
     * Create an active Super User with every user management permission.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createSuperUser(array $attributes = []): User
    {
        return $this->createUserWithPermissions(
            $this->allUserPermissions(),
            $attributes,
            'Super User'
        );
    }

    /**
     * Build a valid create-user payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $role = Role::factory()->create();

        return array_merge([
            'name' => 'Pengguna Baru',
            'email' => 'pengguna.baru@example.test',
            'nim' => '20241234',
            'no_hp' => '081234567890',
            'prodi' => 'Sistem Informasi',
            'role_id' => $role->id,
            'position' => 'Anggota Divisi',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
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

    public function test_admin_user_routes_are_registered_without_destroy(): void
    {
        $target = User::factory()->create();

        foreach ([
            'admin.users.index',
            'admin.users.create',
            'admin.users.store',
            'admin.users.show',
            'admin.users.edit',
            'admin.users.update',
            'admin.users.toggle-active',
            'admin.users.reset-password',
        ] as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} tidak terdaftar.");
        }

        $this->assertFalse(Route::has('admin.users.destroy'));

        $this->assertSame(url('/admin/users'), route('admin.users.index'));
        $this->assertSame(url('/admin/users/create'), route('admin.users.create'));
        $this->assertSame(url('/admin/users'), route('admin.users.store'));
        $this->assertSame(url('/admin/users/'.$target->id), route('admin.users.show', $target));
        $this->assertSame(url('/admin/users/'.$target->id.'/edit'), route('admin.users.edit', $target));
        $this->assertSame(url('/admin/users/'.$target->id), route('admin.users.update', $target));
        $this->assertSame(
            url('/admin/users/'.$target->id.'/toggle-active'),
            route('admin.users.toggle-active', $target)
        );
        $this->assertSame(
            url('/admin/users/'.$target->id.'/reset-password'),
            route('admin.users.reset-password', $target)
        );
    }

    public function test_guest_is_redirected_from_every_admin_user_route(): void
    {
        $target = User::factory()->create();
        $payload = $this->validPayload();

        $this->get(route('admin.users.index'))->assertRedirect(route('auth.login'));
        $this->get(route('admin.users.create'))->assertRedirect(route('auth.login'));
        $this->get(route('admin.users.show', $target))->assertRedirect(route('auth.login'));
        $this->get(route('admin.users.edit', $target))->assertRedirect(route('auth.login'));

        $this->post(route('admin.users.store'), $payload)->assertRedirect(route('auth.login'));
        $this->put(route('admin.users.update', $target), $payload)->assertRedirect(route('auth.login'));
        $this->patch(route('admin.users.toggle-active', $target))->assertRedirect(route('auth.login'));
        $this->post(route('admin.users.reset-password', $target))->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('users', 1);
    }

    public function test_inactive_user_is_logged_out_from_user_management(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_non_super_user_with_all_user_permissions_is_forbidden(): void
    {
        $manager = $this->createUserWithPermissions(
            $this->allUserPermissions(),
            [],
            'Pengelola Pengguna'
        );

        $target = $this->createUserWithRole('Anggota', [
            'name' => 'Anggota Sasaran',
        ]);

        $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.users.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.show', $target))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.users.edit', $target))->assertForbidden();
        $this->actingAs($manager)
            ->put(route('admin.users.update', $target), $this->updatePayload($target))
            ->assertForbidden();
        $this->actingAs($manager)->patch(route('admin.users.toggle-active', $target))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.users.reset-password', $target))->assertForbidden();

        $this->assertDatabaseCount('users', 2);
        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_super_user_without_required_permission_is_forbidden_by_middleware(): void
    {
        $superUser = $this->createUserWithPermissions(['user.view'], [], 'Super User');
        $target = $this->createUserWithRole('Anggota');

        $this->actingAs($superUser)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($superUser)->get(route('admin.users.show', $target))->assertOk();

        $this->actingAs($superUser)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($superUser)->post(route('admin.users.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($superUser)->get(route('admin.users.edit', $target))->assertForbidden();
        $this->actingAs($superUser)->patch(route('admin.users.toggle-active', $target))->assertForbidden();
        $this->actingAs($superUser)->post(route('admin.users.reset-password', $target))->assertForbidden();
    }

    public function test_super_user_can_open_user_index_and_see_summary(): void
    {
        $superUser = $this->createSuperUser();

        $pengurusRole = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);
        User::factory()->forRole($pengurusRole)->create([
            'name' => 'Rina Pengurus',
            'position' => 'Ketua',
        ]);
        $this->createUserWithRole('Anggota', ['name' => 'Budi Anggota']);

        $this->actingAs($superUser)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manajemen Pengguna dan Hak Akses')
            ->assertSee('Rina Pengurus')
            ->assertSee('Budi Anggota')
            ->assertSee('Total Pengguna')
            ->assertSee('Ringkasan Peran')
            ->assertViewHas('stats', function (array $stats): bool {
                $total = collect($stats)->firstWhere('label', 'Total Pengguna');

                return $total !== null && $total['value'] === 3;
            });
    }

    public function test_user_index_supports_search_by_name_email_and_nim(): void
    {
        $superUser = $this->createSuperUser();

        $ayu = User::factory()->create([
            'name' => 'Ayu Lestari',
            'email' => 'ayu@example.test',
            'nim' => '20240011',
        ]);
        $bagus = User::factory()->create([
            'name' => 'Bagus Pratama',
            'email' => 'bagus@example.test',
            'nim' => '20240022',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['search' => 'Ayu']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($ayu));

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['search' => 'bagus@example.test']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($bagus));

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['search' => '20240011']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($ayu));
    }

    public function test_user_index_filters_by_role_position_and_status(): void
    {
        $superUser = $this->createSuperUser();

        $pengurusRole = Role::factory()->create(['name' => 'Pengurus Uji']);
        $anggotaRole = Role::factory()->create(['name' => 'Anggota Uji']);

        $active = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Aktif Ketua',
            'position' => 'Ketua',
            'is_active' => true,
        ]);
        $inactive = User::factory()->forRole($anggotaRole)->create([
            'name' => 'Nonaktif Sekretaris',
            'position' => 'Sekretaris',
            'is_active' => false,
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['role' => $pengurusRole->id]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($active));

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['position' => 'Ketua']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($active));

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->first()->is($inactive));

        $this->actingAs($superUser)
            ->get(route('admin.users.index', ['status' => 'active']))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 2
                && $users->getCollection()->contains(fn (User $user): bool => $user->is($active))
                && $users->getCollection()->contains(fn (User $user): bool => $user->is($superUser)));
    }

    public function test_user_index_paginates_users(): void
    {
        $superUser = $this->createSuperUser();

        User::factory()->count(11)->create();

        $this->actingAs($superUser)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->count() === 10
                && $users->total() === 12
                && $users->hasMorePages());
    }

    public function test_create_form_displays_account_fields_roles_and_positions(): void
    {
        $superUser = $this->createSuperUser();

        $role = Role::factory()->create(['name' => 'Sekretaris Uji']);
        User::factory()->forRole($role)->create(['position' => 'Wakil Ketua']);

        $this->actingAs($superUser)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Tambah Pengguna Baru')
            ->assertSee('Nama Lengkap')
            ->assertSee('Email')
            ->assertSee('NIM')
            ->assertSee('Nomor HP')
            ->assertSee('Program Studi')
            ->assertSee('Peran')
            ->assertSee('Jabatan')
            ->assertSee('Kata Sandi')
            ->assertSee('Konfirmasi Kata Sandi')
            ->assertSee('Sekretaris Uji')
            ->assertSee('Wakil Ketua');
    }

    public function test_super_user_can_create_user_with_normalized_profile_and_hashed_password(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Anggota Baru']);

        $response = $this->actingAs($superUser)->post(route('admin.users.store'), [
            'name' => '  Siti Aminah  ',
            'email' => '  SITI@EXAMPLE.TEST  ',
            'nim' => ' 20240001 ',
            'no_hp' => ' 081234567890 ',
            'prodi' => ' Sistem Informasi ',
            'role_id' => $role->id,
            'position' => ' Sekretaris ',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => false,
            'last_login_at' => '2026-12-05 10:00:00',
            'remember_token' => 'spoofed-token',
        ]);

        $created = User::query()->where('email', 'siti@example.test')->firstOrFail();

        $response
            ->assertRedirect(route('admin.users.show', $created))
            ->assertSessionHas('status', 'Pengguna berhasil ditambahkan.');

        $this->assertSame('Siti Aminah', $created->name);
        $this->assertSame('20240001', $created->nim);
        $this->assertSame('081234567890', $created->no_hp);
        $this->assertSame('Sistem Informasi', $created->prodi);
        $this->assertSame('Sekretaris', $created->position);
        $this->assertSame($role->id, $created->role_id);
        $this->assertTrue($created->is_active);
        $this->assertNull($created->last_login_at);
        $this->assertNull($created->remember_token);
        $this->assertTrue(Hash::check('Password123!', $created->password));
    }

    public function test_store_validates_required_fields_unique_values_and_role(): void
    {
        $superUser = $this->createSuperUser();

        User::factory()->create([
            'email' => 'sudah@example.test',
            'nim' => '20249999',
        ]);

        $this->actingAs($superUser)->post(route('admin.users.store'), [
            'name' => '',
            'email' => 'sudah@example.test',
            'nim' => '20249999',
            'role_id' => 999999,
            'password' => 'short',
            'password_confirmation' => 'berbeda',
        ])->assertSessionHasErrors(['name', 'email', 'nim', 'role_id', 'password']);

        $this->assertDatabaseCount('users', 2);

        $this->actingAs($superUser)->post(route('admin.users.store'), $this->validPayload([
            'name' => str_repeat('a', 256),
            'no_hp' => str_repeat('1', 21),
            'prodi' => str_repeat('p', 256),
            'position' => str_repeat('j', 256),
        ]))->assertSessionHasErrors(['name', 'no_hp', 'prodi', 'position']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_store_rejects_mismatched_password_confirmation(): void
    {
        $superUser = $this->createSuperUser();

        $this->actingAs($superUser)
            ->post(route('admin.users.store'), $this->validPayload([
                'password' => 'Password123!',
                'password_confirmation' => 'Password456!',
            ]))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', [
            'email' => 'pengguna.baru@example.test',
        ]);
    }

    public function test_edit_form_displays_existing_user_data(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Pengurus Edit']);

        $target = User::factory()->forRole($role)->create([
            'name' => 'Target Edit',
            'email' => 'target.edit@example.test',
            'nim' => '20247777',
            'position' => 'Ketua',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.users.edit', $target))
            ->assertOk()
            ->assertSee('Edit Pengguna')
            ->assertSee('Target Edit')
            ->assertSee('target.edit@example.test')
            ->assertSee('20247777')
            ->assertSee('Ketua')
            ->assertSee('Pengurus Edit');
    }

    public function test_update_changes_profile_role_and_position_without_touching_password_or_status(): void
    {
        $superUser = $this->createSuperUser();
        $oldRole = Role::factory()->create(['name' => 'Anggota Lama']);
        $newRole = Role::factory()->create(['name' => 'Pengurus Baru']);

        $target = User::factory()->forRole($oldRole)->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.test',
            'nim' => '20240001',
            'password' => Hash::make('Password123!'),
            'is_active' => false,
        ]);

        $oldPassword = $target->password;

        $this->actingAs($superUser)
            ->put(route('admin.users.update', $target), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.test',
                'nim' => '20240002',
                'no_hp' => '081200000000',
                'prodi' => 'Sistem Informasi',
                'role_id' => $newRole->id,
                'position' => 'Sekretaris',
            ])
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHas('status', 'Data pengguna berhasil diperbarui.');

        $target->refresh();

        $this->assertSame('Nama Baru', $target->name);
        $this->assertSame('baru@example.test', $target->email);
        $this->assertSame('20240002', $target->nim);
        $this->assertSame('Sekretaris', $target->position);
        $this->assertSame($newRole->id, $target->role_id);
        $this->assertFalse($target->is_active);
        $this->assertSame($oldPassword, $target->password);
    }

    public function test_update_ignores_unique_constraints_for_the_same_user(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Anggota Unik']);

        $target = User::factory()->forRole($role)->create([
            'name' => 'Tetap Unik',
            'email' => 'tetap@example.test',
            'nim' => '20248888',
        ]);

        $this->actingAs($superUser)
            ->put(route('admin.users.update', $target), $this->updatePayload($target, [
                'name' => 'Tetap Unik Diperbarui',
            ]))
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHasNoErrors();

        $target->refresh();

        $this->assertSame('Tetap Unik Diperbarui', $target->name);
        $this->assertSame('tetap@example.test', $target->email);
        $this->assertSame('20248888', $target->nim);
    }

    public function test_super_user_cannot_change_own_role_through_update(): void
    {
        $superUser = $this->createSuperUser();
        $otherRole = Role::factory()->create(['name' => 'Anggota Lain']);
        $originalRoleId = $superUser->role_id;

        $this->actingAs($superUser)
            ->put(route('admin.users.update', $superUser), [
                'name' => 'Super User Diperbarui',
                'email' => $superUser->email,
                'nim' => $superUser->nim,
                'no_hp' => $superUser->no_hp,
                'prodi' => $superUser->prodi,
                'role_id' => $otherRole->id,
                'position' => 'Ketua',
            ])
            ->assertRedirect(route('admin.users.show', $superUser))
            ->assertSessionHas('status', 'Data pengguna berhasil diperbarui.');

        $superUser->refresh();

        $this->assertSame($originalRoleId, $superUser->role_id);
        $this->assertSame('Super User Diperbarui', $superUser->name);
        $this->assertSame('Ketua', $superUser->position);
    }

    public function test_toggle_active_deactivates_and_reactivates_another_user(): void
    {
        $superUser = $this->createSuperUser();
        $target = $this->createUserWithRole('Anggota', [
            'name' => 'Target Status',
        ]);

        $this->actingAs($superUser)
            ->patch(route('admin.users.toggle-active', $target))
            ->assertRedirect()
            ->assertSessionHas('status', 'Akun pengguna berhasil dinonaktifkan.');

        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($superUser)
            ->patch(route('admin.users.toggle-active', $target))
            ->assertRedirect()
            ->assertSessionHas('status', 'Akun pengguna berhasil diaktifkan.');

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_super_user_cannot_deactivate_own_account(): void
    {
        $superUser = $this->createSuperUser();

        $this->actingAs($superUser)
            ->patch(route('admin.users.toggle-active', $superUser))
            ->assertForbidden();

        $this->assertTrue($superUser->fresh()->is_active);
    }

    public function test_reset_password_sends_reset_link_notification(): void
    {
        Notification::fake();

        $superUser = $this->createSuperUser();
        $target = $this->createUserWithRole('Anggota', [
            'name' => 'Target Reset',
            'email' => 'reset@example.test',
        ]);

        $this->actingAs($superUser)
            ->post(route('admin.users.reset-password', $target))
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($target, ResetPassword::class);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'reset@example.test',
        ]);
    }

    public function test_reset_password_rejects_non_super_user(): void
    {
        Notification::fake();

        $manager = $this->createUserWithPermissions(
            $this->allUserPermissions(),
            [],
            'Pengelola Reset'
        );
        $target = $this->createUserWithRole('Anggota', [
            'email' => 'tidak.reset@example.test',
        ]);

        $this->actingAs($manager)
            ->post(route('admin.users.reset-password', $target))
            ->assertForbidden();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'tidak.reset@example.test',
        ]);
    }

    public function test_show_page_displays_account_details_and_role_permissions(): void
    {
        $superUser = $this->createSuperUser();

        $role = $this->createRoleWithPermissions(
            'Pengurus Detail',
            ['activity.view', 'announcement.view'],
            true
        );

        $target = User::factory()->forRole($role)->create([
            'name' => 'Tampil Detail',
            'email' => 'detail@example.test',
            'nim' => '20245555',
            'no_hp' => '081234567890',
            'prodi' => 'Sistem Informasi',
            'position' => 'Ketua',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertSee('Tampil Detail')
            ->assertSee('detail@example.test')
            ->assertSee('20245555')
            ->assertSee('Sistem Informasi')
            ->assertSee('Ketua')
            ->assertSee('Pengurus Detail')
            ->assertSee('Hak Akses Peran')
            ->assertSee('activity.view')
            ->assertSee('announcement.view')
            ->assertSee('Akun aktif');
    }

    public function test_navigation_only_shows_user_management_for_super_users(): void
    {
        $superUser = $this->createSuperUser();

        $this->actingAs($superUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Manajemen Pengguna dan Hak Akses');

        $manager = $this->createUserWithPermissions(
            $this->allUserPermissions(),
            [],
            'Pengelola Navigasi'
        );

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');
    }
}
