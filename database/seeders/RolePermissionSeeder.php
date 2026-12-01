<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Super User' => ['description' => 'Pengelola sistem dan hak akses.', 'is_system' => true],
            'Pengurus' => ['description' => 'Pengurus HIMASI.', 'is_system' => true],
            'Anggota' => ['description' => 'Anggota HIMASI.', 'is_system' => true],
            'Pembina' => ['description' => 'Pembina HIMASI.', 'is_system' => true],
        ];

        foreach ($roles as $name => $attributes) {
            DB::table('roles')->updateOrInsert(
                ['name' => $name],
                [
                    'description' => $attributes['description'],
                    'is_system' => $attributes['is_system'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $permissions = [
            'forum.view' => ['label' => 'Lihat forum diskusi', 'group_name' => 'Forum', 'description' => 'Melihat daftar dan detail diskusi.'],
            'forum.create' => ['label' => 'Buat topik diskusi', 'group_name' => 'Forum', 'description' => 'Membuat topik diskusi baru.'],
            'forum.reply' => ['label' => 'Balas diskusi', 'group_name' => 'Forum', 'description' => 'Memberikan tanggapan pada diskusi.'],
            'forum.close' => ['label' => 'Tutup topik diskusi', 'group_name' => 'Forum', 'description' => 'Menutup topik diskusi.'],

            'voting.view' => ['label' => 'Lihat voting', 'group_name' => 'Voting', 'description' => 'Melihat daftar voting.'],
            'voting.create' => ['label' => 'Buat voting', 'group_name' => 'Voting', 'description' => 'Membuat voting baru.'],
            'voting.vote' => ['label' => 'Memberikan suara', 'group_name' => 'Voting', 'description' => 'Memberikan suara pada voting.'],
            'voting.close' => ['label' => 'Tutup voting', 'group_name' => 'Voting', 'description' => 'Menutup voting.'],
            'voting.result' => ['label' => 'Lihat hasil voting', 'group_name' => 'Voting', 'description' => 'Melihat hasil voting.'],

            'activity.view' => ['label' => 'Lihat kegiatan', 'group_name' => 'Kegiatan', 'description' => 'Melihat informasi kegiatan.'],
            'activity.create' => ['label' => 'Buat kegiatan', 'group_name' => 'Kegiatan', 'description' => 'Membuat kegiatan baru.'],
            'activity.update' => ['label' => 'Ubah kegiatan', 'group_name' => 'Kegiatan', 'description' => 'Mengubah kegiatan.'],
            'activity.delete' => ['label' => 'Hapus kegiatan', 'group_name' => 'Kegiatan', 'description' => 'Menghapus kegiatan.'],
            'activity.task.view' => ['label' => 'Lihat pembagian tugas', 'group_name' => 'Kegiatan', 'description' => 'Melihat pembagian tugas kegiatan.'],
            'activity.task.manage' => ['label' => 'Kelola pembagian tugas', 'group_name' => 'Kegiatan', 'description' => 'Mengelola pembagian tugas kegiatan.'],

            'announcement.view' => ['label' => 'Lihat pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Melihat pengumuman.'],
            'announcement.create' => ['label' => 'Buat pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Membuat pengumuman baru.'],
            'announcement.update' => ['label' => 'Ubah pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Mengubah pengumuman.'],
            'announcement.delete' => ['label' => 'Hapus pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Menghapus pengumuman.'],
            'announcement.publish' => ['label' => 'Terbitkan pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Menerbitkan pengumuman.'],
            'announcement.archive' => ['label' => 'Arsipkan pengumuman', 'group_name' => 'Pengumuman', 'description' => 'Mengarsipkan pengumuman.'],

            'document.view' => ['label' => 'Lihat dokumentasi', 'group_name' => 'Dokumentasi', 'description' => 'Melihat dokumentasi.'],
            'document.create' => ['label' => 'Unggah dokumentasi', 'group_name' => 'Dokumentasi', 'description' => 'Mengunggah dokumentasi baru.'],
            'document.update' => ['label' => 'Ubah dokumentasi', 'group_name' => 'Dokumentasi', 'description' => 'Mengubah dokumentasi.'],
            'document.delete' => ['label' => 'Hapus dokumentasi', 'group_name' => 'Dokumentasi', 'description' => 'Menghapus dokumentasi.'],
            'document.download' => ['label' => 'Unduh dokumentasi', 'group_name' => 'Dokumentasi', 'description' => 'Mengunduh file dokumentasi.'],

            'notification.view' => ['label' => 'Lihat notifikasi', 'group_name' => 'Notifikasi', 'description' => 'Melihat notifikasi.'],
            'notification.mark-read' => ['label' => 'Tandai notifikasi dibaca', 'group_name' => 'Notifikasi', 'description' => 'Menandai notifikasi sebagai dibaca.'],
            'notification.mark-all-read' => ['label' => 'Tandai semua notifikasi dibaca', 'group_name' => 'Notifikasi', 'description' => 'Menandai semua notifikasi sebagai dibaca.'],

            'user.view' => ['label' => 'Lihat pengguna', 'group_name' => 'Pengguna', 'description' => 'Melihat daftar pengguna.'],
            'user.create' => ['label' => 'Tambah pengguna', 'group_name' => 'Pengguna', 'description' => 'Menambah pengguna baru.'],
            'user.update' => ['label' => 'Ubah pengguna', 'group_name' => 'Pengguna', 'description' => 'Mengubah data pengguna.'],
            'user.toggle-active' => ['label' => 'Aktifkan/nonaktifkan pengguna', 'group_name' => 'Pengguna', 'description' => 'Mengubah status aktif pengguna.'],
            'user.reset-password' => ['label' => 'Reset password pengguna', 'group_name' => 'Pengguna', 'description' => 'Mereset password pengguna.'],

            'role.view' => ['label' => 'Lihat peran', 'group_name' => 'Peran & Hak Akses', 'description' => 'Melihat daftar peran.'],
            'role.create' => ['label' => 'Tambah peran', 'group_name' => 'Peran & Hak Akses', 'description' => 'Menambah peran baru.'],
            'role.update' => ['label' => 'Ubah peran', 'group_name' => 'Peran & Hak Akses', 'description' => 'Mengubah peran.'],
            'role.delete' => ['label' => 'Hapus peran', 'group_name' => 'Peran & Hak Akses', 'description' => 'Menghapus peran non-sistem.'],
            'role.assign-permission' => ['label' => 'Atur permission peran', 'group_name' => 'Peran & Hak Akses', 'description' => 'Memetakan permission ke peran.'],

            'profile.view' => ['label' => 'Lihat profil', 'group_name' => 'Profil', 'description' => 'Melihat profil sendiri.'],
            'profile.update' => ['label' => 'Ubah profil', 'group_name' => 'Profil', 'description' => 'Mengubah profil sendiri.'],
            'profile.change-password' => ['label' => 'Ganti password', 'group_name' => 'Profil', 'description' => 'Mengganti password sendiri.'],
        ];

        foreach ($permissions as $name => $attributes) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                [
                    'label' => $attributes['label'],
                    'group_name' => $attributes['group_name'],
                    'description' => $attributes['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $permissionIds = DB::table('permissions')->pluck('id', 'name');

        $pembinaPermissions = [
            'forum.view', 'forum.create', 'forum.reply',
            'voting.view', 'voting.result',
            'activity.view', 'activity.task.view',
            'announcement.view',
            'document.view', 'document.download',
            'notification.view', 'notification.mark-read', 'notification.mark-all-read',
            'profile.view', 'profile.update', 'profile.change-password',
        ];

        $pengurusPermissions = array_merge($pembinaPermissions, [
            'forum.close',
            'voting.vote', 'voting.create', 'voting.close',
            'activity.create', 'activity.update', 'activity.delete', 'activity.task.manage',
            'announcement.create', 'announcement.update', 'announcement.delete', 'announcement.publish', 'announcement.archive',
            'document.create', 'document.update', 'document.delete',
        ]);

        $anggotaPermissions = [
            'forum.view', 'forum.create', 'forum.reply',
            'voting.view', 'voting.vote', 'voting.result',
            'activity.view', 'activity.task.view',
            'announcement.view',
            'document.view', 'document.download',
            'notification.view', 'notification.mark-read', 'notification.mark-all-read',
            'profile.view', 'profile.update', 'profile.change-password',
        ];

        $allPermissionNames = array_keys($permissions);
        $superUserPermissions = array_values(array_diff($allPermissionNames, ['voting.vote', 'voting.create']));

        $rolePermissionMap = [
            'Super User' => $superUserPermissions,
            'Pembina' => $pembinaPermissions,
            'Pengurus' => $pengurusPermissions,
            'Anggota' => $anggotaPermissions,
        ];

        DB::transaction(function () use ($roleIds, $permissionIds, $rolePermissionMap) {
            foreach ($rolePermissionMap as $roleName => $permissionNames) {
                $roleId = $roleIds[$roleName] ?? null;

                if ($roleId === null) {
                    continue;
                }

                DB::table('permission_role')->where('role_id', $roleId)->delete();

                $rows = [];

                foreach ($permissionNames as $permissionName) {
                    $permissionId = $permissionIds[$permissionName] ?? null;

                    if ($permissionId === null) {
                        continue;
                    }

                    $rows[] = [
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ];
                }

                if ($rows !== []) {
                    DB::table('permission_role')->insertOrIgnore($rows);
                }
            }
        });
    }
}
