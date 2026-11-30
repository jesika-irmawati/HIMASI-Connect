<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserProfileSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_profile_and_role_columns_with_expected_types(): void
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

        foreach (['nim', 'no_hp', 'prodi', 'foto', 'position'] as $column) {
            $this->assertColumnTypeIs($column, ['varchar']);
            $this->assertTrue($this->column($column)['nullable'], "Kolom {$column} harus nullable.");
        }

        $this->assertColumnTypeIs('role_id', ['integer', 'bigint']);
        $this->assertTrue($this->column('role_id')['nullable'], 'Kolom role_id harus nullable.');

        $this->assertColumnTypeIs('is_active', ['tinyint', 'boolean']);
        $this->assertFalse($this->column('is_active')['nullable'], 'Kolom is_active tidak boleh nullable.');

        $this->assertColumnTypeIs('last_login_at', ['datetime', 'timestamp']);
        $this->assertTrue($this->column('last_login_at')['nullable'], 'Kolom last_login_at harus nullable.');
    }

    public function test_new_user_defaults_to_active_with_optional_profile_fields(): void
    {
        $userId = $this->createUser();

        $user = DB::table('users')->where('id', $userId)->first();

        $this->assertSame(1, (int) $user->is_active);

        foreach ([
            'nim',
            'no_hp',
            'prodi',
            'foto',
            'role_id',
            'position',
            'last_login_at',
        ] as $column) {
            $this->assertNull($user->{$column}, "Kolom {$column} seharusnya null secara default.");
        }
    }

    public function test_profile_and_role_fields_are_stored_for_a_user(): void
    {
        $roleId = $this->createRole('Anggota');
        $userId = $this->createUser([
            'nim' => '20260001',
            'no_hp' => '081234567890',
            'prodi' => 'Sistem Informasi',
            'foto' => 'profiles/20260001.jpg',
            'role_id' => $roleId,
            'position' => 'Anggota Divisi Media',
            'is_active' => false,
            'last_login_at' => '2026-11-30 09:30:00',
        ]);

        $user = DB::table('users')->where('id', $userId)->first();

        $this->assertSame('20260001', $user->nim);
        $this->assertSame('081234567890', $user->no_hp);
        $this->assertSame('Sistem Informasi', $user->prodi);
        $this->assertSame('profiles/20260001.jpg', $user->foto);
        $this->assertSame($roleId, (int) $user->role_id);
        $this->assertSame('Anggota Divisi Media', $user->position);
        $this->assertSame(0, (int) $user->is_active);
        $this->assertSame('2026-11-30 09:30:00', $user->last_login_at);
    }

    public function test_nim_must_be_unique_when_filled(): void
    {
        $this->createUser(['nim' => '20260001']);

        $this->expectException(QueryException::class);

        $this->createUser([
            'nim' => '20260001',
            'email' => 'nim-duplikat@example.test',
        ]);
    }

    public function test_multiple_users_can_have_a_null_nim(): void
    {
        $this->createUser(['email' => 'tanpa-nim-1@example.test', 'nim' => null]);
        $this->createUser(['email' => 'tanpa-nim-2@example.test', 'nim' => null]);

        $this->assertSame(2, DB::table('users')->whereNull('nim')->count());
    }

    /**
     * @param  array<int, string>  $expectedTypes
     */
    private function assertColumnTypeIs(string $column, array $expectedTypes): void
    {
        $this->assertContains(
            strtolower($this->column($column)['type_name']),
            $expectedTypes,
            "Tipe kolom {$column} tidak sesuai."
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function column(string $name): array
    {
        $column = collect(Schema::getColumns('users'))->firstWhere('name', $name);

        $this->assertNotNull($column, "Kolom {$name} tidak ditemukan pada tabel users.");

        return $column;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(array $attributes = []): int
    {
        return DB::table('users')->insertGetId(array_merge([
            'name' => 'Uji User',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    private function createRole(string $name): int
    {
        return DB::table('roles')->insertGetId([
            'name' => $name,
            'description' => null,
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
