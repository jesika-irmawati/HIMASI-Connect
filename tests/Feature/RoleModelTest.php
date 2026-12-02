<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class RoleModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_uses_expected_table_and_fillable_attributes(): void
    {
        $role = Role::create([
            'name' => 'Koordinator Divisi',
            'description' => 'Role untuk koordinator divisi.',
            'is_system' => true,
        ]);

        $this->assertSame('roles', $role->getTable());
        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Koordinator Divisi',
            'description' => 'Role untuk koordinator divisi.',
        ]);
        $this->assertSame(1, (int) DB::table('roles')->where('id', $role->id)->value('is_system'));
        $this->assertIsBool($role->is_system);
        $this->assertTrue($role->is_system);
        $this->assertTrue($role->isSystem());
    }

    public function test_role_defaults_to_non_system(): void
    {
        $role = Role::create(['name' => 'Role Biasa']);

        $this->assertFalse($role->isSystem());
        $this->assertSame(0, (int) DB::table('roles')->where('id', $role->id)->value('is_system'));
    }

    public function test_is_system_is_cast_to_boolean(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Role Cast',
            'description' => null,
            'is_system' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $role = Role::findOrFail($roleId);

        $this->assertIsBool($role->is_system);
        $this->assertTrue($role->is_system);
        $this->assertTrue($role->isSystem());
    }

    public function test_role_has_users_relationship(): void
    {
        $role = Role::create(['name' => 'Pengurus Uji']);

        $userId = DB::table('users')->insertGetId([
            'name' => 'User Role Uji',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'role_id' => $role->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, $role->users()->count());
        $this->assertSame((int) $userId, (int) $role->users->first()->id);
    }

    public function test_role_declares_permissions_relationship(): void
    {
        $method = new ReflectionMethod(Role::class, 'permissions');

        $this->assertTrue($method->isPublic());
        $this->assertSame(
            BelongsToMany::class,
            (string) $method->getReturnType()
        );
    }
}
