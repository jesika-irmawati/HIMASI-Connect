<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Document;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class LocalizationRoleTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    private function englishDashboardFor(string $roleName, array $attributes = [])
    {
        $user = $this->createUserWithRole($roleName, $attributes);

        return $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('dashboard'));
    }

    public function test_super_user_dashboard_labels_are_english(): void
    {
        $this->englishDashboardFor('Super User')
            ->assertOk()
            ->assertSee('Total Users')
            ->assertSee('Registered Accounts')
            ->assertSee('Total Roles')
            ->assertSee('Access Permissions')
            ->assertSee('Registered Permissions')
            ->assertDontSee('Total Pengguna')
            ->assertDontSee('Akun terdaftar')
            ->assertDontSee('Total Peran')
            ->assertDontSee('Izin Akses')
            ->assertDontSee('Permission terdaftar');
    }

    public function test_pembina_dashboard_labels_are_english(): void
    {
        $this->englishDashboardFor('Pembina')
            ->assertOk()
            ->assertSee('Upcoming Activities')
            ->assertSee('Published Announcements')
            ->assertSee('Latest information')
            ->assertSee('Open Discussions')
            ->assertSee('Completed Voting')
            ->assertSee('Results can be monitored')
            ->assertDontSee('Pengumuman Terbit')
            ->assertDontSee('Informasi terbaru')
            ->assertDontSee('Hasil dapat dipantau');
    }

    public function test_ketua_dashboard_labels_are_english(): void
    {
        $this->englishDashboardFor('Pengurus', ['position' => 'Ketua'])
            ->assertOk()
            ->assertSee('My Tasks')
            ->assertSee('Overdue Tasks')
            ->assertSee('Active Voting')
            ->assertSee('Ongoing')
            ->assertSee('Needs attention')
            ->assertDontSee('Tugas Saya')
            ->assertDontSee('Voting Aktif')
            ->assertDontSee('Sedang berlangsung');
    }

    public function test_pengurus_dashboard_labels_are_english(): void
    {
        $this->englishDashboardFor('Pengurus', ['position' => 'Sekretaris'])
            ->assertOk()
            ->assertSee('My Tasks')
            ->assertSee('Active Voting')
            ->assertSee('Ongoing');
    }

    public function test_anggota_dashboard_labels_are_english(): void
    {
        $this->englishDashboardFor('Anggota')
            ->assertOk()
            ->assertSee('My Tasks')
            ->assertSee('Overdue Tasks')
            ->assertSee('Active Voting')
            ->assertSee('Ongoing');
    }

    public function test_dashboard_labels_return_to_indonesian_when_locale_is_switched_back(): void
    {
        $user = $this->createUserWithRole('Anggota');

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Tasks');

        $this->withSession(['locale' => 'id'])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tugas Saya')
            ->assertDontSee('My Tasks');
    }

    public function test_user_generated_content_is_not_translated(): void
    {
        $user = $this->createUserWithPermissions(['activity.view'], [], 'Anggota');

        Activity::factory()->create([
            'title' => 'Kegiatan Asli Pengguna',
            'starts_at' => now()->addDay(),
        ]);

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kegiatan Asli Pengguna');
    }

    public function test_permission_group_labels_follow_locale_without_changing_stored_values(): void
    {
        app()->setLocale('en');

        $this->assertSame('Documentation', Permission::groupLabel('Dokumentasi'));
        $this->assertSame('Forum', Permission::groupLabel('Forum'));
        $this->assertSame('Activities', Permission::groupLabel('Kegiatan'));
        $this->assertSame('Notifications', Permission::groupLabel('Notifikasi'));
        $this->assertSame('Users', Permission::groupLabel('Pengguna'));
        $this->assertSame('Reports', Permission::groupLabel('Laporan'));
        $this->assertSame('Access Permissions', Permission::groupLabel('Hak Akses'));
        $this->assertSame('Profile', Permission::groupLabel('Profil'));
        $this->assertSame('Voting', Permission::groupLabel('Voting'));
        $this->assertSame('Grup Khusus', Permission::groupLabel('Grup Khusus'));

        $permission = $this->createPermission('forum.view', 'Forum');
        $permission->update(['description' => 'Melihat daftar dan detail diskusi.']);
        $this->assertSame('View discussion forum', $permission->displayLabel());
        $this->assertSame('View the discussion list and details.', $permission->displayDescription());

        app()->setLocale('id');

        $this->assertSame('Dokumentasi', Permission::groupLabel('Dokumentasi'));
        $this->assertSame('Kegiatan', Permission::groupLabel('Kegiatan'));
        $this->assertSame('forum.view', $permission->displayLabel());
        $this->assertSame('Melihat daftar dan detail diskusi.', $permission->displayDescription());
    }

    public function test_document_type_labels_follow_locale_without_changing_stored_values(): void
    {
        app()->setLocale('en');

        $this->assertSame('Decision', Document::typeLabel('Keputusan'));
        $this->assertSame('Report', Document::typeLabel('Laporan'));
        $this->assertSame('Accountability Report', Document::typeLabel('LPJ'));
        $this->assertSame('Jenis Khusus', Document::typeLabel('Jenis Khusus'));

        $document = Document::factory()->create(['type' => 'Keputusan']);
        $this->assertSame('Keputusan', $document->fresh()->type);

        app()->setLocale('id');

        $this->assertSame('Keputusan', Document::typeLabel('Keputusan'));
        $this->assertSame('LPJ', Document::typeLabel('LPJ'));
    }

    public function test_role_permission_summary_groups_are_english(): void
    {
        foreach ([
            'forum.view' => 'Forum',
            'document.view' => 'Dokumentasi',
            'activity.view' => 'Kegiatan',
            'notification.view' => 'Notifikasi',
            'user.view' => 'Pengguna',
            'role.view' => 'Peran & Hak Akses',
            'profile.view' => 'Profil',
            'voting.view' => 'Voting',
            'report.view' => 'Laporan',
        ] as $permission => $group) {
            $this->createPermission($permission, $group);
        }

        $role = $this->createRoleWithPermissions('Super User', ['role.view', 'role.create'], true);
        $user = User::factory()->forRole($role)->create();

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('admin.roles.create'))
            ->assertOk()
            ->assertSee('Documentation')
            ->assertSee('Activities')
            ->assertSee('Notifications')
            ->assertSee('Users')
            ->assertSee('Roles &amp; Access Permissions', false)
            ->assertSee('Profile')
            ->assertSee('Reports');
    }

    public function test_document_type_labels_are_english_in_the_index(): void
    {
        $user = $this->createUserWithPermissions(['document.view']);
        Document::factory()->create(['type' => 'Keputusan', 'title' => 'Dokumen Uji']);

        $this->withSession(['locale' => 'en'])
            ->actingAs($user)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Decision')
            ->assertSee('value="Keputusan"', false);
    }
}
