<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * All permissions used by the role management module.
     *
     * @return array<int, string>
     */
    private function allRolePermissions(): array
    {
        return [
            'role.view',
            'role.create',
            'role.update',
            'role.delete',
            'role.assign-permission',
        ];
    }

    /**
     * Create an active Super User with every role management permission.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createSuperUser(array $attributes = []): User
    {
        return $this->createSuperUserWithPermissions($this->allRolePermissions(), $attributes);
    }

    /**
     * Create an active Super User with exactly the given permissions.
     *
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function createSuperUserWithPermissions(array $permissions, array $attributes = []): User
    {
        $role = $this->createRoleWithPermissions('Super User', $permissions, true);

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Build a valid create-role payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Panitia Acara',
            'description' => 'Mengelola rangkaian acara organisasi.',
        ], $overrides);
    }

    /**
     * Build a valid update-role payload for the given role.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(Role $role, array $overrides = []): array
    {
        return array_merge([
            'name' => $role->name,
            'description' => $role->description,
        ], $overrides);
    }

    public function test_admin_role_routes_are_registered(): void
    {
        $role = Role::factory()->create();

        foreach ([
            'admin.roles.index',
            'admin.roles.create',
            'admin.roles.store',
            'admin.roles.show',
            'admin.roles.edit',
            'admin.roles.update',
            'admin.roles.destroy',
            'admin.roles.permissions.edit',
            'admin.roles.permissions.update',
        ] as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} tidak terdaftar.");
        }

        $this->assertSame(url('/admin/roles'), route('admin.roles.index'));
        $this->assertSame(url('/admin/roles/create'), route('admin.roles.create'));
        $this->assertSame(url('/admin/roles'), route('admin.roles.store'));
        $this->assertSame(url('/admin/roles/'.$role->id), route('admin.roles.show', $role));
        $this->assertSame(url('/admin/roles/'.$role->id.'/edit'), route('admin.roles.edit', $role));
        $this->assertSame(url('/admin/roles/'.$role->id), route('admin.roles.update', $role));
        $this->assertSame(url('/admin/roles/'.$role->id), route('admin.roles.destroy', $role));
        $this->assertSame(
            url('/admin/roles/'.$role->id.'/permissions'),
            route('admin.roles.permissions.edit', $role)
        );
        $this->assertSame(
            url('/admin/roles/'.$role->id.'/permissions'),
            route('admin.roles.permissions.update', $role)
        );
    }

    public function test_guest_is_redirected_from_every_admin_role_route(): void
    {
        $role = Role::factory()->create();
        $permission = $this->createPermission('forum.view');

        $this->get(route('admin.roles.index'))->assertRedirect(route('auth.login'));
        $this->get(route('admin.roles.create'))->assertRedirect(route('auth.login'));
        $this->get(route('admin.roles.show', $role))->assertRedirect(route('auth.login'));
        $this->get(route('admin.roles.edit', $role))->assertRedirect(route('auth.login'));
        $this->get(route('admin.roles.permissions.edit', $role))->assertRedirect(route('auth.login'));

        $this->post(route('admin.roles.store'), $this->validPayload())->assertRedirect(route('auth.login'));
        $this->put(route('admin.roles.update', $role), $this->updatePayload($role))->assertRedirect(route('auth.login'));
        $this->put(route('admin.roles.permissions.update', $role), [
            'permissions' => [$permission->id],
        ])->assertRedirect(route('auth.login'));
        $this->delete(route('admin.roles.destroy', $role))->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('roles', 1);
        $this->assertDatabaseCount('permission_role', 0);
    }

    public function test_inactive_user_is_logged_out_from_role_management(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('admin.roles.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_non_super_user_with_all_role_permissions_is_forbidden(): void
    {
        $manager = $this->createUserWithPermissions(
            $this->allRolePermissions(),
            [],
            'Pengelola Peran'
        );

        $target = Role::factory()->create(['name' => 'Peran Sasaran']);
        $permission = $this->createPermission('forum.view');

        $this->actingAs($manager)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.roles.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($manager)->get(route('admin.roles.show', $target))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.roles.edit', $target))->assertForbidden();
        $this->actingAs($manager)
            ->put(route('admin.roles.update', $target), $this->updatePayload($target))
            ->assertForbidden();
        $this->actingAs($manager)->delete(route('admin.roles.destroy', $target))->assertForbidden();
        $this->actingAs($manager)
            ->get(route('admin.roles.permissions.edit', $target))
            ->assertForbidden();
        $this->actingAs($manager)
            ->put(route('admin.roles.permissions.update', $target), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $target->id]);
        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $target->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_super_user_without_required_permission_is_forbidden_by_middleware(): void
    {
        $superUser = $this->createSuperUserWithPermissions(['role.view']);
        $target = Role::factory()->create(['name' => 'Peran Tanpa Izin']);
        $permission = $this->createPermission('forum.view');

        $this->actingAs($superUser)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($superUser)->get(route('admin.roles.show', $target))->assertOk();

        $this->actingAs($superUser)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($superUser)->post(route('admin.roles.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($superUser)->get(route('admin.roles.edit', $target))->assertForbidden();
        $this->actingAs($superUser)
            ->put(route('admin.roles.update', $target), $this->updatePayload($target))
            ->assertForbidden();
        $this->actingAs($superUser)->delete(route('admin.roles.destroy', $target))->assertForbidden();
        $this->actingAs($superUser)
            ->get(route('admin.roles.permissions.edit', $target))
            ->assertForbidden();
        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $target), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $target->id]);
        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $target->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_role_index_displays_summary_and_roles(): void
    {
        $superUser = $this->createSuperUser();

        $pengurus = $this->createRoleWithPermissions(
            'Pengurus',
            ['activity.view', 'announcement.view'],
            true
        );

        User::factory()->forRole($pengurus)->create([
            'name' => 'Rina Pengurus',
        ]);

        Role::factory()->create([
            'name' => 'Panitia Acara',
            'description' => 'Kepanitiaan acara organisasi.',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Peran &amp; Hak Akses', false)
            ->assertSee('Super User')
            ->assertSee('Pengurus')
            ->assertSee('Panitia Acara')
            ->assertSee('Total Peran')
            ->assertSee('Peran Sistem')
            ->assertSee('Peran Kustom')
            ->assertSee('Ringkasan Hak Akses')
            ->assertSee('Daftar Peran')
            ->assertSee('3 peran')
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 3)
            ->assertViewHas('stats', function (array $stats): bool {
                $byLabel = collect($stats)->keyBy('label');

                return $byLabel->get('Total Peran')['value'] === 3
                    && $byLabel->get('Peran Sistem')['value'] === 2
                    && $byLabel->get('Peran Kustom')['value'] === 1
                    && $byLabel->get('Peran Digunakan')['value'] === 2;
            });
    }

    public function test_role_index_supports_search_and_type_filters(): void
    {
        $superUser = $this->createSuperUser();
        $pengurus = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);
        $custom = Role::factory()->create([
            'name' => 'Panitia Seminar',
            'description' => 'Kepanitiaan acara tahunan.',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.roles.index', ['search' => '  Panitia  ']))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 1
                && $roles->first()->is($custom));

        $this->actingAs($superUser)
            ->get(route('admin.roles.index', ['search' => 'Kepanitiaan']))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 1
                && $roles->first()->is($custom));

        $this->actingAs($superUser)
            ->get(route('admin.roles.index', ['type' => 'system']))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 2
                && $roles->getCollection()->contains(fn (Role $role): bool => $role->is($pengurus))
                && $roles->getCollection()->contains(fn (Role $role): bool => $role->name === 'Super User'));

        $this->actingAs($superUser)
            ->get(route('admin.roles.index', ['type' => 'custom']))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 1
                && $roles->first()->is($custom));

        $this->actingAs($superUser)
            ->get(route('admin.roles.index', ['type' => 'tidak-valid']))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->total() === 3);
    }

    public function test_role_index_paginates_roles(): void
    {
        $superUser = $this->createSuperUser();

        Role::factory()->count(11)->create();

        $this->actingAs($superUser)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertViewHas('roles', fn ($roles): bool => $roles->count() === 10
                && $roles->total() === 12
                && $roles->hasMorePages());
    }

    public function test_create_form_displays_role_fields_and_permission_groups(): void
    {
        $superUser = $this->createSuperUser();

        Permission::factory()->forGroup('Forum')->create([
            'name' => 'forum.view',
            'label' => 'Lihat Forum',
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.roles.create'))
            ->assertOk()
            ->assertSee('Tambah Peran Baru')
            ->assertSee('Informasi Peran')
            ->assertSee('Nama Peran')
            ->assertSee('Deskripsi')
            ->assertSee('Simpan Peran')
            ->assertSee('Ringkasan Hak Akses')
            ->assertSee('Forum')
            ->assertSee('Hanya Super User aktif dengan permission terkait yang dapat mengelola peran.');
    }

    public function test_super_user_can_create_custom_role_with_normalized_data(): void
    {
        $superUser = $this->createSuperUser();
        $permission = $this->createPermission('forum.view');

        $response = $this->actingAs($superUser)->post(route('admin.roles.store'), [
            'name' => '  Panitia Acara  ',
            'description' => '  Mengelola rangkaian acara.  ',
            'is_system' => true,
            'permissions' => [$permission->id],
        ]);

        $role = Role::query()->where('name', 'Panitia Acara')->firstOrFail();

        $response
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Peran berhasil ditambahkan. Atur hak akses agar peran dapat digunakan.');

        $this->assertSame('Panitia Acara', $role->name);
        $this->assertSame('Mengelola rangkaian acara.', $role->description);
        $this->assertFalse($role->isSystem());
        $this->assertSame(0, $role->permissions()->count());
    }

    public function test_store_validates_required_unique_and_length_fields(): void
    {
        $superUser = $this->createSuperUser();
        Role::factory()->create(['name' => 'Panitia Lama']);

        $this->actingAs($superUser)->post(route('admin.roles.store'), [
            'name' => '',
            'description' => str_repeat('d', 256),
        ])->assertSessionHasErrors(['name', 'description']);

        $this->assertDatabaseCount('roles', 2);

        $this->actingAs($superUser)->post(route('admin.roles.store'), [
            'name' => 'Panitia Lama',
            'description' => 'Deskripsi.',
        ])->assertSessionHasErrors(['name']);

        $this->actingAs($superUser)->post(route('admin.roles.store'), [
            'name' => str_repeat('n', 256),
            'description' => 'Deskripsi.',
        ])->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('roles', 2);
    }

    public function test_show_page_displays_role_permissions_and_assigned_users(): void
    {
        $superUser = $this->createSuperUser();

        $role = $this->createRoleWithPermissions(
            'Panitia Detail',
            ['forum.view', 'activity.view']
        );

        User::factory()->forRole($role)->create([
            'name' => 'Dewi Panitia',
            'email' => 'dewi.panitia@example.test',
            'position' => 'Koordinator',
            'is_active' => true,
        ]);

        $this->actingAs($superUser)
            ->get(route('admin.roles.show', $role))
            ->assertOk()
            ->assertSee('Panitia Detail')
            ->assertSee('Informasi Peran')
            ->assertSee('Hak Akses Peran')
            ->assertSee('Pengguna dengan Peran Ini')
            ->assertSee('forum.view')
            ->assertSee('activity.view')
            ->assertSee('Dewi Panitia')
            ->assertSee('dewi.panitia@example.test')
            ->assertSee('Koordinator')
            ->assertSee('Kustom')
            ->assertSee('Aktif')
            ->assertViewHas('permissionCount', 2)
            ->assertViewHas('usersCount', 1);
    }

    public function test_edit_form_displays_custom_role_and_permission_link(): void
    {
        $superUser = $this->createSuperUser();

        $role = $this->createRoleWithPermissions(
            'Panitia Edit',
            ['forum.view']
        );

        $this->actingAs($superUser)
            ->get(route('admin.roles.edit', $role))
            ->assertOk()
            ->assertSee('Edit Peran')
            ->assertSee('Panitia Edit')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Atur Hak Akses')
            ->assertSee('Nama Peran')
            ->assertSee('Deskripsi');
    }

    public function test_edit_form_locks_system_role_name_and_super_user_permissions(): void
    {
        $superUser = $this->createSuperUser();
        $pengurus = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);

        $this->actingAs($superUser)
            ->get(route('admin.roles.edit', $pengurus))
            ->assertOk()
            ->assertSee('Nama peran sistem tidak dapat diubah')
            ->assertSee('Peran sistem dilindungi')
            ->assertDontSee('name="name"', false);

        $this->actingAs($superUser)
            ->get(route('admin.roles.edit', $superUser->role))
            ->assertOk()
            ->assertSee('Peran Super User dikunci')
            ->assertSee('Hak akses Super User dikunci')
            ->assertDontSee(route('admin.roles.permissions.edit', $superUser->role));
    }

    public function test_update_custom_role_normalizes_data_and_ignores_protected_fields(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create([
            'name' => 'Panitia Lama',
            'description' => 'Deskripsi lama.',
        ]);

        $this->actingAs($superUser)
            ->put(route('admin.roles.update', $role), [
                'name' => '  Panitia Baru  ',
                'description' => '  Deskripsi baru.  ',
                'is_system' => true,
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Data peran berhasil diperbarui.');

        $role->refresh();

        $this->assertSame('Panitia Baru', $role->name);
        $this->assertSame('Deskripsi baru.', $role->description);
        $this->assertFalse($role->isSystem());

        $this->actingAs($superUser)
            ->put(route('admin.roles.update', $role), [
                'name' => 'Panitia Baru',
                'description' => '   ',
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHasNoErrors();

        $this->assertNull($role->fresh()->description);
    }

    public function test_update_system_role_changes_description_but_not_name_or_type(): void
    {
        $superUser = $this->createSuperUser();
        $role = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);

        $this->actingAs($superUser)
            ->put(route('admin.roles.update', $role), [
                'name' => 'Pengurus Baru',
                'description' => '  Deskripsi sistem baru.  ',
                'is_system' => false,
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Data peran berhasil diperbarui.');

        $role->refresh();

        $this->assertSame('Pengurus', $role->name);
        $this->assertSame('Deskripsi sistem baru.', $role->description);
        $this->assertTrue($role->isSystem());
    }

    public function test_update_super_user_role_changes_description_but_not_name(): void
    {
        $superUser = $this->createSuperUser();
        $role = $superUser->role;

        $this->actingAs($superUser)
            ->put(route('admin.roles.update', $role), [
                'name' => 'Super User Baru',
                'description' => 'Deskripsi Super User baru.',
            ])
            ->assertRedirect(route('admin.roles.show', $role));

        $role->refresh();

        $this->assertSame('Super User', $role->name);
        $this->assertSame('Deskripsi Super User baru.', $role->description);
    }

    public function test_update_validates_unique_name_and_length_fields(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Edit']);
        Role::factory()->create(['name' => 'Panitia Lain']);

        $this->actingAs($superUser)->put(route('admin.roles.update', $role), [
            'name' => 'Panitia Lain',
            'description' => str_repeat('d', 256),
        ])->assertSessionHasErrors(['name', 'description']);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Panitia Edit',
        ]);

        $this->actingAs($superUser)->put(route('admin.roles.update', $role), [
            'name' => str_repeat('n', 256),
            'description' => 'Deskripsi.',
        ])->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Panitia Edit',
        ]);
    }

    public function test_custom_role_without_users_can_be_deleted_with_its_permissions(): void
    {
        $superUser = $this->createSuperUser();
        $permission = $this->createPermission('forum.view');
        $role = Role::factory()->create(['name' => 'Peran Dihapus']);

        $role->permissions()->sync([$permission->id]);

        $this->actingAs($superUser)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('status', 'Peran berhasil dihapus.');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
    }

    public function test_system_role_and_role_used_by_users_cannot_be_deleted(): void
    {
        $superUser = $this->createSuperUser();
        $systemRole = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);
        $usedRole = Role::factory()->create(['name' => 'Panitia Digunakan']);

        User::factory()->forRole($usedRole)->create();

        $this->actingAs($superUser)
            ->delete(route('admin.roles.destroy', $systemRole))
            ->assertForbidden();

        $this->actingAs($superUser)
            ->delete(route('admin.roles.destroy', $usedRole))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
        $this->assertDatabaseHas('roles', ['id' => $usedRole->id]);
    }

    public function test_permission_page_lists_groups_and_selected_permissions(): void
    {
        $superUser = $this->createSuperUser();

        $forum = Permission::factory()->forGroup('Forum')->create([
            'name' => 'forum.view',
            'label' => 'Lihat Forum',
        ]);
        $activity = Permission::factory()->forGroup('Kegiatan')->create([
            'name' => 'activity.view',
            'label' => 'Lihat Kegiatan',
        ]);
        $document = Permission::factory()->forGroup('Dokumentasi')->create([
            'name' => 'document.view',
            'label' => 'Lihat Dokumentasi',
        ]);

        $role = Role::factory()->create(['name' => 'Panitia Izin']);
        $role->permissions()->sync([$forum->id, $document->id]);

        $this->actingAs($superUser)
            ->get(route('admin.roles.permissions.edit', $role))
            ->assertOk()
            ->assertSee('Atur Hak Akses')
            ->assertSee('Panitia Izin')
            ->assertSee('Forum')
            ->assertSee('Kegiatan')
            ->assertSee('Dokumentasi')
            ->assertSee('Lihat Forum')
            ->assertSee('forum.view')
            ->assertSee('Lihat Kegiatan')
            ->assertSee('activity.view')
            ->assertSee('Lihat Dokumentasi')
            ->assertSee('document.view')
            ->assertSee('Pilih semua')
            ->assertSee('Simpan Hak Akses')
            ->assertViewHas('selectedPermissions', function (array $selected) use ($forum, $document): bool {
                $selected = collect($selected)->sort()->values()->all();
                $expected = collect([$forum->id, $document->id])->sort()->values()->all();

                return $selected === $expected;
            });
    }

    public function test_permission_page_allows_other_system_roles_but_not_super_user(): void
    {
        $superUser = $this->createSuperUser();
        $systemRole = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);

        $this->actingAs($superUser)
            ->get(route('admin.roles.permissions.edit', $systemRole))
            ->assertOk()
            ->assertSee('Peran sistem dilindungi');

        $this->actingAs($superUser)
            ->get(route('admin.roles.permissions.edit', $superUser->role))
            ->assertForbidden();
    }

    public function test_permissions_can_be_synced_and_cleared(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Izin']);

        $forum = $this->createPermission('forum.view');
        $activity = $this->createPermission('activity.view');
        $document = $this->createPermission('document.view');

        $role->permissions()->sync([$forum->id]);

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [(string) $activity->id, (string) $document->id],
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Hak akses peran berhasil diperbarui.');

        $this->assertSame(
            collect([$activity->id, $document->id])->sort()->values()->all(),
            $role->fresh()->permissions()->pluck('permissions.id')->sort()->values()->all()
        );

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [],
            ])
            ->assertRedirect(route('admin.roles.show', $role))
            ->assertSessionHas('status', 'Hak akses peran berhasil diperbarui.');

        $this->assertSame(0, $role->fresh()->permissions()->count());
    }

    public function test_system_role_permissions_can_be_mapped_but_super_user_permissions_are_locked(): void
    {
        $superUser = $this->createSuperUser();
        $systemRole = $this->createRoleWithPermissions('Pengurus', ['activity.view'], true);
        $permission = $this->createPermission('announcement.view');

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $systemRole), [
                'permissions' => [$permission->id],
            ])
            ->assertRedirect(route('admin.roles.show', $systemRole))
            ->assertSessionHas('status', 'Hak akses peran berhasil diperbarui.');

        $this->assertSame(
            ['announcement.view'],
            $systemRole->fresh()->permissions()->pluck('name')->all()
        );

        $originalPermissions = $superUser->role->permissions()->pluck('permissions.id')->sort()->values()->all();

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $superUser->role), [
                'permissions' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertSame(
            $originalPermissions,
            $superUser->role->fresh()->permissions()->pluck('permissions.id')->sort()->values()->all()
        );
    }

    public function test_permission_update_validates_array_members_and_duplicates(): void
    {
        $superUser = $this->createSuperUser();
        $role = Role::factory()->create(['name' => 'Panitia Validasi']);
        $permission = $this->createPermission('forum.view');

        $role->permissions()->sync([$permission->id]);

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id, 999999],
            ])
            ->assertSessionHasErrors(['permissions.1']);

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => [$permission->id, $permission->id],
            ])
            ->assertSessionHasErrors(['permissions.1']);

        $this->actingAs($superUser)
            ->put(route('admin.roles.permissions.update', $role), [
                'permissions' => 'bukan-array',
            ])
            ->assertSessionHasErrors(['permissions']);

        $this->assertSame([$permission->id], $role->fresh()->permissions()->pluck('permissions.id')->all());
    }

    public function test_navigation_only_shows_role_management_to_super_users_with_role_view(): void
    {
        $superUser = $this->createSuperUserWithPermissions(['role.view']);

        $this->actingAs($superUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peran &amp; Hak Akses', false);

        $superUserWithoutRoleView = $this->createSuperUserWithPermissions(['user.view']);

        $this->actingAs($superUserWithoutRoleView)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Peran &amp; Hak Akses', false);

        $manager = $this->createUserWithPermissions(
            ['role.view'],
            [],
            'Pengelola Navigasi Peran'
        );

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Peran &amp; Hak Akses', false);
    }
}
