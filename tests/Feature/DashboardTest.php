<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use App\Models\Voting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    private const VIEW_PERMISSIONS = [
        'forum.view',
        'voting.view',
        'activity.view',
        'announcement.view',
        'document.view',
        'notification.view',
        'profile.view',
        'activity.task.view',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_route_is_registered_at_expected_path(): void
    {
        $this->assertTrue(Route::has('dashboard'));
        $this->assertSame(url('/dashboard'), route('dashboard'));
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('auth.login'));

        $this->getJson(route('dashboard'))
            ->assertUnauthorized();
    }

    public function test_inactive_user_is_logged_out_and_redirected_from_dashboard(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_active_user_can_render_dashboard(): void
    {
        $user = $this->makeUserWithRole('Anggota', [
            'name' => 'Anggota Uji',
            'last_login_at' => now()->subHour(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selamat Datang di HIMASI Connect')
            ->assertSee('Anggota HIMASI')
            ->assertSee('Kalender Kegiatan')
            ->assertSee('Desember 2026')
            ->assertSee(route('auth.logout'));
    }

    public function test_super_user_dashboard_shows_system_statistics_and_admin_navigation(): void
    {
        $user = $this->makeUserWithRole('Super User', [
            'name' => 'Admin Uji',
        ], ['user.view', 'role.view']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Super User')
            ->assertSee('Total Pengguna')
            ->assertSee('Pengguna Aktif')
            ->assertSee('Total Peran')
            ->assertSee('Izin Akses')
            ->assertSee('Akses Super User')
            ->assertSee('Manajemen Pengguna dan Hak Akses')
            ->assertDontSee('Tugas Saya')
            ->assertDontSee('Voting Aktif');
    }

    public function test_pengurus_dashboard_shows_tasks_and_position(): void
    {
        $user = $this->makeUserWithRole('Pengurus', [
            'name' => 'Ketua Uji',
            'position' => 'Ketua',
        ], ['voting.vote', 'activity.create']);

        $activity = Activity::factory()->create([
            'title' => 'Rapat Koordinasi Uji',
            'starts_at' => now()->addDays(3),
            'status' => 'upcoming',
        ]);

        Task::factory()->create([
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'title' => 'Tugas Pengurus Uji',
            'status' => 'in_progress',
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengurus · Ketua')
            ->assertSee('Tugas Saya')
            ->assertSee('Tugas Pengurus Uji')
            ->assertSee('Voting Aktif')
            ->assertSee('Manajemen Kegiatan')
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');
    }

    public function test_anggota_dashboard_shows_tasks_and_voting_participation(): void
    {
        $user = $this->makeUserWithRole('Anggota', [
            'name' => 'Anggota Uji',
        ], ['voting.vote']);

        $activity = Activity::factory()->create([
            'title' => 'Workshop Anggota Uji',
            'starts_at' => now()->addDays(5),
            'status' => 'upcoming',
        ]);

        Task::factory()->create([
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'title' => 'Tugas Anggota Uji',
            'status' => 'todo',
            'due_date' => now()->addDays(4)->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Anggota HIMASI')
            ->assertSee('Tugas Saya')
            ->assertSee('Tugas Anggota Uji')
            ->assertSee('Partisipasi voting aktif')
            ->assertSee('Voting Aktif')
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');
    }

    public function test_pembina_dashboard_shows_monitoring_information_without_voting_participation(): void
    {
        $user = $this->makeUserWithRole('Pembina', [
            'name' => 'Pembina Uji',
        ], ['voting.result']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pembina HIMASI')
            ->assertSee('Panduan Pembina')
            ->assertSee('Voting Selesai')
            ->assertSee('tidak memberikan suara dalam voting')
            ->assertDontSee('Tugas Saya')
            ->assertDontSee('Voting Aktif')
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');
    }

    public function test_dashboard_only_lists_upcoming_activities_in_the_schedule(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        Activity::factory()->create([
            'title' => 'Kegiatan Mendatang Uji',
            'starts_at' => now()->addDays(2),
            'status' => 'upcoming',
        ]);

        Activity::factory()->create([
            'title' => 'Kegiatan Lampau Uji',
            'starts_at' => now()->subMonth(),
            'status' => 'upcoming',
        ]);

        Activity::factory()->create([
            'title' => 'Kegiatan Berlangsung Uji',
            'starts_at' => now()->addMonths(2),
            'status' => 'ongoing',
        ]);

        Activity::factory()->create([
            'title' => 'Kegiatan Selesai Uji',
            'starts_at' => now()->addMonths(3),
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kegiatan Mendatang Uji')
            ->assertSee('1 kegiatan')
            ->assertDontSee('Kegiatan Lampau Uji')
            ->assertDontSee('Kegiatan Berlangsung Uji')
            ->assertDontSee('Kegiatan Selesai Uji');
    }

    public function test_dashboard_only_lists_published_announcements_in_latest_order(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        Announcement::factory()->published()->create([
            'title' => 'Pengumuman Lama Uji',
            'published_at' => now()->subDays(3),
        ]);

        Announcement::factory()->published()->create([
            'title' => 'Pengumuman Baru Uji',
            'published_at' => now()->subDay(),
        ]);

        Announcement::factory()->create([
            'title' => 'Pengumuman Draf Uji',
        ]);

        Announcement::factory()->scheduled()->create([
            'title' => 'Pengumuman Terjadwal Uji',
        ]);

        Announcement::factory()->archived()->create([
            'title' => 'Pengumuman Arsip Uji',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Pengumuman Baru Uji', 'Pengumuman Lama Uji'])
            ->assertSee('2 pengumuman')
            ->assertDontSee('Pengumuman Draf Uji')
            ->assertDontSee('Pengumuman Terjadwal Uji')
            ->assertDontSee('Pengumuman Arsip Uji');
    }

    public function test_dashboard_calendar_can_navigate_months_and_show_activity_titles(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        Activity::factory()->create([
            'title' => 'Kegiatan Kalender Desember Uji',
            'starts_at' => Carbon::create(2026, 12, 15, 9, 0),
            'status' => 'completed',
        ]);

        Activity::factory()->create([
            'title' => 'Kegiatan Kalender November Uji',
            'starts_at' => Carbon::create(2026, 11, 15, 9, 0),
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Kegiatan Kalender Desember Uji')
            ->assertDontSee('Kegiatan Kalender November Uji')
            ->assertSee(route('dashboard', ['month' => '2026-11']))
            ->assertSee(route('dashboard', ['month' => '2027-01']));

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Kegiatan Kalender November Uji')
            ->assertDontSee('Kegiatan Kalender Desember Uji');
    }

    public function test_dashboard_calendar_falls_back_to_current_month_for_invalid_input(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => 'bukan-bulan-valid']))
            ->assertOk()
            ->assertSee('Desember 2026');
    }

    public function test_dashboard_shows_recent_discussions(): void
    {
        $user = $this->makeUserWithRole('Anggota');
        $author = User::factory()->create(['name' => 'Penulis Diskusi Uji']);

        $discussion = Discussion::factory()->create([
            'user_id' => $author->id,
            'title' => 'Diskusi Terbaru Uji',
            'status' => 'open',
        ]);

        Message::factory()->count(3)->create([
            'discussion_id' => $discussion->id,
            'user_id' => $author->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Diskusi Terbaru Uji')
            ->assertSee('Penulis Diskusi Uji')
            ->assertSee('3 tanggapan')
            ->assertSee('Terbuka');
    }

    public function test_dashboard_shows_unread_notification_count(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        Notification::factory()->count(2)->unread()->create(['user_id' => $user->id]);
        Notification::factory()->read()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 notifikasi belum dibaca');
    }

    public function test_dashboard_navigation_follows_user_permissions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Beranda')
            ->assertDontSee('Forum Diskusi')
            ->assertDontSee('Manajemen Kegiatan')
            ->assertDontSee('Manajemen Dokumentasi')
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');

        $role = $this->createRoleWithPermissions('Pemantau', ['forum.view'], true);
        $permittedUser = User::factory()->forRole($role)->create();

        $this->actingAs($permittedUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Forum Diskusi')
            ->assertDontSee('Manajemen Kegiatan')
            ->assertDontSee('Manajemen Pengguna dan Hak Akses');
    }

    public function test_dashboard_shows_empty_states_when_no_data_is_available(): void
    {
        $user = $this->makeUserWithRole('Anggota', ['name' => 'Anggota Kosong']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada kegiatan mendatang.')
            ->assertSee('Belum ada pengumuman yang diterbitkan.')
            ->assertSee('Belum ada aktivitas diskusi.')
            ->assertSee('Belum ada tugas aktif.');
    }

    public function test_dashboard_hides_activity_data_and_calendar_without_activity_view_permission(): void
    {
        $user = $this->makeUserWithExactPermissions('Tanpa Akses Kegiatan', ['profile.view']);

        Activity::factory()->create([
            'title' => 'Kegiatan Rahasia Uji',
            'starts_at' => now()->addDay(),
            'status' => 'upcoming',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Kegiatan Rahasia Uji')
            ->assertDontSee('Jadwal Kegiatan Mendatang')
            ->assertDontSee('Kalender Kegiatan');
    }

    public function test_dashboard_hides_announcement_data_without_announcement_view_permission(): void
    {
        $user = $this->makeUserWithExactPermissions('Tanpa Akses Pengumuman', ['profile.view']);

        Announcement::factory()->published()->create(['title' => 'Pengumuman Rahasia Uji']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pengumuman Rahasia Uji')
            ->assertDontSee('Pengumuman Terbaru');
    }

    public function test_dashboard_hides_discussion_data_without_forum_view_permission(): void
    {
        $user = $this->makeUserWithExactPermissions('Tanpa Akses Forum', ['profile.view']);

        Discussion::factory()->create(['title' => 'Diskusi Rahasia Uji']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Diskusi Rahasia Uji')
            ->assertDontSee('Aktivitas HIMASI');
    }

    public function test_dashboard_hides_task_data_without_task_view_permission(): void
    {
        $user = $this->makeUserWithExactPermissions(
            'Pengurus',
            ['profile.view', 'voting.vote']
        );

        Task::factory()->create([
            'activity_id' => Activity::factory()->create()->id,
            'user_id' => $user->id,
            'title' => 'Tugas Rahasia Uji',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tugas Rahasia Uji')
            ->assertDontSee('Tugas aktif yang ditugaskan kepada Anda.');
    }

    public function test_dashboard_shows_task_data_with_task_view_permission(): void
    {
        $user = $this->makeUserWithExactPermissions(
            'Pengurus',
            ['profile.view', 'activity.task.view']
        );

        Task::factory()->create([
            'activity_id' => Activity::factory()->create()->id,
            'user_id' => $user->id,
            'title' => 'Tugas Terlihat Uji',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tugas Terlihat Uji');
    }

    public function test_voting_participation_panel_follows_vote_permission(): void
    {
        Voting::factory()->create();

        $role = $this->createRoleWithPermissions('Pengurus', ['profile.view', 'voting.view'], true);
        $withoutVote = User::factory()->forRole($role)->create();

        $this->actingAs($withoutVote)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Partisipasi voting aktif');

        $role = $this->createRoleWithPermissions(
            'Pengurus',
            ['profile.view', 'voting.view', 'voting.vote'],
            true
        );
        $withVote = User::factory()->forRole($role)->create();

        $this->actingAs($withVote)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Partisipasi voting aktif');
    }

    public function test_dashboard_hero_subtitle_matches_the_signed_in_user(): void
    {
        $user = $this->makeUserWithRole('Anggota', ['name' => 'Anggota Subjudul']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang, Anggota Subjudul')
            ->assertDontSee('Selamat datang di halaman Super User');
    }

    public function test_dashboard_calendar_uses_the_active_locale_in_english(): void
    {
        $user = $this->makeUserWithRole('Anggota');

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('December 2026')
            ->assertSee('Mon')
            ->assertDontSee('Desember 2026');
    }

    public function test_activity_panel_stays_directly_below_announcements_for_every_role(): void
    {
        Announcement::factory()->published()->create(['title' => 'Pengumuman Urutan Uji']);
        Discussion::factory()->create(['title' => 'Diskusi Urutan Uji']);

        foreach (['Super User', 'Pembina', 'Pengurus', 'Anggota'] as $roleName) {
            $user = $this->makeUserWithRole($roleName);

            $content = (string) $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->getContent();

            $announcement = strpos($content, 'Pengumuman Urutan Uji');
            $discussion = strpos($content, 'Diskusi Urutan Uji');

            $this->assertNotFalse($announcement, "Pengumuman tidak tampil untuk {$roleName}.");
            $this->assertNotFalse($discussion, "Diskusi tidak tampil untuk {$roleName}.");
            $this->assertLessThan($discussion, $announcement, "Urutan panel salah untuk {$roleName}.");
        }
    }

    public function test_activity_panel_remains_in_order_when_announcements_are_hidden(): void
    {
        $user = $this->makeUserWithExactPermissions('Tanpa Pengumuman', ['activity.view', 'forum.view']);

        Activity::factory()->create([
            'title' => 'Kegiatan Urutan Uji',
            'starts_at' => now()->addDay(),
            'status' => 'upcoming',
        ]);
        Discussion::factory()->create(['title' => 'Diskusi Tetap Urutan']);

        $content = (string) $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pengumuman Terbaru')
            ->assertSee('Diskusi Tetap Urutan')
            ->getContent();

        $activityPanel = strpos($content, 'Aktivitas HIMASI');
        $calendar = strpos($content, 'Kalender Kegiatan');
        $intro = strpos($content, 'himasi-intro-card');

        $this->assertNotFalse($activityPanel);
        $this->assertNotFalse($calendar);
        $this->assertNotFalse($intro);
        $this->assertLessThan($intro, $activityPanel);
        $this->assertLessThan($calendar, $activityPanel);
    }

    public function test_activity_panel_is_hidden_without_forum_permission_without_breaking_other_panels(): void
    {
        $user = $this->makeUserWithExactPermissions('Tanpa Forum', ['activity.view', 'announcement.view']);

        Announcement::factory()->published()->create(['title' => 'Pengumuman Tanpa Forum Uji']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengumuman Tanpa Forum Uji')
            ->assertDontSee('Aktivitas HIMASI')
            ->assertSee('Kalender Kegiatan');
    }

    /**
     * Create a user assigned to a role with exactly the given permissions.
     *
     * @param  array<int, string>  $permissionNames
     * @param  array<string, mixed>  $attributes
     */
    private function makeUserWithExactPermissions(
        string $roleName,
        array $permissionNames,
        array $attributes = []
    ): User {
        $role = $this->createRoleWithPermissions($roleName, $permissionNames, true);

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Create a user assigned to a role with the base view permissions.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, string>  $additionalPermissions
     */
    private function makeUserWithRole(
        string $roleName,
        array $attributes = [],
        array $additionalPermissions = []
    ): User {
        $role = $this->createRoleWithPermissions(
            $roleName,
            array_merge(self::VIEW_PERMISSIONS, $additionalPermissions),
            true
        );

        return User::factory()->forRole($role)->create($attributes);
    }
}
