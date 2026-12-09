<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    /**
     * All permissions used by the notification module.
     *
     * @return array<int, string>
     */
    private function allNotificationPermissions(): array
    {
        return [
            'notification.view',
            'notification.mark-read',
            'notification.mark-all-read',
        ];
    }

    /**
     * Create a user with the given notification permissions.
     *
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function userWithPermissions(
        array $permissions,
        string $roleName = 'Anggota Notifikasi',
        array $attributes = []
    ): User {
        return $this->createUserWithPermissions($permissions, $attributes, $roleName);
    }

    /**
     * Create a notification belonging to the given user.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function notificationFor(User $user, array $attributes = []): Notification
    {
        return Notification::factory()->create(array_merge([
            'user_id' => $user->id,
        ], $attributes));
    }

    public function test_notification_routes_are_registered(): void
    {
        $notification = Notification::factory()->create();

        foreach ([
            'notifications.index',
            'notifications.mark-read',
            'notifications.mark-all-read',
            'notifications.unread-count',
        ] as $routeName) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} tidak terdaftar.");
        }

        $this->assertSame(url('/notifications'), route('notifications.index'));
        $this->assertSame(
            url('/notifications/'.$notification->id.'/read'),
            route('notifications.mark-read', $notification)
        );
        $this->assertSame(url('/notifications/read-all'), route('notifications.mark-all-read'));
        $this->assertSame(url('/notifications/unread-count'), route('notifications.unread-count'));
    }

    public function test_guest_is_redirected_from_every_notification_route(): void
    {
        $notification = Notification::factory()->create();

        $this->get(route('notifications.index'))->assertRedirect(route('auth.login'));
        $this->get(route('notifications.unread-count'))->assertRedirect(route('auth.login'));
        $this->patch(route('notifications.mark-read', $notification))->assertRedirect(route('auth.login'));
        $this->patch(route('notifications.mark-all-read'))->assertRedirect(route('auth.login'));

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_inactive_user_is_logged_out_from_notification_pages(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_notification_view_permission_is_forbidden(): void
    {
        $user = $this->userWithPermissions([], 'Tanpa Izin Notifikasi');
        $notification = $this->notificationFor($user);

        $this->actingAs($user)->get(route('notifications.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('notifications.unread-count'))->assertForbidden();

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', $notification))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('notifications.mark-all-read'))
            ->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_permissions_are_enforced_independently(): void
    {
        $viewer = $this->userWithPermissions(['notification.view'], 'Pemantau Notifikasi');
        $notification = $this->notificationFor($viewer);

        $this->actingAs($viewer)->get(route('notifications.index'))->assertOk();
        $this->actingAs($viewer)->getJson(route('notifications.unread-count'))->assertOk();

        $this->actingAs($viewer)
            ->patch(route('notifications.mark-read', $notification))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('notifications.mark-all-read'))
            ->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);

        $reader = $this->userWithPermissions(
            ['notification.view', 'notification.mark-read'],
            'Pembaca Notifikasi'
        );
        $readerNotification = $this->notificationFor($reader);

        $this->actingAs($reader)
            ->patch(route('notifications.mark-read', $readerNotification))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($readerNotification->fresh()->read_at);

        $this->actingAs($reader)
            ->patch(route('notifications.mark-all-read'))
            ->assertForbidden();
    }

    public function test_index_only_displays_own_notifications_with_summary(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());
        $other = User::factory()->create();

        $this->notificationFor($user, [
            'type' => 'announcement',
            'title' => 'Pengumuman Rapat Anggota',
            'content' => 'Rapat anggota akan dilaksanakan pekan depan.',
        ]);
        $this->notificationFor($user, [
            'type' => 'activity',
            'title' => 'Tugas Kegiatan Bakti',
            'content' => 'Anda mendapat tugas pada kegiatan bakti.',
            'read_at' => now()->subHour(),
        ]);
        $this->notificationFor($user, [
            'type' => 'voting',
            'title' => 'Voting Pemilihan Ketua',
            'content' => 'Voting pemilihan ketua telah dibuka.',
        ]);
        $this->notificationFor($other, [
            'type' => 'system',
            'title' => 'Notifikasi Pengguna Lain',
            'content' => 'Tidak boleh terlihat.',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pengumuman Rapat Anggota')
            ->assertSee('Tugas Kegiatan Bakti')
            ->assertSee('Voting Pemilihan Ketua')
            ->assertDontSee('Notifikasi Pengguna Lain')
            ->assertSee('Total Notifikasi')
            ->assertSee('Belum Dibaca')
            ->assertSee('Sudah Dibaca')
            ->assertSee('Ringkasan Jenis')
            ->assertSee('Pengumuman')
            ->assertSee('Kegiatan')
            ->assertSee('Voting')
            ->assertSee('Sistem')
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 3)
            ->assertViewHas('stats', function (array $stats): bool {
                $byLabel = collect($stats)->keyBy('label');

                return $byLabel->get('Total Notifikasi')['value'] === 3
                    && $byLabel->get('Belum Dibaca')['value'] === 2
                    && $byLabel->get('Sudah Dibaca')['value'] === 1
                    && $byLabel->get('Jenis Notifikasi')['value'] === 3;
            })
            ->assertViewHas('unreadNotifications', 2);
    }

    public function test_index_supports_status_type_and_search_filters(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());

        $announcement = $this->notificationFor($user, [
            'type' => 'announcement',
            'title' => 'Pengumuman Penting',
            'content' => 'Informasi rapat koordinasi.',
        ]);
        $activity = $this->notificationFor($user, [
            'type' => 'activity',
            'title' => 'Tugas Baru',
            'content' => 'Kegiatan bakti sosial.',
            'read_at' => now()->subHour(),
        ]);
        $voting = $this->notificationFor($user, [
            'type' => 'voting',
            'title' => 'Voting Anggota',
            'content' => 'Pemilihan ketua umum.',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index', ['status' => 'unread']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 2
                && $notifications->getCollection()->contains(fn (Notification $item): bool => $item->is($announcement))
                && $notifications->getCollection()->contains(fn (Notification $item): bool => $item->is($voting)));

        $this->actingAs($user)
            ->get(route('notifications.index', ['status' => 'read']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 1
                && $notifications->first()->is($activity));

        $this->actingAs($user)
            ->get(route('notifications.index', ['status' => 'tidak-valid']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 3);

        $this->actingAs($user)
            ->get(route('notifications.index', ['type' => 'announcement']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 1
                && $notifications->first()->is($announcement));

        $this->actingAs($user)
            ->get(route('notifications.index', ['type' => 'tidak-valid']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 3);

        $this->actingAs($user)
            ->get(route('notifications.index', ['search' => '  rapat  ']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 1
                && $notifications->first()->is($announcement));

        $this->actingAs($user)
            ->get(route('notifications.index', ['search' => 'Voting']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->total() === 1
                && $notifications->first()->is($voting));
    }

    public function test_index_paginates_only_the_current_users_notifications(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());

        Notification::factory()->count(11)->create(['user_id' => $user->id]);
        Notification::factory()->count(3)->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->count() === 10
                && $notifications->total() === 11
                && $notifications->hasMorePages());

        $this->actingAs($user)
            ->get(route('notifications.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications): bool => $notifications->count() === 1
                && $notifications->total() === 11
                && $notifications->currentPage() === 2);
    }

    public function test_index_displays_notification_actions_and_announcement_link(): void
    {
        $user = $this->userWithPermissions(
            array_merge($this->allNotificationPermissions(), ['announcement.view']),
            'Anggota Dengan Pengumuman'
        );

        $announcement = Announcement::factory()->create([
            'title' => 'Pengumuman Terkait Notifikasi',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $notification = $this->notificationFor($user, [
            'announcement_id' => $announcement->id,
            'type' => 'announcement',
            'title' => 'Notifikasi Pengumuman Terkait',
            'content' => 'Buka pengumuman untuk informasi lengkap.',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifikasi Pengumuman Terkait')
            ->assertSee('Buka pengumuman untuk informasi lengkap.')
            ->assertSee('Belum dibaca')
            ->assertSee('Tandai Dibaca')
            ->assertSee('Tandai Semua Dibaca')
            ->assertSee('Buka Pengumuman')
            ->assertSee(route('announcements.show', $announcement), false)
            ->assertSee(route('notifications.mark-read', $notification), false);
    }

    public function test_user_can_mark_own_notification_as_read_idempotently(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());
        $notification = $this->notificationFor($user, [
            'title' => 'Notifikasi Belum Dibaca',
        ]);

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', $notification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notifikasi berhasil ditandai sebagai sudah dibaca.');

        $notification->refresh();

        $this->assertNotNull($notification->read_at);
        $firstReadAt = $notification->read_at->toDateTimeString();

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', $notification))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Notifikasi sudah ditandai sebagai sudah dibaca.');

        $this->assertSame($firstReadAt, $notification->fresh()->read_at->toDateTimeString());
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());
        $other = User::factory()->create();
        $notification = $this->notificationFor($other);

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($user)
            ->patch(route('notifications.mark-read', 999999))
            ->assertNotFound();
    }

    public function test_user_can_mark_all_own_notifications_as_read(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());
        $other = User::factory()->create();

        $first = $this->notificationFor($user);
        $second = $this->notificationFor($user);
        $alreadyRead = $this->notificationFor($user, [
            'read_at' => now()->subDay(),
        ]);
        $otherNotification = $this->notificationFor($other);

        $this->actingAs($user)
            ->patch(route('notifications.mark-all-read'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', '2 notifikasi berhasil ditandai sebagai sudah dibaca.');

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNotNull($alreadyRead->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $this->actingAs($user)
            ->patch(route('notifications.mark-all-read'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Tidak ada notifikasi yang belum dibaca.');
    }

    public function test_unread_count_endpoint_returns_only_current_users_count(): void
    {
        $user = $this->userWithPermissions($this->allNotificationPermissions());
        $other = User::factory()->create();

        $this->notificationFor($user);
        $this->notificationFor($user);
        $this->notificationFor($user, ['read_at' => now()->subHour()]);
        $this->notificationFor($other);

        $this->actingAs($user)
            ->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertExactJson(['count' => 2]);

        $this->actingAs($user)
            ->patch(route('notifications.mark-all-read'))
            ->assertRedirect(route('notifications.index'));

        $this->actingAs($user)
            ->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertExactJson(['count' => 0]);
    }

    public function test_unread_count_endpoint_requires_authentication(): void
    {
        $this->getJson(route('notifications.unread-count'))->assertUnauthorized();
    }

    public function test_header_is_the_only_notification_entry_and_requires_permission(): void
    {
        $user = $this->userWithPermissions(['notification.view'], 'Pemantau Navigasi Notifikasi');

        $this->notificationFor($user);

        $response = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="notificationIndicator"', false)
            ->assertSee(route('notifications.index'), false)
            ->assertSee(route('notifications.unread-count'), false)
            ->assertSee('1 notifikasi belum dibaca');

        $this->assertSame(1, substr_count($response->getContent(), 'href="'.route('notifications.index').'"'));

        $userWithoutPermission = User::factory()->create();

        $this->actingAs($userWithoutPermission)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Notifikasi')
            ->assertDontSee('id="notificationIndicator"', false);
    }
}
