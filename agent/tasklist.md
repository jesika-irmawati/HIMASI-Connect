# Tasklist HIMASI Connect

**Proyek:** HIMASI Connect
**Stack:** Laravel 10.50.5, PHP 8.1.10, Node 26.13.0, npm 11.20.0, Blade, Bootstrap 5, Vite 4, MySQL 8.0.30 (development), SQLite `:memory:` (testing)
**Sumber acuan:** `agent/PRD(1).md`, `agent/design(1).md`, `agent/task-instruction.md`, `AGENTS.md`
**Lokasi tasklist:** `agent/tasklist.md` — menggantikan `.agents/tasklist.md` yang tidak ada di repo
**Terakhir diperbarui:** 2 Desember 2026
**Progress:** **33%** (33/100 task)
**Status:** Task 1.1-1.8, 2.1-2.13, 3.1-3.12 selesai. Konfigurasi testing SQLite `:memory:` dan `withoutVite()` terverifikasi; struktur route web, alias middleware `active`/`permission`, halaman error dasar 403/404/419/500, migration `roles`, `permissions`, `permission_role`, perluasan tabel `users` (profil, role, status, dan login terakhir), tabel domain (`discussions`, `messages`, `votings`, `voting_options`, `votes`, `activities`, `tasks`, `announcements`, `notifications`, `documents`), seeder role/permission/akun demo, dan seeder data demo tersedia. Model `Role`, `Permission`, `User`, `Discussion`, `Message`, `Voting`, `VotingOption`, `Vote`, `Activity`, `Task`, `Announcement`, `Notification`, dan `Document` dengan relasi, helper permission/kelayakan voting/publikasi/notifikasi, scope forum/voting/kegiatan/tugas/pengumuman/notifikasi/dokumen, perlindungan vote, serta cast profil sudah tersedia. Factory untuk seluruh model domain juga tersedia dengan state status/relasi dan data valid sesuai constraint. Belum ada task implementasi fitur yang dikerjakan.

> **Penting:** Jangan menandai task selesai sebelum benar-benar diimplementasikan dan diverifikasi. Setiap satu task atau satu grup task selesai, file ini wajib diperbarui.

---

## Keputusan Final yang Disepakati

- **Cakupan:** PRD-first + ekstra ringan. Semua fitur PRD/design dikerjakan, ditambah toast, polling badge notifikasi, share pengumuman, sound notification opsional, dan cleanup command. **Tanpa Room/chat realtime/websocket** karena tidak ada di PRD; padanan terdekat adalah Forum Diskusi.
- **Peran & hak akses:** dinamis. Tabel `roles`, `permissions`, dan pivot `permission_role`. Permission merupakan daftar tetap yang terikat ke pengecekan kode; yang dinamis adalah pembuatan role dan pemetaan permission oleh Super User.
- **Role sistem:** `Super User`, `Pengurus`, `Anggota`, `Pembina`. Super User memperoleh semua permission kecuali `voting.vote` dan role-nya dikunci agar akses admin tidak hilang. Role sistem tidak dapat dihapus.
- **Jabatan:** Ketua dan Sekretaris adalah `users.position` di dalam kelompok Pengurus, bukan role terpisah.
- **Voting:** Pengurus (termasuk Ketua) dan Anggota boleh memberikan suara. Pembina dan Super User tidak boleh vote. Hasil live dapat dilihat Pengurus/Ketua/Pembina; semua peran dapat melihat hasil setelah voting ditutup.
- **Autentikasi:** login dengan email atau NIM, remember me, logout, reset password via email (mail log untuk lokal). **Tanpa Google OAuth.**
- **UI/UX:** Blade + Bootstrap 5, bahasa Indonesia, layout header + sidebar + offcanvas mobile, palet biru/putih/biru muda/pink/abu, responsif, aksesibel.
- **Testing:** PHPUnit 10 dengan SQLite `:memory:` dan `RefreshDatabase`; gunakan `withoutVite()` pada test.
- **Akun demo:** `superuser@himasi.test`, `ketua@himasi.test`, `pengurus@himasi.test`, `anggota@himasi.test`, `pembina@himasi.test` — password awal `password`.
- **Di luar scope:** Room/chat realtime/websocket, Google OAuth, pengelolaan keuangan, pembayaran iuran, nilai akademik, integrasi sistem akademik, aplikasi Android native.

---

## Legenda & Aturan Update

- `[ ]` = task belum dikerjakan.
- `[x] ✅` = task selesai dan sudah diverifikasi.
- `[Mudah]`, `[Sedang]`, `[Sulit]` = perkiraan tingkat kesulitan.
- Catatan file yang dibuat/diubah ditulis sebagai sub-bullet di bawah task yang selesai.
- **Progress** dihitung dari jumlah task selesai dibagi 100, dikalikan 100%, lalu dibulatkan.
- Setiap selesai satu task/grup: ubah checkbox, tambahkan `✅`, tulis catatan file, perbarui progress dan tanggal.

---

## 1. Project Setup & Configuration

- [x] ✅ Task 1.1 - Menyusun tasklist dan baseline proyek `[Mudah]` (Selesai)
  - **File:** `agent/tasklist.md`
  - **Catatan:** Tasklist 10 kategori dengan 100 task, keputusan final, legenda, aturan update, dan riwayat progress.
- [x] ✅ Task 1.2 - Verifikasi environment Laravel/PHP/Node/MySQL dan siapkan database `HIMASI-Connect` `[Mudah]` (Selesai)
  - **File:** `agent/tasklist.md` (diperbarui); tidak ada perubahan dependency.
  - **Catatan:** Laravel 10.50.5, PHP 8.1.10, Node v26.13.0, npm 11.20.0 (via `npm.cmd`), MySQL 8.0.30. Database `HIMASI-Connect` tersedia (schema `himasi-connect`, utf8mb4_unicode_ci) dan koneksi Laravel berhasil. Catatan lanjutan: `pdo_sqlite` saat itu belum aktif; ekstensi tersebut sudah diaktifkan kemudian pada Task 1.7.
- [x] ✅ Task 1.3 - Install Bootstrap 5, Bootstrap Icons, Popper, dan dependency Vite `[Mudah]` (Selesai)
  - **File:** `package.json`, `package-lock.json`; `node_modules/` dan `public/build/` (gitignored).
  - **Catatan:** Bootstrap 5.3.0, Bootstrap Icons 1.11.0, dan @popperjs/core 2.11.8 terpasang sebagai devDependencies. `vite.config.js` tidak diubah. `npm.cmd run build` berhasil dengan Vite 4.5.14 (61 modules transformed). `npm audit` melaporkan 3 kerentanan pada dependency dev; tidak diperbaiki karena akan mengubah dependency. Import Bootstrap ke entrypoint belum dilakukan dan akan dikerjakan pada task UI/JS terkait.
- [x] ✅ Task 1.4 - Konfigurasi `APP_NAME`, timezone `Asia/Jakarta`, locale `id`, dan faker `id_ID` `[Mudah]` (Selesai)
  - **File:** `.env`, `.env.example`, `config/app.php`.
  - **Catatan:** `APP_NAME="HIMASI Connect"`; `timezone` => `Asia/Jakarta`; `locale` => `id`; `faker_locale` => `id_ID`. Config cache dibersihkan dan nilai runtime diverifikasi via tinker: `HIMASI Connect`, `Asia/Jakarta`, `id`, `id_ID`. `fallback_locale` tetap `en` karena tidak diminta.
- [x] ✅ Task 1.5 - Konfigurasi pagination Bootstrap 5 dan service provider `[Mudah]` (Selesai)
  - **File:** `app/Providers/AppServiceProvider.php`.
  - **Catatan:** `Illuminate\Pagination\Paginator` diimpor dan `Paginator::useBootstrapFive()` dipanggil di `boot()`. Verifikasi render paginator menghasilkan markup Bootstrap 5 dengan class `pagination`, `page-item`, dan `page-link`.
- [x] ✅ Task 1.6 - Konfigurasi filesystem public/private, storage link, dan direktori upload `[Sedang]` (Selesai)
  - **File:** `config/filesystems.php`; direktori `storage/app/public` dan `storage/app/private`; link `public/storage`.
  - **Catatan:** Disk `public` tetap mengarah ke `storage/app/public` dengan URL `/storage`; disk `private` baru mengarah ke `storage/app/private` dengan visibility `private` dan tanpa URL publik. `php artisan storage:link` berhasil membuat junction `public/storage` ke `storage/app/public`. Verifikasi tulis/baca pada kedua disk berhasil; file uji di disk private tidak dapat diakses melalui `public/storage`, lalu file uji dibersihkan.
- [x] ✅ Task 1.7 - Konfigurasi PHPUnit SQLite `:memory:` dan `withoutVite()` pada TestCase `[Sedang]` (Selesai)
  - **File:** `phpunit.xml`, `tests/TestCase.php`, `tests/Feature/TestingConfigurationTest.php`, `.gitignore` (ignore cache PHPUnit), `php.ini` (ekstensi `pdo_sqlite` dan `sqlite3`).
  - **Catatan:** `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` diaktifkan khusus untuk PHPUnit; koneksi utama tetap MySQL (`HIMASI-Connect`). `withoutVite()` ditambahkan di `setUp()` TestCase. **Blocker `pdo_sqlite` dan `sqlite3` sudah terselesaikan:** kedua ekstensi aktif dan koneksi SQLite `:memory:` berhasil diuji. **Hasil verifikasi terakhir `php artisan test`: 4 passed (6 assertions)**, mencakup test konfigurasi SQLite `:memory:` dan test `withoutVite()`. **Warning yang tetap dicatat (belum diperbaiki, di luar scope task ini):** PHPUnit menampilkan `Your XML configuration validates against a deprecated schema. Migrate your XML configuration using "--migrate-configuration"!`; `phpunit.xml` masih memakai schema lama dan perlu dimigrasi pada task lanjutan.
- [x] ✅ Task 1.8 - Konfigurasi struktur route web, middleware alias, dan error pages dasar `[Sedang]` (Selesai)
  - **File:** `routes/web.php`, `app/Http/Kernel.php`, `resources/views/errors/layout.blade.php`, `resources/views/errors/403.blade.php`, `resources/views/errors/404.blade.php`, `resources/views/errors/419.blade.php`, `resources/views/errors/500.blade.php`, `tests/Feature/RouteConfigurationTest.php`.
  - **Catatan:** `routes/web.php` diberi struktur dan konvensi nama route per modul (`auth.*`, `dashboard`, `forum.*`, `voting.*`, `activities.*`, `announcements.*`, `documents.*`, `notifications.*`, `profile.*`, `admin.*`); route `/` dinamai `home` dan route modul tetap didaftarkan pada Task 4.19. Di `Kernel.php`, seluruh alias standar Laravel diverifikasi dan alias aplikasi `active` serta `permission` didaftarkan; kelas middleware-nya baru dibuat pada Task 5.1-5.2 sehingga alias tersebut belum dipakai route mana pun. Empat halaman error dasar 403/404/419/500 dibuat dalam bahasa Indonesia dengan layout mandiri (belum memakai layout aplikasi/Bootstrap; penyempurnaan di Task 6.14). Verifikasi: `php artisan test` **7 passed (22 assertions)**, `php artisan route:list` menampilkan `/` sebagai `home`, dan `php artisan view:cache` berhasil. Warning schema XML PHPUnit yang deprecated masih muncul, sama seperti Task 1.7.

---

## 2. Database & Migration

- [x] ✅ Task 2.1 - Membuat migration `roles`, `permissions`, dan `permission_role` `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_11_29_173458_create_roles_and_permissions_tables.php`, `tests/Feature/RolePermissionSchemaTest.php`.
  - **Catatan:** Tabel `roles` memuat `name` unik, `description` nullable, dan `is_system` untuk proteksi role sistem. Tabel `permissions` memuat `name` unik sebagai kunci pengecekan kode, `label`, `group_name` terindeks untuk pengelompokan UI, dan `description` nullable. Pivot `permission_role` memakai primary key gabungan `role_id` + `permission_id` serta foreign key `cascadeOnDelete` ke kedua tabel. Verifikasi MySQL: `php artisan migrate` berhasil, `migrate:rollback --step=1` menghapus ketiga tabel, lalu migration diterapkan kembali; uji cascade menunjukkan baris pivot terhapus saat role atau permission dihapus. Kompatibilitas SQLite `:memory:` diverifikasi melalui `RefreshDatabase`. `php artisan test`: **9 passed (28 assertions)**. Warning schema XML PHPUnit yang deprecated masih muncul. Model, seeder, dan kolom `role_id` pada `users` belum dibuat pada saat Task 2.1; kolom `role_id` kemudian dibuat pada Task 2.2.
- [x] ✅ Task 2.2 - Membuat migration alter `users`: NIM, HP, prodi, foto, role_id, position, is_active, last_login_at `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_11_29_174405_add_profile_and_role_fields_to_users_table.php`, `tests/Feature/UserProfileSchemaTest.php`.
  - **Catatan:** Kolom `nim` (varchar 20, nullable, unique), `no_hp` (varchar 20, nullable), `prodi` (nullable), `foto` (nullable), `role_id` (foreign key nullable ke `roles.id`, `restrictOnDelete`), `position` (nullable), `is_active` (boolean default `true`), dan `last_login_at` (timestamp nullable) ditambahkan. `down()` dibuat kompatibel MySQL dan SQLite. Verifikasi MySQL: `migrate`, `migrate:rollback --step=1`, lalu `migrate` ulang berhasil; FK `users_role_id_foreign` menolak `role_id` tidak valid (1452) dan menghapus role yang masih dipakai (1451). Pengujian SQLite `:memory:` mencakup tipe/nullability kolom, default aktif, penyimpanan profil/role, unique NIM, dan NIM null ganda: 5 test (51 assertions) lulus. **Keterbatasan:** SQLite tidak menerapkan foreign key yang ditambahkan lewat `ALTER TABLE`, sehingga constraint FK diverifikasi langsung di MySQL; rollback SQLite diuji dengan database file sementara. `php artisan test`: **14 passed (79 assertions)**; `vendor/bin/pint --test`: **56 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.3 - Membuat migration `discussions` `[Mudah]` (Selesai)
  - **File:** `database/migrations/2026_11_30_000001_create_discussions_table.php`, `tests/Feature/ForumSchemaTest.php`.
  - **Catatan:** Tabel `discussions` memuat `id`, `user_id` (FK ke `users`, `restrictOnDelete`), `title`, `description` (text), `category` (varchar 50, default `Umum`, index), `status` enum `open`/`closed` (default `open`, index), dan timestamps. Index gabungan `user_id`+`created_at` ditambahkan untuk daftar diskusi per pengguna. Verifikasi MySQL: migration, rollback, dan migrate ulang berhasil; SQLite: schema, index, foreign key, default kategori/status, serta penolakan status tidak valid terverifikasi. User yang memiliki diskusi tidak dapat dihapus agar riwayat forum tetap terjaga. **Asumsi yang perlu dikonfirmasi:** PRD hanya menyebut `Status_Diskusi` dan filter kategori tanpa daftar nilai; `category` dibuat string dengan default `Umum`, sedangkan `status` dibatasi `open`/`closed` untuk mendukung penutupan topik.
- [x] ✅ Task 2.4 - Membuat migration `messages` `[Mudah]` (Selesai)
  - **File:** `database/migrations/2026_11_30_000002_create_messages_table.php`, `tests/Feature/ForumSchemaTest.php`.
  - **Catatan:** Tabel `messages` memuat `id`, `discussion_id` (FK ke `discussions`, `cascadeOnDelete`), `user_id` (FK ke `users`, `restrictOnDelete`), `body` (text), dan timestamps. Index gabungan `discussion_id`+`created_at` dan `user_id`+`created_at` ditambahkan untuk urutan pesan dan aktivitas pengguna. Verifikasi: rollback `messages` terpisah berhasil, penghapusan diskusi menghapus seluruh pesannya, user yang memiliki pesan tidak dapat dihapus, dan `discussion_id`/`user_id` tidak valid ditolak foreign key. `php artisan test`: **20 passed (147 assertions)**; `vendor/bin/pint --test`: **59 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.5 - Membuat migration `votings` dan `voting_options` `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_11_30_000003_create_votings_and_voting_options_tables.php`, `tests/Feature/VotingSchemaTest.php`.
  - **Catatan:** Tabel `votings` memuat `discussion_id` (nullable, unik, FK ke `discussions` dengan `nullOnDelete`), `title`, `question` (text), `starts_at`, `ends_at`, enum `status` `active`/`closed` (default `active`), timestamps, serta index gabungan `status`+`ends_at`. Relasi 1:1 diskusi-voting sesuai PRD diterapkan lewat unique `discussion_id`, sedangkan voting tetap boleh berdiri sendiri tanpa diskusi. Tabel `voting_options` memuat `voting_id` (FK `cascadeOnDelete`), `name`, `description` nullable, dan timestamps dengan unique `voting_id`+`name`. Verifikasi MySQL: `migrate`, `migrate:rollback --step=1`, lalu `migrate` ulang berhasil. Pengujian SQLite `:memory:` mencakup tipe/nullability kolom, index, foreign key, default status `active`, penolakan status tidak valid, cascade pilihan saat voting dihapus, diskusi yang dihapus tidak menghapus voting (hanya mengosongkan `discussion_id`), batas satu voting per diskusi, unique nama pilihan per voting, dan penolakan FK tidak valid. **Asumsi yang perlu dikonfirmasi:** PRD hanya menyebut `Status_Voting` tanpa daftar nilai, sehingga `status` dibatasi `active`/`closed`; relasi voting-kegiatan belum dibuat karena tabel `activities` baru dikerjakan pada Task 2.7. `php artisan test`: **28 passed (216 assertions)**, dengan `VotingSchemaTest` **8 passed (69 assertions)**; `vendor/bin/pint --test`: **61 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.6 - Membuat migration `votes` dengan unique constraint user+voting `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000001_create_votes_table.php`, `tests/Feature/VoteSchemaTest.php`.
  - **Catatan:** Tabel `votes` memuat `voting_id` (FK ke `votings`, `cascadeOnDelete`), `voting_option_id` (FK ke `voting_options`, `cascadeOnDelete`), `user_id` (FK ke `users`, `restrictOnDelete`), dan timestamps; `created_at` merepresentasikan tanggal/waktu memilih. Unique `user_id`+`voting_id` mencegah suara ganda per pengguna per voting, dan index `voting_id`+`voting_option_id` mendukung agregasi hasil. Verifikasi MySQL: `migrate`, `migrate:rollback --step=1`, lalu `migrate` ulang berhasil; `SHOW CREATE TABLE votes` mengonfirmasi unique `votes_user_id_voting_id_unique`, index `votes_voting_id_voting_option_id_index`, serta FK cascade/restrict. Pengujian SQLite `:memory:` mencakup struktur/tipe/nullability kolom, unique user+voting (termasuk percobaan suara kedua dengan opsi berbeda), satu suara per voting berbeda, banyak pengguna pada opsi yang sama, cascade voting ke opsi dan suara, cascade opsi ke suaranya saja, penolakan hapus user yang memiliki suara, dan penolakan FK tidak valid. **Ketentuan lanjutan (belum diimplementasikan):** suara yang sudah dikirim tidak dapat diubah; aturan ini diterapkan pada model/service/controller voting di Task 3.6 dan 4.9. `php artisan test`: **36 passed (265 assertions)**, dengan `VoteSchemaTest` **8 passed (49 assertions)**; `vendor/bin/pint --test`: **63 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.7 - Membuat migration `activities` `[Mudah]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000002_create_activities_table.php`, `tests/Feature/ActivitySchemaTest.php`.
  - **Catatan:** Tabel `activities` memuat `voting_id` (nullable, unique, FK ke `votings` dengan `nullOnDelete`), `title`, `type` (varchar 50 nullable), `description` (text), `starts_at` (timestamp), `location` (nullable), enum `status` `upcoming`/`ongoing`/`completed`/`cancelled` (default `upcoming`), `image` (nullable), dan timestamps. Index `status` dan `starts_at` ditambahkan. Tidak ada `user_id` atau `ends_at`. Verifikasi: `php artisan test` **41 passed (318 assertions)**, `vendor/bin/pint --test` **65 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.8 - Membuat migration `tasks` (pembagian tugas) `[Mudah]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000003_create_tasks_table.php`, `tests/Feature/TaskSchemaTest.php`.
  - **Catatan:** Tabel `tasks` memuat `activity_id` (FK ke `activities`, `cascadeOnDelete`), `user_id` (FK ke `users`, `restrictOnDelete`), `title`, `description` (text nullable), `start_date` (date nullable), `due_date` (date nullable), enum `status` `todo`/`in_progress`/`done`/`cancelled` (default `todo`), dan timestamps. Index eksplisit `status`; index FK mengikuti konvensi Laravel. Cascade/restrict diverifikasi di MySQL. Verifikasi: `php artisan test` **46 passed (370 assertions)**, `vendor/bin/pint --test` **67 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.9 - Membuat migration `announcements` `[Mudah]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000004_create_announcements_table.php`, `tests/Feature/AnnouncementSchemaTest.php`.
  - **Catatan:** Tabel `announcements` memuat `user_id` (FK ke `users`, `restrictOnDelete`), `activity_id` (nullable, FK ke `activities`, `nullOnDelete`), `title`, `content` (text), `category` (varchar 50, default `Umum`), `image` (nullable), `is_important` (boolean, default false), enum `status` `draft`/`published`/`archived` (default `draft`), `published_at` (timestamp nullable), dan timestamps. Index `status`, `category`, `is_important`, `published_at`, dan composite `(status, published_at)` ditambahkan. Cascade/restrict diverifikasi di MySQL. Verifikasi: `php artisan test` **51 passed (435 assertions)**, `vendor/bin/pint --test` **69 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.10 - Membuat migration `notifications` `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000005_create_notifications_table.php`, `tests/Feature/NotificationSchemaTest.php`.
  - **Catatan:** Tabel `notifications` memuat `user_id` (FK ke `users`, `restrictOnDelete`), `announcement_id` (nullable, FK ke `announcements`, `nullOnDelete`), enum `type` `announcement`/`activity`/`voting`/`system` (default `system`), `title`, `content` (text), `read_at` (timestamp nullable), dan timestamps. Index `type`, `read_at`, composite `(user_id, read_at)`, dan `(user_id, created_at)` ditambahkan. Restrict/nullOnDelete diverifikasi di MySQL. Verifikasi: `php artisan test` **56 passed (486 assertions)**, `vendor/bin/pint --test` **71 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.11 - Membuat migration `documents` `[Sedang]` (Selesai)
  - **File:** `database/migrations/2026_12_01_000006_create_documents_table.php`, `tests/Feature/DocumentSchemaTest.php`.
  - **Catatan:** Tabel `documents` memuat `user_id` (FK ke `users`, `restrictOnDelete`), `activity_id` (nullable, FK ke `activities`, `nullOnDelete`), `title`, `type` (varchar 50, default `Umum`), `description` (text nullable), `file_path`, `file_name`, `file_mime` (nullable), `file_size` (unsignedBigInteger nullable), dan timestamps. Index `type`, `created_at`, dan composite `(user_id, created_at)` ditambahkan. Restrict/nullOnDelete diverifikasi di MySQL. Verifikasi: `php artisan test` **61 passed (549 assertions)**, `vendor/bin/pint --test` **73 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.12 - Membuat seeder roles, permissions, role-permission default, dan akun demo `[Sulit]` (Selesai)
  - **File:** `database/seeders/RolePermissionSeeder.php`, `database/seeders/UserSeeder.php`, `database/seeders/DatabaseSeeder.php`.
  - **Catatan:** Seeder membuat 4 role sistem (`Super User`, `Pengurus`, `Anggota`, `Pembina`), 42 permission, dan pemetaan role-permission (Super User mengecualikan `voting.vote` dan `voting.create`). Pivot disinkronkan dalam transaksi DB. 5 akun demo dibuat dengan password `password`, termasuk Ketua dengan `position = 'Ketua'`. Seeder idempotent dan aman dijalankan berulang. Verifikasi: `php artisan db:seed` dua kali menghasilkan 4 role, 42 permission, 105 pivot, 5 user; `php artisan test` **61 passed (549 assertions)**; `vendor/bin/pint --test` **75 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 2.13 - Membuat seeder data contoh forum, voting, kegiatan, pengumuman, dokumentasi, dan notifikasi `[Sedang]` (Selesai)
  - **File:** `database/seeders/DemoDataSeeder.php`, `database/seeders/DatabaseSeeder.php`.
  - **Catatan:** Seeder menambahkan 3 diskusi, 7 pesan, 2 voting, 5 pilihan, 6 suara, 3 kegiatan, 4 tugas, 3 pengumuman, 3 dokumen, dan 6 notifikasi. Data demo berawalan `Demo HIMASI:` dan dihapus/seed ulang secara atomik dalam transaksi. Verifikasi: jumlah data sesuai rencana; unique constraint voting-discussion, activity-voting, dan user-voting terpenuhi; Pembina dan Super User tidak memiliki vote demo. `php artisan test`: **61 passed (549 assertions)**; `vendor/bin/pint --test`: **76 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.

---

## 3. Models & Relationships

- [x] ✅ Task 3.1 - Membuat model `Role` dengan relasi users, permissions, dan helper `isSystem` `[Sedang]` (Selesai)
  - **File:** `app/Models/Role.php`, `tests/Feature/RoleModelTest.php`.
  - **Catatan:** Model `Role` memakai `HasFactory`, `$fillable` (`name`, `description`, `is_system`), cast boolean `is_system`, default `is_system = false`, relasi `users()` HasMany ke `User`, relasi `permissions()` BelongsToMany ke `Permission` melalui tabel `permission_role` tanpa timestamps, dan helper `isSystem()`. Verifikasi: `RoleModelTest` **5 passed (15 assertions)**; full suite `php artisan test` **66 passed (564 assertions)**; `vendor/bin/pint --test app/Models/Role.php tests/Feature/RoleModelTest.php` **2 file PASS**. Relasi `permissions()` baru diuji penuh pada Task 3.2 setelah model `Permission` tersedia. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.2 - Membuat model `Permission` dengan relasi roles dan grouping `[Mudah]` (Selesai)
  - **File:** `app/Models/Permission.php`, `tests/Feature/PermissionModelTest.php`.
  - **Catatan:** Model `Permission` memakai `HasFactory`, `$fillable` (`name`, `label`, `group_name`, `description`), relasi `roles()` BelongsToMany ke `Role` melalui tabel `permission_role` tanpa timestamps, scope `scopeGroup()` untuk filter `group_name`, dan helper statis `grouped()` yang mengurutkan `group_name` lalu `label` sebelum `groupBy('group_name')`. Verifikasi: `PermissionModelTest` **7 passed (21 assertions)** mencakup pivot dua arah, attach/detach, pivot tanpa kolom timestamp, scope group, grouping, dan unique name; full suite `php artisan test` **73 passed (585 assertions)**; `vendor/bin/pint --test app/Models/Permission.php tests/Feature/PermissionModelTest.php` **2 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.3 - Memperbarui model `User`: relasi role, discussions, votes, tasks, notifications, documents; helper `hasPermission`, `isSuperUser`, `isActive` `[Sulit]` (Selesai)
  - **File:** `app/Models/User.php`, `tests/Feature/UserModelTest.php`.
  - **Catatan:** `$fillable` diperluas dengan `nim`, `no_hp`, `prodi`, `foto`, `role_id`, `position`, `is_active`, `last_login_at`; cast `is_active` boolean dan `last_login_at` datetime; default `is_active = true`. Relasi ditambahkan: `role()` BelongsTo, serta `discussions()`, `messages()`, `votes()`, `tasks()`, `announcements()`, `notifications()`, dan `documents()` HasMany (`messages`/`announcements` untuk inverse relation sesuai plan). `notifications()` sengaja menimpa method trait `Notifiable` agar memakai tabel custom `notifications` berbasis `user_id`. Helper `hasPermission()` murni membaca pivot `permission_role` tanpa bypass Super User; `isSuperUser()` mencocokkan nama role `Super User`; `isActive()` membaca `is_active`. Verifikasi: `UserModelTest` **9 passed (54 assertions)** mencakup fillable/cast profil, default aktif, relasi role, permission pivot, tanpa role, tanpa bypass Super User, integrasi `RolePermissionSeeder`+`UserSeeder`, deklarasi seluruh relasi, dan trait autentikasi; full suite **82 passed (639 assertions)**; Pint **2 file PASS**. Relasi ke model yang belum ada (`Discussion`, `Message`, `Vote`, `Task`, `Announcement`, `Notification`, `Document`) baru diuji deklarasi tipe; pengujian query relasi dilakukan saat model terkait dibuat. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.4 - Membuat model `Discussion` dengan relasi user, messages, voting, dan scope status/search `[Sedang]` (Selesai)
  - **File:** `app/Models/Discussion.php`, `tests/Feature/ForumModelTest.php`.
  - **Catatan:** Model `Discussion` memakai `HasFactory`, `$fillable` (`user_id`, `title`, `description`, `category`, `status`), default `category = 'Umum'` dan `status = 'open'` sesuai migration, relasi `user()` BelongsTo, `messages()` HasMany, dan `voting()` HasOne (karena `votings.discussion_id` unik). Scope: `status()`, `open()`, `closed()`, `category()` (mengabaikan null/kosong), dan `search()` (judul/deskripsi, mengabaikan null/kosong). Helper: `isOpen()`, `isClosed()`. Verifikasi: `ForumModelTest` **8 passed (29 assertions)** mencakup fillable, default, relasi user, scope status/kategori/search, helper, dan deklarasi relasi; full suite **90 passed (668 assertions)**; Pint **2 file PASS**. Relasi `messages()`/`voting()` baru diuji deklarasi tipe karena model `Message`/`Voting` belum dibuat; query relasi diuji pada Task 3.5/3.6. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.5 - Membuat model `Message` dengan relasi discussion dan user `[Mudah]` (Selesai)
  - **File:** `app/Models/Message.php`, `tests/Feature/ForumModelTest.php`.
  - **Catatan:** Model `Message` memakai `HasFactory`, `$fillable` (`discussion_id`, `user_id`, `body`) sesuai migration, relasi `discussion()` BelongsTo ke `Discussion` dan `user()` BelongsTo ke `User`. Tidak ada SoftDeletes/timestamps kustom karena schema hanya memakai `created_at`/`updated_at` bawaan. Verifikasi: `ForumModelTest` **12 passed (37 assertions)** mencakup tabel/fillable message, relasi dua arah, `Discussion::messages()` berisi banyak pesan, dan cascade delete diskusi → pesan; full suite **94 passed (676 assertions)**; Pint **2 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.6 - Membuat model `Voting`, `VotingOption`, dan `Vote` dengan relasi, scope state, dan aturan satu suara `[Sulit]` (Selesai)
  - **File:** `app/Models/Voting.php`, `app/Models/VotingOption.php`, `app/Models/Vote.php`, `tests/Feature/VotingModelTest.php`.
  - **Catatan:** `Voting` memakai `$fillable` (`discussion_id`, `title`, `question`, `starts_at`, `ends_at`, `status`), cast datetime, default `status = 'active'`, relasi `discussion`/`options`/`votes`/`activity`, scope `status`/`active`/`upcoming`/`closed`, serta helper `isOpen`/`isUpcoming`/`isEnded`/`isClosed`/`hasVotedBy`/`canBeVotedBy`. `VotingOption` memiliki relasi `voting`/`votes`. `Vote` memiliki relasi `voting`/`votingOption`/`user`; event `creating` menolak opsi dari voting berbeda, sedangkan `updating`/`deleting` melempar `LogicException` (perlindungan hanya untuk operasi model, bukan query builder/cascade DB). `canBeVotedBy()` mensyaratkan user aktif, permission `voting.vote`, voting terbuka, belum memilih, serta menolak Pembina dan Super User. Verifikasi: `VotingModelTest` **16 passed (61 assertions)** mencakup relasi, scope/helper waktu, kelayakan, unique `user_id+voting_id`, konsistensi opsi-voting, guard update/delete, unique nama opsi per voting, dan cascade voting → opsi/suara; full suite **110 passed (737 assertions)**; Pint **4 file PASS**. Relasi `activity()` baru diuji deklarasi tipe karena model `Activity` belum dibuat. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.7 - Membuat model `Activity` dengan relasi tasks, documents, announcements, voting, dan scope status `[Sedang]` (Selesai)
  - **File:** `app/Models/Activity.php`, `tests/Feature/ActivityModelTest.php`.
  - **Catatan:** Model `Activity` memakai `$fillable` (`voting_id`, `title`, `type`, `description`, `starts_at`, `location`, `status`, `image`), cast `starts_at` datetime, default `status = 'upcoming'`, relasi `voting` BelongsTo serta `tasks`/`announcements`/`documents` HasMany, scope `status`/`upcoming`/`ongoing`/`completed`/`cancelled`/`search`, dan helper `isUpcoming`/`isOngoing`/`isCompleted`/`isCancelled`. Tidak ada `ends_at` karena tidak ada di migration. Relasi `notifications()` **tidak dibuat** karena tabel `notifications` tidak memiliki `activity_id` (hanya `user_id` dan `announcement_id`); menambahkannya akan melanggar schema. Verifikasi: `ActivityModelTest` **7 passed (46 assertions)** mencakup fillable/cast/default, relasi voting, scope status/search, helper, field nullable, deklarasi relasi, dan nullOnDelete voting → activity; full suite **117 passed (783 assertions)**; Pint **2 file PASS**. Relasi `tasks`/`announcements`/`documents` baru diuji deklarasi tipe karena model terkait belum dibuat. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.8 - Membuat model `Task` dengan relasi activity dan user serta scope status `[Mudah]` (Selesai)
  - **File:** `app/Models/Task.php`, `tests/Feature/ActivityModelTest.php`.
  - **Catatan:** Model `Task` memakai `$fillable` (`activity_id`, `user_id`, `title`, `description`, `start_date`, `due_date`, `status`), cast `start_date`/`due_date` date, default `status = 'todo'`, relasi `activity`/`user` BelongsTo, scope `status`/`todo`/`inProgress`/`done`/`cancelled`/`overdue`, dan helper `isOverdue()`. Enum status mengikuti migration: `todo`, `in_progress`, `done`, `cancelled`. `scopeOverdue`/`isOverdue` mengabaikan task tanpa `due_date` serta status `done`/`cancelled`, dan memakai `today()` sehingga due date hari ini belum dianggap terlambat. Verifikasi: `ActivityModelTest` **13 passed (76 assertions)** mencakup fillable/cast/default, relasi activity/user, `Activity::tasks()`, scope status, overdue (kemarin/hari ini/done/cancelled/null), dan cascade activity → task; full suite **123 passed (813 assertions)**; Pint **2 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.9 - Membuat model `Announcement` dengan relasi user, activity, notifications, dan scope published `[Sedang]` (Selesai)
  - **File:** `app/Models/Announcement.php`, `tests/Feature/AnnouncementModelTest.php`.
  - **Catatan:** Model `Announcement` memakai `$fillable` (`user_id`, `activity_id`, `title`, `content`, `category`, `image`, `is_important`, `status`, `published_at`), cast `is_important` boolean dan `published_at` datetime, default `category = 'Umum'`, `is_important = false`, `status = 'draft'`, relasi `user`/`activity` BelongsTo dan `notifications` HasMany (tabel notifications memiliki `announcement_id`), scope `draft`/`published`/`archived`/`important`/`category`/`search`, serta helper `isPublished()`/`isImportant()`. `published()` dan `isPublished()` mensyaratkan status `published`, `published_at` tidak null, dan `published_at <= now`, sehingga pengumuman terjadwal tidak tampil sebelum waktunya. Verifikasi: `AnnouncementModelTest` **8 passed (43 assertions)** mencakup fillable/cast/default, relasi user/activity, `Activity::announcements()`, jadwal publish (lampau/akan datang/null/draft/archived), scope draft/archived/important/category/search, deklarasi relasi notifications, dan nullOnDelete activity → announcement; full suite **131 passed (856 assertions)**; Pint **2 file PASS**. Relasi `notifications()` baru diuji deklarasi tipe karena model `Notification` belum dibuat (Task 3.10). Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.10 - Membuat model `Notification` dengan relasi user dan announcement serta scope unread `[Mudah]` (Selesai)
  - **File:** `app/Models/Notification.php`, `tests/Feature/NotificationModelTest.php`.
  - **Catatan:** Model `Notification` memakai `$fillable` (`user_id`, `announcement_id`, `type`, `title`, `content`, `read_at`), cast `read_at` datetime, default `type = 'system'`, relasi `user`/`announcement` BelongsTo, scope `unread`/`read`/`type`/`forUser`, serta helper `isRead()`/`markAsRead()`. Tabel ini adalah tabel kustom project (bukan polymorphic `notifiable`); `User::notifications()` dan `Announcement::notifications()` sudah diuji memakai relasi HasMany berbasis `user_id`/`announcement_id`. `markAsRead()` mengisi `read_at` dan mengembalikan `false` bila sudah dibaca. Verifikasi: `NotificationModelTest` **9 passed (40 assertions)** mencakup fillable/cast/default, relasi user/announcement, scope baca/tipe/user, idempotensi `markAsRead`, deklarasi relasi, dan nullOnDelete announcement → notification; full suite **140 passed (896 assertions)**; Pint **2 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.11 - Membuat model `Document` dengan relasi user dan activity serta scope type/search `[Sedang]` (Selesai)
  - **File:** `app/Models/Document.php`, `tests/Feature/DocumentModelTest.php`.
  - **Catatan:** Model `Document` memakai `$fillable` (`user_id`, `activity_id`, `title`, `type`, `description`, `file_path`, `file_name`, `file_mime`, `file_size`), cast `file_size` integer, default `type = 'Umum'`, relasi `user`/`activity` BelongsTo, scope `type` (mengabaikan null/kosong) dan `search` (title/description/file_name). `file_path` disimpan apa adanya sebagai private storage path; tidak ada accessor URL publik. Verifikasi: `DocumentModelTest` **8 passed (37 assertions)** mencakup fillable/cast/default, relasi user/activity, `User::documents()`/`Activity::documents()`, scope type/search, deklarasi relasi, dan nullOnDelete activity → document; full suite **148 passed (933 assertions)**; Pint **2 file PASS**. Warning schema XML PHPUnit yang deprecated masih muncul.
- [x] ✅ Task 3.12 - Membuat factory untuk seluruh model domain `[Sedang]` (Selesai)
  - **File:** `database/factories/UserFactory.php` (diperbarui), `RoleFactory.php`, `PermissionFactory.php`, `DiscussionFactory.php`, `MessageFactory.php`, `VotingFactory.php`, `VotingOptionFactory.php`, `VoteFactory.php`, `ActivityFactory.php`, `TaskFactory.php`, `AnnouncementFactory.php`, `NotificationFactory.php`, `DocumentFactory.php`, `tests/Feature/DomainFactoryTest.php`.
  - **Catatan:** Tersedia **13 factory** untuk seluruh model domain. `UserFactory` memakai `Hash::make('password')` sehingga mengikuti `BCRYPT_ROUNDS` (4 saat testing), mengisi profil opsional, `role_id` nullable, serta state `unverified`/`inactive`/`forRole`/`withPassword`. Factory lain menyediakan default sesuai migration dan state status/relasi: `Role` (`system`), `Permission` (`forGroup`), `Discussion` (`closed`, `category`), `Voting` (`forDiscussion`, `upcoming`, `closed`), `VotingOption` (`forVoting`), `Vote` (`forOption`), `Activity` (`forVoting`, `ongoing`, `completed`, `cancelled`), `Task` (`inProgress`, `done`, `cancelled`, `overdue`, `withoutDates`), `Announcement` (`forActivity`, `published`, `scheduled`, `archived`, `important`), `Notification` (`forAnnouncement`, `read`, `unread`, `type`), dan `Document` (`forActivity`, `type`). Constraint unik dijaga: nama role/permission unik, satu voting per diskusi, satu activity per voting, nama opsi unik per voting, serta satu suara per user per voting. `VoteFactory` membuat opsi yang konsisten dengan voting dan mendukung opsi eksplisit tanpa `voting_id`. Verifikasi: `DomainFactoryTest` **19 passed (123 assertions)** mencakup pembuatan data, relasi, default/state, hashing password, integritas unique, konsistensi opsi-voting, dan graph domain lengkap; full suite **167 passed (1056 assertions)**; Pint **110 file PASS**. Tidak ada model yang diubah. Warning schema XML PHPUnit yang deprecated masih muncul.

---

## 4. Backend Logic & API

- [ ] Task 4.1 - Membuat auth controller: login email/NIM, remember me, logout, dan update `last_login_at` `[Sulit]`
  - Target: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Requests/Auth/LoginRequest.php`.
- [ ] Task 4.2 - Membuat alur reset password dan halaman terkait `[Sedang]`
  - Target: `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `app/Http/Controllers/Auth/NewPasswordController.php`, view auth.
- [ ] Task 4.3 - Membuat dashboard controller: statistik, kegiatan mendatang, pengumuman terbaru, dan kalender bulanan `[Sulit]`
  - Target: `app/Http/Controllers/DashboardController.php`.
- [ ] Task 4.4 - Membuat forum controller: daftar, pencarian, filter kategori, dan panel topik populer `[Sedang]`
  - Target: `app/Http/Controllers/Forum/DiscussionController.php`.
- [ ] Task 4.5 - Membuat alur buat topik dan detail diskusi `[Sedang]`
  - Target: `DiscussionController`, `StoreDiscussionRequest`, view forum.
- [ ] Task 4.6 - Membuat alur balasan dan penutupan topik dengan policy `[Sedang]`
  - Target: `app/Http/Controllers/Forum/MessageController.php`, `app/Policies/DiscussionPolicy.php`.
- [ ] Task 4.7 - Membuat voting controller: daftar aktif/riwayat dan filter `[Sedang]`
  - Target: `app/Http/Controllers/Voting/VotingController.php`.
- [ ] Task 4.8 - Membuat alur buat voting beserta pilihan dan validasinya `[Sulit]`
  - Target: `VotingController`, `StoreVotingRequest`, view voting.
- [ ] Task 4.9 - Membuat alur vote, pencegahan suara ganda, eligibility, dan visibilitas hasil `[Sulit]`
  - Target: `app/Http/Controllers/Voting/VoteController.php`, `VotingService`.
- [ ] Task 4.10 - Membuat aksi tutup voting dan integrasi dengan scheduler `[Sedang]`
  - Target: `VotingController`, `VotingService`, command sinkronisasi.
- [ ] Task 4.11 - Membuat activity controller CRUD, pencarian, filter status, dan upload gambar `[Sulit]`
  - Target: `app/Http/Controllers/ActivityController.php`, `StoreActivityRequest`, `UpdateActivityRequest`.
- [ ] Task 4.12 - Membuat CRUD pembagian tugas kegiatan dan notifikasi ke assignee `[Sedang]`
  - Target: `app/Http/Controllers/ActivityTaskController.php`, `StoreTaskRequest`.
- [ ] Task 4.13 - Membuat announcement controller CRUD/publish, pencarian, filter, arsip, dan gambar `[Sulit]`
  - Target: `app/Http/Controllers/AnnouncementController.php`, `StoreAnnouncementRequest`, `UpdateAnnouncementRequest`.
- [ ] Task 4.14 - Membuat document controller CRUD, upload, download terproteksi, dan filter `[Sulit]`
  - Target: `app/Http/Controllers/DocumentController.php`, `StoreDocumentRequest`, `DocumentDownloadController`.
- [ ] Task 4.15 - Membuat user management controller: CRUD, pencarian, filter, status, dan reset password `[Sulit]`
  - Target: `app/Http/Controllers/Admin/UserController.php`, request user.
- [ ] Task 4.16 - Membuat role management controller: CRUD role, pemetaan permission, dan proteksi role sistem `[Sulit]`
  - Target: `app/Http/Controllers/Admin/RoleController.php`, request role.
- [ ] Task 4.17 - Membuat notification controller: daftar, filter, tandai baca, tandai semua, dan endpoint polling unread count `[Sedang]`
  - Target: `app/Http/Controllers/NotificationController.php`.
- [ ] Task 4.18 - Membuat profile controller: edit data, foto, dan ganti password `[Sedang]`
  - Target: `app/Http/Controllers/ProfileController.php`, request profile.
- [ ] Task 4.19 - Mendefinisikan seluruh route web, resource route, dan middleware permission `[Sedang]`
  - Target: `routes/web.php`.
- [ ] Task 4.20 - Membuat service `NotificationService`, `VotingService`, dan `ActivityService` `[Sulit]`
  - Target: `app/Services/NotificationService.php`, `app/Services/VotingService.php`, `app/Services/ActivityService.php`.

---

## 5. Security (Input Sanitization, Rate Limiting, XSS Protection, CSRF)

- [ ] Task 5.1 - Membuat middleware `EnsureUserIsActive` dan logout otomatis untuk akun nonaktif `[Sedang]`
  - Target: `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Kernel.php`.
- [ ] Task 5.2 - Membuat middleware `EnsurePermission`, Gate `permission`, dan helper pengecekan di Blade `[Sedang]`
  - Target: `app/Http/Middleware/EnsurePermission.php`, `app/Providers/AuthServiceProvider.php`, `app/Models/User.php`.
- [ ] Task 5.3 - Membuat Form Request untuk auth, forum, voting, kegiatan, pengumuman, dokumen, user, role, dan profil `[Sulit]`
  - Target: `app/Http/Requests/**`.
- [ ] Task 5.4 - Menerapkan rate limiting login 5 percobaan/menit dan throttle aksi tulis `[Sedang]`
  - Target: `app/Http/Requests/Auth/LoginRequest.php`, `routes/web.php`.
- [ ] Task 5.5 - Menerapkan sanitasi input teks, escape output, CSRF, dan validasi file upload `[Sedang]`
  - Target: Form Request, Blade, `config/filesystems.php`.
- [ ] Task 5.6 - Melindungi akun: tidak bisa menonaktifkan diri sendiri dan minimal satu Super User aktif `[Sedang]`
  - Target: `UserController`, `UserPolicy`/service.
- [ ] Task 5.7 - Melindungi role sistem: Super User tidak bisa dihapus dan permission-nya tidak bisa diubah `[Sedang]`
  - Target: `RoleController`, `RolePolicy`/service.
- [ ] Task 5.8 - Menulis test otorisasi permission per peran dan respons 403 `[Sulit]`
  - Target: `tests/Feature/AuthorizationTest.php`.

---

## 6. Frontend & Blade Views (Ikuti design.md)

- [ ] Task 6.1 - Membuat layout auth split-screen: branding kiri, form login/reset kanan `[Sedang]`
  - Target: `resources/views/layouts/auth.blade.php`, `resources/views/auth/*`.
- [ ] Task 6.2 - Membuat layout app: header, sidebar permission-aware, offcanvas mobile, dropdown akun `[Sulit]`
  - Target: `resources/views/layouts/app.blade.php`, `resources/views/partials/sidebar.blade.php`, `header.blade.php`.
- [ ] Task 6.3 - Membuat komponen Blade reusable: page header, stat card, empty state, badge status, alert, modal konfirmasi `[Sedang]`
  - Target: `resources/views/components/*`.
- [ ] Task 6.4 - Membuat halaman dashboard: stat cards, jadwal, pengumuman, kalender, aktivitas `[Sulit]`
  - Target: `resources/views/dashboard.blade.php`, partial kalender.
- [ ] Task 6.5 - Membuat halaman forum: index, create, show, panel populer, dan panduan `[Sulit]`
  - Target: `resources/views/forum/*`.
- [ ] Task 6.6 - Membuat halaman voting: index, create, show, hasil/progress, dan status partisipasi `[Sulit]`
  - Target: `resources/views/voting/*`.
- [ ] Task 6.7 - Membuat halaman kegiatan: index, create/edit, show, dan manajemen tugas `[Sulit]`
  - Target: `resources/views/activities/*`.
- [ ] Task 6.8 - Membuat halaman pengumuman: index, create/edit, show, arsip, dan panel penting `[Sulit]`
  - Target: `resources/views/announcements/*`.
- [ ] Task 6.9 - Membuat halaman dokumentasi: index, create/edit, show/download, filter kategori/tanggal `[Sulit]`
  - Target: `resources/views/documents/*`.
- [ ] Task 6.10 - Membuat halaman manajemen pengguna: index, create/edit, reset password, filter `[Sulit]`
  - Target: `resources/views/admin/users/*`.
- [ ] Task 6.11 - Membuat halaman manajemen role: index, create/edit permission matrix, proteksi role sistem `[Sulit]`
  - Target: `resources/views/admin/roles/*`.
- [ ] Task 6.12 - Membuat halaman notifikasi: daftar, filter, tandai baca, empty state `[Sedang]`
  - Target: `resources/views/notifications/*`.
- [ ] Task 6.13 - Membuat halaman profil: kartu info, form edit, foto, dan ganti password `[Sedang]`
  - Target: `resources/views/profile/*`.
- [ ] Task 6.14 - Membuat error pages 403/404/419/500 dan pengecekan responsif `[Sedang]`
  - Target: `resources/views/errors/*`.

---

## 7. JavaScript & Realtime Features

- [ ] Task 7.1 - Menginisialisasi Bootstrap bundle JS, tooltip, dropdown, modal, dan offcanvas `[Mudah]`
  - Target: `resources/js/app.js`, `resources/js/bootstrap.js`.
- [ ] Task 7.2 - Membuat toast flash, auto-dismiss, dan submit spinner `[Sedang]`
  - Target: `resources/js/app.js`, `resources/views/partials/toast.blade.php`.
- [ ] Task 7.3 - Membuat polling unread notification badge setiap 60 detik `[Sedang]`
  - Target: `resources/js/app.js`, route polling, `NotificationController`.
- [ ] Task 7.4 - Membuat sound notification beep opsional dengan toggle `localStorage` `[Sedang]`
  - Target: `resources/js/app.js`, partial header.
- [ ] Task 7.5 - Membuat share pengumuman via Web Share API dengan fallback copy link `[Sedang]`
  - Target: `resources/js/app.js`, view announcement detail.

---

## 8. Additional Features (Sound Notification, Share, Toast, System Message, dll)

- [ ] Task 8.1 - Membuat notifikasi otomatis saat pengumuman dipublikasikan ke user aktif `[Sedang]`
  - Target: `app/Services/NotificationService.php`, `AnnouncementController`.
- [ ] Task 8.2 - Membuat notifikasi otomatis saat tugas kegiatan diberikan ke user `[Sedang]`
  - Target: `app/Services/NotificationService.php`, `ActivityTaskController`.
- [ ] Task 8.3 - Membuat notifikasi sistem saat voting dibuat dan ditutup `[Sedang]`
  - Target: `app/Services/NotificationService.php`, `VotingService`.
- [ ] Task 8.4 - Menerapkan tandai baca saat notifikasi diklik, tandai semua baca, dan unread count `[Sedang]`
  - Target: `NotificationController`, `resources/views/notifications/*`.
- [ ] Task 8.5 - Menambahkan label tipe notifikasi (pengumuman, kegiatan, voting, sistem) beserta ikon `[Mudah]`
  - Target: model/notification view, partial header.
- [ ] Task 8.6 - Menerapkan feedback sukses/gagal dengan toast/alert, transaksi database, dan jaminan data gagal tidak tampil berhasil `[Sedang]`
  - Target: controller, service, `resources/views/partials/*`.

---

## 9. Cleanup Command & Scheduler

- [ ] Task 9.1 - Membuat artisan command `himasi:cleanup` untuk menghapus notifikasi terbaca lebih dari 30 hari `[Sedang]`
  - Target: `app/Console/Commands/CleanupCommand.php`.
- [ ] Task 9.2 - Membuat artisan command `himasi:sync-votings` untuk membuka/menutup voting sesuai waktu `[Sedang]`
  - Target: `app/Console/Commands/SyncVotingsCommand.php`.
- [ ] Task 9.3 - Mendaftarkan scheduler harian cleanup dan sinkronisasi voting setiap 5 menit `[Mudah]`
  - Target: `app/Console/Kernel.php`.
- [ ] Task 9.4 - Menambahkan log hasil command dan test command `[Sedang]`
  - Target: `app/Console/Commands/*`, `tests/Feature/CommandTest.php`.

---

## 10. Final Polish & Bug Fixes

- [ ] Task 10.1 - Menulis feature test auth: login email/NIM, akun nonaktif, dan rate limit `[Sulit]`
  - Target: `tests/Feature/AuthTest.php`.
- [ ] Task 10.2 - Menulis feature test forum dan otorisasi topik/balasan `[Sedang]`
  - Target: `tests/Feature/ForumTest.php`.
- [ ] Task 10.3 - Menulis feature test voting: satu suara, Pembina/Super User tidak vote, dan visibilitas hasil `[Sulit]`
  - Target: `tests/Feature/VotingTest.php`.
- [ ] Task 10.4 - Menulis feature test kegiatan, pengumuman, dokumentasi, dan upload `[Sulit]`
  - Target: `tests/Feature/ActivityTest.php`, `AnnouncementTest.php`, `DocumentTest.php`.
- [ ] Task 10.5 - Menulis feature test pengguna, role, dan perubahan permission `[Sulit]`
  - Target: `tests/Feature/UserManagementTest.php`, `RoleManagementTest.php`.
- [ ] Task 10.6 - Menulis feature test notifikasi, profil, dan cleanup command `[Sedang]`
  - Target: `tests/Feature/NotificationTest.php`, `ProfileTest.php`, `CommandTest.php`.
- [ ] Task 10.7 - Menjalankan `vendor/bin/pint` dan memperbaiki style PHP `[Mudah]`
  - Target: seluruh file PHP.
- [ ] Task 10.8 - Menjalankan `npm run build` dan memverifikasi asset Bootstrap/Icons `[Mudah]`
  - Target: `public/build/*`.
- [ ] Task 10.9 - Smoke test manual semua role, responsif, empty state, error state, dan perbaikan bug `[Sulit]`
  - Target: seluruh halaman utama.
- [ ] Task 10.10 - Memperbarui tasklist final, dokumentasi akun demo, dan progress 100% `[Mudah]`
  - Target: `agent/tasklist.md`, `README.md`.

---

## Riwayat Progress

| Tanggal | Progress | Catatan |
|---|---|---|
| 28 November 2026 | 1% (1/100) | Tasklist dibuat; Task 1.1 selesai. Belum ada task implementasi yang dikerjakan. |
| 28 November 2026 | 2% (2/100) | Task 1.2 selesai: environment dan koneksi database `HIMASI-Connect` terverifikasi. |
| 28 November 2026 | 3% (3/100) | Task 1.3 selesai: Bootstrap 5.3.0, Bootstrap Icons 1.11.0, dan Popper 2.11.8 terpasang; build Vite berhasil. |
| 28 November 2026 | 4% (4/100) | Task 1.4 selesai: APP_NAME, timezone, locale, dan faker locale dikonfigurasi. |
| 28 November 2026 | 5% (5/100) | Task 1.5 selesai: pagination Bootstrap 5 dikonfigurasi secara global. |
| 28 November 2026 | 6% (6/100) | Task 1.6 selesai: disk public/private, direktori upload, dan storage link disiapkan. |
| 28 November 2026 | 7% (7/100) | Task 1.7 selesai: konfigurasi PHPUnit SQLite `:memory:` dan `withoutVite()` diterapkan; blocker `pdo_sqlite` dilaporkan. |
| 28 November 2026 | 7% (7/100) | Blocker Task 1.7 terselesaikan: `pdo_sqlite`/`sqlite3` aktif, SQLite `:memory:` dan `withoutVite()` terverifikasi, 4 test lulus. |
| 29 November 2026 | 8% (8/100) | Task 1.8 selesai: struktur route web dan konvensi nama route, alias middleware `active`/`permission`, serta halaman error dasar 403/404/419/500 ditambahkan; 7 test lulus (22 assertions). |
| 29 November 2026 | 9% (9/100) | Task 2.1 selesai: migration `roles`, `permissions`, dan `permission_role` dibuat; foreign key cascade, rollback, dan kompatibilitas SQLite terverifikasi; 9 test lulus (28 assertions). |
| 30 November 2026 | 10% (10/100) | Task 2.2 selesai: migration alter `users` (NIM, HP, prodi, foto, role_id, position, is_active, last_login_at) dan pengujian schema diperluas; FK `role_id` memakai `restrictOnDelete`, rollback MySQL/SQLite berhasil, 14 test lulus (79 assertions), Pint 56 file lulus. |
| 30 November 2026 | 11% (11/100) | Task 2.3 selesai: migration `discussions` dengan FK `user_id` restrict, kategori/status terindeks, dan pengujian schema forum; rollback MySQL/SQLite berhasil. |
| 30 November 2026 | 12% (12/100) | Task 2.4 selesai: migration `messages` dengan cascade dari diskusi, FK `user_id` restrict, index urutan pesan, dan pengujian cascade/FK; 20 test lulus (147 assertions), Pint 59 file lulus. |
| 1 Desember 2026 | 13% (13/100) | Task 2.5 selesai: migration `votings` dan `voting_options` dengan relasi 1:1 diskusi-voting, status `active`/`closed`, cascade pilihan, dan pengujian schema; 28 test lulus (216 assertions), Pint 61 file lulus. |
| 1 Desember 2026 | 14% (14/100) | Task 2.6 selesai: migration `votes` dengan FK voting/opsi cascade, user restrict, unique user+voting, index agregasi hasil, dan pengujian schema; 36 test lulus (265 assertions), Pint 63 file lulus. |
| 1 Desember 2026 | 15% (15/100) | Task 2.7 selesai: migration `activities` dengan FK `voting_id` nullable/unique/nullOnDelete, enum status 4 nilai, index `status`/`starts_at`, dan pengujian schema; 41 test lulus (318 assertions), Pint 65 file lulus. |
| 1 Desember 2026 | 16% (16/100) | Task 2.8 selesai: migration `tasks` dengan FK `activity_id` cascade, `user_id` restrict, enum status 4 nilai, index `status`, dan pengujian schema; cascade/restrict diverifikasi MySQL; 46 test lulus (370 assertions), Pint 67 file lulus. |
| 1 Desember 2026 | 17% (17/100) | Task 2.9 selesai: migration `announcements` dengan FK `user_id` restrict, `activity_id` nullOnDelete, enum status `draft`/`published`/`archived`, index yang diperlukan, dan pengujian schema; cascade/restrict diverifikasi MySQL; 51 test lulus (435 assertions), Pint 69 file lulus. |
| 1 Desember 2026 | 18% (18/100) | Task 2.10 selesai: migration `notifications` dengan FK `user_id` restrict, `announcement_id` nullOnDelete, enum `type` 4 nilai, `read_at` nullable, index yang diperlukan, dan pengujian schema; restrict/nullOnDelete diverifikasi MySQL; 56 test lulus (486 assertions), Pint 71 file lulus. |
| 1 Desember 2026 | 19% (19/100) | Task 2.11 selesai: migration `documents` dengan FK `user_id` restrict, `activity_id` nullOnDelete, `type` varchar default `Umum`, metadata file, index yang diperlukan, dan pengujian schema; restrict/nullOnDelete diverifikasi MySQL; 61 test lulus (549 assertions), Pint 73 file lulus. |
| 1 Desember 2026 | 20% (20/100) | Task 2.12 selesai: seeder role/permission (4 role, 42 permission), pemetaan role-permission dalam transaksi DB, dan 5 akun demo; idempotent; Super User tanpa `voting.vote` dan `voting.create`; 61 test lulus (549 assertions), Pint 75 file lulus. |
| 1 Desember 2026 | 21% (21/100) | Task 2.13 selesai: DemoDataSeeder dengan 3 diskusi, 7 pesan, 2 voting, 5 pilihan, 6 suara, 3 kegiatan, 4 tugas, 3 pengumuman, 3 dokumen, 6 notifikasi; reseed atomik dan idempotent; unique constraint terpenuhi; Pembina/Super User tanpa vote demo; 61 test lulus (549 assertions), Pint 76 file lulus. |
| 2 Desember 2026 | 22% (22/100) | Task 3.1 selesai: model `Role` dengan relasi `users`/`permissions`, helper `isSystem`, cast boolean, dan default non-sistem; `RoleModelTest` 5 test lulus (15 assertions); full suite 66 passed (564 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 23% (23/100) | Task 3.2 selesai: model `Permission` dengan relasi pivot `roles`, scope `group`, dan helper `grouped`; `PermissionModelTest` 7 test lulus (21 assertions) mencakup pivot dua arah, attach/detach, pivot tanpa timestamps, grouping, dan unique name; full suite 73 passed (585 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 24% (24/100) | Task 3.3 selesai: model `User` dengan relasi `role`/domain, helper `hasPermission` (tanpa bypass Super User), `isSuperUser`, `isActive`, cast profil, dan override `notifications()` ke tabel custom; `UserModelTest` 9 test lulus (54 assertions) termasuk integrasi seeder; full suite 82 passed (639 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 25% (25/100) | Task 3.4 selesai: model `Discussion` dengan relasi `user`/`messages`/`voting`, default kategori/status, scope status/kategori/search, dan helper `isOpen`/`isClosed`; `ForumModelTest` 8 test lulus (29 assertions); full suite 90 passed (668 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 26% (26/100) | Task 3.5 selesai: model `Message` dengan relasi `discussion`/`user`, fillable sesuai migration, dan tanpa SoftDeletes; `ForumModelTest` 12 test lulus (37 assertions) termasuk relasi dua arah dan cascade delete diskusi → pesan; full suite 94 passed (676 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 27% (27/100) | Task 3.6 selesai: model `Voting`/`VotingOption`/`Vote` dengan relasi, scope/helper status-waktu, `canBeVotedBy` (aktif + permission + terbuka + belum memilih, menolak Pembina/Super User), unique satu suara, guard opsi satu voting, proteksi update/delete model, dan cascade voting; `VotingModelTest` 16 test lulus (61 assertions); full suite 110 passed (737 assertions), Pint 4 file lulus. |
| 2 Desember 2026 | 28% (28/100) | Task 3.7 selesai: model `Activity` dengan relasi voting/tasks/announcements/documents, default `upcoming`, scope status/search, helper status, dan tanpa `ends_at`; `notifications()` tidak dibuat karena schema tidak memiliki `activity_id`; `ActivityModelTest` 7 test lulus (46 assertions); full suite 117 passed (783 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 29% (29/100) | Task 3.8 selesai: model `Task` dengan relasi activity/user, default `todo`, cast tanggal, scope status + overdue, dan helper `isOverdue`; `ActivityModelTest` 13 test lulus (76 assertions) termasuk overdue dan cascade activity → task; full suite 123 passed (813 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 30% (30/100) | Task 3.9 selesai: model `Announcement` dengan relasi user/activity/notifications, default draft/Umum, scope draft/published/archived/important/category/search, dan helper `isPublished` berbasis jadwal; `AnnouncementModelTest` 8 test lulus (43 assertions) termasuk jadwal publish dan nullOnDelete activity; full suite 131 passed (856 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 31% (31/100) | Task 3.10 selesai: model `Notification` dengan relasi user/announcement, default `system`, scope unread/read/type/forUser, helper `isRead`/`markAsRead` idempotent; `User::notifications()` dan `Announcement::notifications()` terverifikasi memakai tabel kustom; `NotificationModelTest` 9 test lulus (40 assertions); full suite 140 passed (896 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 32% (32/100) | Task 3.11 selesai: model `Document` dengan relasi user/activity, default `Umum`, cast `file_size` integer, scope type/search, dan `file_path` privat tanpa URL publik; `DocumentModelTest` 8 test lulus (37 assertions) termasuk relasi user/activity dan nullOnDelete activity; full suite 148 passed (933 assertions), Pint 2 file lulus. |
| 2 Desember 2026 | 33% (33/100) | Task 3.12 selesai: 13 factory domain (User diperbarui + 12 factory baru) dengan default/state sesuai migration, password mengikuti `BCRYPT_ROUNDS`, relasi konsisten, serta penjagaan unique role/permission, voting per diskusi, activity per voting, opsi per voting, dan suara per user; `DomainFactoryTest` 19 test lulus (123 assertions); full suite 167 passed (1056 assertions), Pint 110 file lulus. |
