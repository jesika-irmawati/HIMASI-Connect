<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserProfileSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_profile_and_role_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'nim',
            'no_hp',
            'prodi',
            'foto',
            'role_id',
            'position',
            'is_active',
            'last_login_at',
        ]));
    }

    public function test_new_user_defaults_to_active_with_optional_profile_fields(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Uji User',
            'email' => 'uji-user@example.test',
            'password' => 'x',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = DB::table('users')->where('id', $userId)->first();

        $this->assertSame(1, (int) $user->is_active);
        $this->assertNull($user->role_id);
        $this->assertNull($user->nim);
        $this->assertNull($user->last_login_at);
    }
}
