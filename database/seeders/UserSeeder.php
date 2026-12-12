<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = DB::table('roles')->pluck('id', 'name');

        $users = [
            [
                'name' => 'Okta Kamiksius',
                'email' => 'superuser@himasi.com',
                'password' => 'superhimasi2026',
                'role' => 'Super User',
                'position' => null,
                'nim/nip' => null,
                'no_hp' => '081200000001',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Ria Gabrieliu',
                'email' => 'ria.gabrieliu@himasi.com',
                'password' => 'ketuahimasi2026',
                'role' => 'Pengurus',
                'position' => 'Ketua HIMASI',
                'nim/nip' => '202404013',
                'no_hp' => '081234567890',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Jesika Irmawati',
                'email' => 'sebaro134@gmail.com',
                'password' => 'pengurushimasi2026',
                'role' => 'Pengurus',
                'position' => 'Divisi Minat Bakat dan Komunikasi',
                'nim/nip' => '202404005',
                'no_hp' => null,
                'prodi' => null,
            ],
            [
                'name' => 'Gumilang Megasari',
                'email' => 'gumilangmegasari@gmail.com',
                'password' => 'pembinahimasi2026',
                'role' => 'Pembina',
                'position' => null,
                'nim/nip' => null,
                'no_hp' => '081234567893',
                'prodi' => 'Sistem Informasi',
            ],
            [
                'name' => 'Julian Berlin Bagara',
                'email' => 'julian.berlin@himasi.com',
                'password' => 'anggotahimasi2026',
                'role' => 'Anggota',
                'position' => null,
                'nim/nip' => '2021000003',
                'no_hp' => '081234567892',
                'prodi' => 'Sistem Informasi',
            ],
        ];

        foreach ($users as $user) {
            if (! isset($roleIds[$user['role']])) {
                throw new RuntimeException(
                    "Role {$user['role']} tidak ditemukan. Jalankan RolePermissionSeeder terlebih dahulu."
                );
            }

            $existing = DB::table('users')
                ->where('email', $user['email'])
                ->first();

            if ($existing) {
                DB::table('users')
                    ->where('id', $existing->id)
                    ->update([
                        'name' => $user['name'],
                        'nim/nip' => $user['nim/nip'],
                        'no_hp' => $user['no_hp'],
                        'prodi' => $user['prodi'],
                        'role_id' => $roleIds[$user['role']],
                        'position' => $user['position'],
                        'updated_at' => now(),
                    ]);

                continue;
            }

            if (
                $user['nim/nip'] !== null &&
                DB::table('users')->where('nim/nip', $user['nim/nip'])->exists()
            ) {
                throw new RuntimeException(
                    "NIM/NIP {$user['nim/nip']} sudah digunakan akun lain; akun {$user['email']} tidak dibuat."
                );
            }

            DB::table('users')->insert([
                'name' => $user['name'],
                'email' => $user['email'],
                'email_verified_at' => null,
                'password' => Hash::make($user['password']),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'nim/nip' => $user['nim/nip'],
                'no_hp' => $user['no_hp'],
                'prodi' => $user['prodi'],
                'role_id' => $roleIds[$user['role']],
                'position' => $user['position'],
                'is_active' => true,
                'last_login_at' => null,
            ]);
        }
    }
}