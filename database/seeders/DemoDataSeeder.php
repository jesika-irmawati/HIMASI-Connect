<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $discussionTitles = [
            'Demo HIMASI: Usulan Program Kerja',
            'Demo HIMASI: Evaluasi Workshop',
            'Demo HIMASI: Ide Konten Media Sosial',
        ];

        $votingTitles = [
            'Demo HIMASI: Persetujuan Program Kerja',
            'Demo HIMASI: Pemilihan Tema Kegiatan',
        ];

        $activityTitles = [
            'Demo HIMASI: Workshop Laravel Dasar',
            'Demo HIMASI: Rapat Koordinasi Pengurus',
            'Demo HIMASI: Bakti Sosial',
        ];

        $announcementTitles = [
            'Demo HIMASI: Pengumuman Workshop',
            'Demo HIMASI: Informasi Umum',
            'Demo HIMASI: Arsip Rapat',
        ];

        $documentTitles = [
            'Demo HIMASI: LPJ Rapat Koordinasi',
            'Demo HIMASI: Keputusan Program Kerja',
            'Demo HIMASI: Laporan Workshop',
        ];

        $notificationTitles = [
            'Demo HIMASI: Notifikasi 1',
            'Demo HIMASI: Notifikasi 2',
            'Demo HIMASI: Notifikasi 3',
            'Demo HIMASI: Notifikasi 4',
            'Demo HIMASI: Notifikasi 5',
            'Demo HIMASI: Notifikasi 6',
        ];

        DB::transaction(function () use (
            $discussionTitles,
            $votingTitles,
            $activityTitles,
            $announcementTitles,
            $documentTitles,
            $notificationTitles
        ) {
            $userIds = DB::table('users')
                ->whereIn('email', [
                    'ketua@himasi.test',
                    'pengurus@himasi.test',
                    'anggota@himasi.test',
                    'pembina@himasi.test',
                    'superuser@himasi.test',
                ])
                ->pluck('id', 'email');

            $ketuaId = $userIds['ketua@himasi.test'];
            $pengurusId = $userIds['pengurus@himasi.test'];
            $anggotaId = $userIds['anggota@himasi.test'];

            // Hapus data demo lama dalam urutan aman terhadap foreign key.
            $demoDiscussionIds = DB::table('discussions')
                ->whereIn('title', $discussionTitles)
                ->pluck('id');

            $demoVotingIds = DB::table('votings')
                ->whereIn('title', $votingTitles)
                ->pluck('id');

            $demoActivityIds = DB::table('activities')
                ->whereIn('title', $activityTitles)
                ->pluck('id');

            $demoAnnouncementIds = DB::table('announcements')
                ->whereIn('title', $announcementTitles)
                ->pluck('id');

            DB::table('notifications')
                ->whereIn('title', $notificationTitles)
                ->delete();

            DB::table('documents')
                ->whereIn('title', $documentTitles)
                ->delete();

            DB::table('announcements')
                ->whereIn('title', $announcementTitles)
                ->delete();

            DB::table('tasks')
                ->whereIn('activity_id', $demoActivityIds)
                ->delete();

            DB::table('activities')
                ->whereIn('title', $activityTitles)
                ->delete();

            DB::table('votes')
                ->whereIn('voting_id', $demoVotingIds)
                ->delete();

            DB::table('voting_options')
                ->whereIn('voting_id', $demoVotingIds)
                ->delete();

            DB::table('votings')
                ->whereIn('title', $votingTitles)
                ->delete();

            DB::table('messages')
                ->whereIn('discussion_id', $demoDiscussionIds)
                ->delete();

            DB::table('discussions')
                ->whereIn('title', $discussionTitles)
                ->delete();

            // Forum.
            $discussionIds = [];

            $discussionIds[] = DB::table('discussions')->insertGetId([
                'user_id' => $ketuaId,
                'title' => $discussionTitles[0],
                'description' => 'Topik untuk membahas usulan program kerja HIMASI.',
                'category' => 'Program Kerja',
                'status' => 'open',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ]);

            $discussionIds[] = DB::table('discussions')->insertGetId([
                'user_id' => $pengurusId,
                'title' => $discussionTitles[1],
                'description' => 'Evaluasi kegiatan workshop yang telah dilaksanakan.',
                'category' => 'Evaluasi',
                'status' => 'closed',
                'created_at' => now()->subDays(12),
                'updated_at' => now()->subDays(10),
            ]);

            $discussionIds[] = DB::table('discussions')->insertGetId([
                'user_id' => $anggotaId,
                'title' => $discussionTitles[2],
                'description' => 'Kumpulan ide konten media sosial HIMASI.',
                'category' => 'Umum',
                'status' => 'open',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);

            $messages = [
                [$discussionIds[0], $pengurusId, 'Usulan program kerja sudah cukup lengkap.'],
                [$discussionIds[0], $anggotaId, 'Saya setuju dengan jadwal yang diajukan.'],
                [$discussionIds[0], $ketuaId, 'Terima kasih atas masukannya.'],
                [$discussionIds[1], $ketuaId, 'Workshop berjalan dengan baik.'],
                [$discussionIds[1], $anggotaId, 'Materi bisa ditambahkan dokumentasi.'],
                [$discussionIds[2], $ketuaId, 'Ide konten bulanan sangat bagus.'],
                [$discussionIds[2], $pengurusId, 'Kita bisa buat jadwal konten mingguan.'],
            ];

            foreach ($messages as [$discussionId, $userId, $body]) {
                DB::table('messages')->insert([
                    'discussion_id' => $discussionId,
                    'user_id' => $userId,
                    'body' => $body,
                    'created_at' => now()->subDays(1),
                    'updated_at' => now()->subDays(1),
                ]);
            }

            // Voting.
            $voting1Id = DB::table('votings')->insertGetId([
                'user_id' => $ketuaId,
                'discussion_id' => $discussionIds[0],
                'title' => $votingTitles[0],
                'question' => 'Apakah usulan program kerja disetujui?',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(7),
                'status' => 'active',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);

            $voting2Id = DB::table('votings')->insertGetId([
                'user_id' => $ketuaId,
                'discussion_id' => null,
                'title' => $votingTitles[1],
                'question' => 'Tema kegiatan mana yang dipilih?',
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->subDay(),
                'status' => 'closed',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDay(),
            ]);

            $voting1OptionIds = [
                DB::table('voting_options')->insertGetId([
                    'voting_id' => $voting1Id,
                    'name' => 'Setuju',
                    'description' => 'Menyetujui usulan program kerja.',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ]),
                DB::table('voting_options')->insertGetId([
                    'voting_id' => $voting1Id,
                    'name' => 'Tidak Setuju',
                    'description' => 'Tidak menyetujui usulan program kerja.',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ]),
                DB::table('voting_options')->insertGetId([
                    'voting_id' => $voting1Id,
                    'name' => 'Abstain',
                    'description' => 'Tidak memberikan pilihan.',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ]),
            ];

            $voting2OptionIds = [
                DB::table('voting_options')->insertGetId([
                    'voting_id' => $voting2Id,
                    'name' => 'Teknologi',
                    'description' => 'Tema teknologi.',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5),
                ]),
                DB::table('voting_options')->insertGetId([
                    'voting_id' => $voting2Id,
                    'name' => 'Kewirausahaan',
                    'description' => 'Tema kewirausahaan.',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5),
                ]),
            ];

            $demoVoters = [$ketuaId, $pengurusId, $anggotaId];

            DB::table('votes')->insert([
                ['voting_id' => $voting1Id, 'voting_option_id' => $voting1OptionIds[0], 'user_id' => $demoVoters[0], 'created_at' => now()->subHours(20), 'updated_at' => now()->subHours(20)],
                ['voting_id' => $voting1Id, 'voting_option_id' => $voting1OptionIds[1], 'user_id' => $demoVoters[1], 'created_at' => now()->subHours(18), 'updated_at' => now()->subHours(18)],
                ['voting_id' => $voting1Id, 'voting_option_id' => $voting1OptionIds[0], 'user_id' => $demoVoters[2], 'created_at' => now()->subHours(16), 'updated_at' => now()->subHours(16)],
                ['voting_id' => $voting2Id, 'voting_option_id' => $voting2OptionIds[0], 'user_id' => $demoVoters[0], 'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4)],
                ['voting_id' => $voting2Id, 'voting_option_id' => $voting2OptionIds[1], 'user_id' => $demoVoters[1], 'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4)],
                ['voting_id' => $voting2Id, 'voting_option_id' => $voting2OptionIds[0], 'user_id' => $demoVoters[2], 'created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)],
            ]);

            // Kegiatan.
            $activity1Id = DB::table('activities')->insertGetId([
                'voting_id' => $voting2Id,
                'title' => $activityTitles[0],
                'type' => 'Workshop',
                'description' => 'Workshop Laravel dasar untuk pengurus dan anggota.',
                'starts_at' => now()->addDays(14),
                'location' => 'Ruang Seminar',
                'status' => 'upcoming',
                'image' => null,
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ]);

            $activity2Id = DB::table('activities')->insertGetId([
                'voting_id' => null,
                'title' => $activityTitles[1],
                'type' => 'Rapat',
                'description' => 'Rapat koordinasi pengurus bulanan.',
                'starts_at' => now()->subDays(2),
                'location' => 'Ruang Rapat',
                'status' => 'completed',
                'image' => null,
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(2),
            ]);

            $activity3Id = DB::table('activities')->insertGetId([
                'voting_id' => null,
                'title' => $activityTitles[2],
                'type' => 'Sosial',
                'description' => 'Kegiatan bakti sosial HIMASI.',
                'starts_at' => now()->addDays(30),
                'location' => 'Lingkungan Kampus',
                'status' => 'upcoming',
                'image' => null,
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);

            DB::table('tasks')->insert([
                [
                    'activity_id' => $activity1Id,
                    'user_id' => $pengurusId,
                    'title' => 'Menyiapkan materi workshop',
                    'description' => 'Menyiapkan slide dan modul praktik.',
                    'start_date' => now()->addDays(10)->toDateString(),
                    'due_date' => now()->addDays(13)->toDateString(),
                    'status' => 'in_progress',
                    'created_at' => now()->subDays(3),
                    'updated_at' => now()->subDays(1),
                ],
                [
                    'activity_id' => $activity1Id,
                    'user_id' => $anggotaId,
                    'title' => 'Menyiapkan konsumsi',
                    'description' => 'Mengatur konsumsi peserta workshop.',
                    'start_date' => now()->addDays(12)->toDateString(),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'status' => 'todo',
                    'created_at' => now()->subDays(3),
                    'updated_at' => now()->subDays(3),
                ],
                [
                    'activity_id' => $activity2Id,
                    'user_id' => $ketuaId,
                    'title' => 'Menyusun notulensi rapat',
                    'description' => 'Membuat notulensi rapat koordinasi.',
                    'start_date' => now()->subDays(2)->toDateString(),
                    'due_date' => now()->subDays(1)->toDateString(),
                    'status' => 'done',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'activity_id' => $activity3Id,
                    'user_id' => $anggotaId,
                    'title' => 'Menghubungi mitra bakti sosial',
                    'description' => 'Koordinasi dengan pihak terkait.',
                    'start_date' => now()->addDays(5)->toDateString(),
                    'due_date' => now()->addDays(20)->toDateString(),
                    'status' => 'todo',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
            ]);

            // Pengumuman.
            $announcement1Id = DB::table('announcements')->insertGetId([
                'user_id' => $ketuaId,
                'activity_id' => $activity1Id,
                'title' => $announcementTitles[0],
                'content' => 'Workshop Laravel Dasar akan dilaksanakan dua minggu lagi.',
                'category' => 'Kegiatan',
                'image' => null,
                'is_important' => true,
                'status' => 'published',
                'published_at' => now()->subDay(),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);

            $announcement2Id = DB::table('announcements')->insertGetId([
                'user_id' => $pengurusId,
                'activity_id' => null,
                'title' => $announcementTitles[1],
                'content' => 'Informasi umum untuk seluruh anggota HIMASI.',
                'category' => 'Umum',
                'image' => null,
                'is_important' => false,
                'status' => 'published',
                'published_at' => now()->subDays(3),
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ]);

            DB::table('announcements')->insert([
                'user_id' => $ketuaId,
                'activity_id' => $activity2Id,
                'title' => $announcementTitles[2],
                'content' => 'Arsip rapat koordinasi pengurus bulan ini.',
                'category' => 'Rapat',
                'image' => null,
                'is_important' => false,
                'status' => 'archived',
                'published_at' => now()->subDays(10),
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(9),
            ]);

            // Dokumentasi.
            DB::table('documents')->insert([
                [
                    'user_id' => $pengurusId,
                    'activity_id' => $activity2Id,
                    'title' => $documentTitles[0],
                    'type' => 'LPJ',
                    'description' => 'LPJ rapat koordinasi pengurus.',
                    'file_path' => '/storage/demo/lpj-rapat-koordinasi.pdf',
                    'file_name' => 'lpj-rapat-koordinasi.pdf',
                    'file_mime' => 'application/pdf',
                    'file_size' => 102400,
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $ketuaId,
                    'activity_id' => null,
                    'title' => $documentTitles[1],
                    'type' => 'Keputusan',
                    'description' => 'Keputusan program kerja HIMASI.',
                    'file_path' => '/storage/demo/keputusan-program-kerja.pdf',
                    'file_name' => 'keputusan-program-kerja.pdf',
                    'file_mime' => 'application/pdf',
                    'file_size' => 204800,
                    'created_at' => now()->subDays(4),
                    'updated_at' => now()->subDays(4),
                ],
                [
                    'user_id' => $anggotaId,
                    'activity_id' => $activity1Id,
                    'title' => $documentTitles[2],
                    'type' => 'Laporan',
                    'description' => 'Laporan persiapan workshop.',
                    'file_path' => '/storage/demo/laporan-workshop.pdf',
                    'file_name' => 'laporan-workshop.pdf',
                    'file_mime' => 'application/pdf',
                    'file_size' => 153600,
                    'created_at' => now()->subDays(1),
                    'updated_at' => now()->subDays(1),
                ],
            ]);

            // Notifikasi.
            DB::table('notifications')->insert([
                [
                    'user_id' => $anggotaId,
                    'announcement_id' => $announcement1Id,
                    'type' => 'announcement',
                    'title' => $notificationTitles[0],
                    'content' => 'Pengumuman workshop baru telah diterbitkan.',
                    'read_at' => null,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
                [
                    'user_id' => $pengurusId,
                    'announcement_id' => null,
                    'type' => 'activity',
                    'title' => $notificationTitles[1],
                    'content' => 'Anda mendapat tugas baru pada kegiatan workshop.',
                    'read_at' => now()->subHours(2),
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subHours(2),
                ],
                [
                    'user_id' => $ketuaId,
                    'announcement_id' => null,
                    'type' => 'voting',
                    'title' => $notificationTitles[2],
                    'content' => 'Voting baru tersedia untuk diikuti.',
                    'read_at' => now()->subHours(5),
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subHours(5),
                ],
                [
                    'user_id' => $userIds['pembina@himasi.test'],
                    'announcement_id' => $announcement1Id,
                    'type' => 'announcement',
                    'title' => $notificationTitles[3],
                    'content' => 'Pengumuman workshop baru telah diterbitkan.',
                    'read_at' => null,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
                [
                    'user_id' => $anggotaId,
                    'announcement_id' => null,
                    'type' => 'system',
                    'title' => $notificationTitles[4],
                    'content' => 'Selamat datang di HIMASI Connect.',
                    'read_at' => null,
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $pengurusId,
                    'announcement_id' => $announcement2Id,
                    'type' => 'announcement',
                    'title' => $notificationTitles[5],
                    'content' => 'Informasi umum HIMASI telah diterbitkan.',
                    'read_at' => now()->subHours(1),
                    'created_at' => now()->subDays(3),
                    'updated_at' => now()->subHours(1),
                ],
            ]);
        });
    }
}
