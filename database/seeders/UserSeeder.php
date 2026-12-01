<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = DB::table('roles')->pluck('id', 'name');

        $users = [
            [
                'name' => 'Super User',
                'email' => 'superuser@himasi.test',
                'role' => 'Super User',
                'position' => null,
                'nim' => null,
                'no_hp' => null,
                'prodi' => null,
            ],
            [
                'name' => 'Ketua HIMASI',
                'email' => 'ketua@himasi.test',
                'role' => 'Pengurus',
                'position' => 'Ketua',
                'nim' => '2021000001',
                'no_hp' => '081234567890',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Pengurus HIMASI',
                'email' => 'pengurus@himasi.test',
                'role' => 'Pengurus',
                'position' => null,
                'nim' => '2021000002',
                'no_hp' => '081234567891',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Anggota HIMASI',
                'email' => 'anggota@himasi.test',
                'role' => 'Anggota',
                'position' => null,
                'nim' => '2021000003',
                'no_hp' => '081234567892',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Pembina HIMASI',
                'email' => 'pembina@himasi.test',
                'role' => 'Pembina',
                'position' => null,
                'nim' => null,
                'no_hp' => '081234567893',
                'prodi' => 'Sistem Informasi',
            ],
        ];

        foreach ($users as $user) {
            $roleId = $roleIds[$user['role']] ?? null;

            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('password'),
                    'nim' => $user['nim'],
                    'no_hp' => $user['no_hp'],
                    'prodi' => $user['prodi'],
                    'foto' => null,
                    'role_id' => $roleId,
                    'position' => $user['position'],
                    'is_active' => true,
                    'last_login_at' => null,
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
