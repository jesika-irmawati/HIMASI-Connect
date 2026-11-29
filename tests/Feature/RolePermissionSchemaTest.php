<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RolePermissionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_permission_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('roles', [
            'id', 'name', 'description', 'is_system', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('permissions', [
            'id', 'name', 'label', 'group_name', 'description', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('permission_role', [
            'role_id', 'permission_id',
        ]));
    }

    public function test_permission_role_rows_are_deleted_with_role_or_permission(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Uji Cascade',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'uji.cascade',
            'label' => 'Uji Cascade',
            'group_name' => 'Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);

        DB::table('roles')->where('id', $roleId)->delete();

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Uji Cascade 2',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);

        DB::table('permissions')->where('id', $permissionId)->delete();

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);
    }
}
