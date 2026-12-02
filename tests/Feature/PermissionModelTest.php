<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PermissionModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_uses_expected_table_and_fillable_attributes(): void
    {
        $permission = Permission::create([
            'name' => 'forum.view',
            'label' => 'Lihat forum diskusi',
            'group_name' => 'Forum',
            'description' => 'Melihat daftar dan detail diskusi.',
        ]);

        $this->assertSame('permissions', $permission->getTable());
        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => 'forum.view',
            'label' => 'Lihat forum diskusi',
            'group_name' => 'Forum',
            'description' => 'Melihat daftar dan detail diskusi.',
        ]);
    }

    public function test_permission_has_roles_relationship_through_pivot(): void
    {
        $role = Role::create(['name' => 'Pengurus Uji']);
        $permission = Permission::create([
            'name' => 'forum.view',
            'label' => 'Lihat forum diskusi',
            'group_name' => 'Forum',
        ]);

        $role->permissions()->attach($permission->id);

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
        $this->assertTrue($permission->roles->contains($role));
        $this->assertTrue($role->permissions->contains($permission));
        $this->assertSame(1, $permission->roles()->count());
    }

    public function test_permission_role_pivot_has_no_timestamps(): void
    {
        $this->assertFalse(Schema::hasColumn('permission_role', 'created_at'));
        $this->assertFalse(Schema::hasColumn('permission_role', 'updated_at'));

        $role = Role::create(['name' => 'Anggota Uji']);
        $permission = Permission::create([
            'name' => 'profile.view',
            'label' => 'Lihat profil',
            'group_name' => 'Profil',
        ]);

        $role->permissions()->attach($permission->id);

        $pivot = DB::table('permission_role')
            ->where('role_id', $role->id)
            ->where('permission_id', $permission->id)
            ->first();

        $this->assertNotNull($pivot);
        $this->assertFalse(property_exists($pivot, 'created_at'));
        $this->assertFalse(property_exists($pivot, 'updated_at'));
    }

    public function test_permission_roles_can_be_detached(): void
    {
        $role = Role::create(['name' => 'Pembina Uji']);
        $permission = Permission::create([
            'name' => 'voting.result',
            'label' => 'Lihat hasil voting',
            'group_name' => 'Voting',
        ]);

        $role->permissions()->attach($permission->id);
        $role->permissions()->detach($permission->id);

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
        $this->assertSame(0, $permission->roles()->count());
    }

    public function test_scope_group_filters_permissions_by_group_name(): void
    {
        Permission::create(['name' => 'forum.view', 'label' => 'Lihat forum', 'group_name' => 'Forum']);
        Permission::create(['name' => 'forum.reply', 'label' => 'Balas forum', 'group_name' => 'Forum']);
        Permission::create(['name' => 'voting.view', 'label' => 'Lihat voting', 'group_name' => 'Voting']);

        $forumPermissions = Permission::group('Forum')->orderBy('name')->pluck('name')->all();

        $this->assertSame(['forum.reply', 'forum.view'], $forumPermissions);
        $this->assertSame(0, Permission::group('Tidak Ada')->count());
    }

    public function test_grouped_helper_groups_permissions_by_group_name_in_order(): void
    {
        Permission::create(['name' => 'voting.view', 'label' => 'Lihat voting', 'group_name' => 'Voting']);
        Permission::create(['name' => 'forum.view', 'label' => 'Zeta forum', 'group_name' => 'Forum']);
        Permission::create(['name' => 'forum.reply', 'label' => 'Alpha forum', 'group_name' => 'Forum']);
        Permission::create(['name' => 'activity.view', 'label' => 'Lihat kegiatan', 'group_name' => 'Kegiatan']);

        $grouped = Permission::grouped();

        $this->assertInstanceOf(Collection::class, $grouped);
        $this->assertSame(['Forum', 'Kegiatan', 'Voting'], array_values($grouped->keys()->all()));
        $this->assertSame(
            ['Alpha forum', 'Zeta forum'],
            $grouped->get('Forum')->pluck('label')->all()
        );
        $this->assertSame(2, $grouped->get('Forum')->count());
        $this->assertSame(1, $grouped->get('Kegiatan')->count());
    }

    public function test_permission_name_must_be_unique(): void
    {
        Permission::create(['name' => 'forum.view', 'label' => 'Lihat forum', 'group_name' => 'Forum']);

        $this->expectException(QueryException::class);

        Permission::create(['name' => 'forum.view', 'label' => 'Duplikat', 'group_name' => 'Forum']);
    }
}
