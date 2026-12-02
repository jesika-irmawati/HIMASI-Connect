<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class NotificationModelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_notification_uses_expected_table_fillable_and_casts(): void
    {
        $user = $this->createUser();
        $announcement = $this->createAnnouncement($user);

        $notification = Notification::create([
            'user_id' => $user->id,
            'announcement_id' => $announcement->id,
            'type' => 'announcement',
            'title' => 'Pengumuman Baru',
            'content' => 'Ada pengumuman baru untuk anggota.',
            'read_at' => '2026-12-01 08:00:00',
        ]);

        $this->assertSame('notifications', $notification->getTable());
        $this->assertInstanceOf(Carbon::class, $notification->read_at);
        $this->assertSame('2026-12-01 08:00:00', $notification->read_at->format('Y-m-d H:i:s'));
        $this->assertTrue($notification->user->is($user));
        $this->assertTrue($notification->announcement->is($announcement));
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
            'announcement_id' => $announcement->id,
            'type' => 'announcement',
            'title' => 'Pengumuman Baru',
            'content' => 'Ada pengumuman baru untuk anggota.',
        ]);
    }

    public function test_notification_defaults_to_system_type_and_unread(): void
    {
        $notification = $this->createNotification();

        $this->assertSame('system', $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertFalse($notification->isRead());
        $this->assertNull($notification->announcement_id);
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'type' => 'system',
            'read_at' => null,
            'announcement_id' => null,
        ]);
    }

    public function test_user_notifications_use_custom_has_many_relation(): void
    {
        $user = $this->createUser();
        $first = $this->createNotification($user);
        $second = $this->createNotification($user);

        $this->assertSame(2, $user->notifications()->count());
        $this->assertInstanceOf(Notification::class, $user->notifications->first());
        $this->assertTrue($user->notifications->contains($first));
        $this->assertTrue($user->notifications->contains($second));
    }

    public function test_announcement_has_many_notifications(): void
    {
        $user = $this->createUser();
        $announcement = $this->createAnnouncement($user);
        $first = $this->createNotification($user, $announcement);
        $second = $this->createNotification($user, $announcement);

        $this->assertSame(2, $announcement->notifications()->count());
        $this->assertTrue($announcement->notifications->contains($first));
        $this->assertTrue($announcement->notifications->contains($second));
    }

    public function test_notification_scopes_filter_by_read_status_type_and_user(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser();

        $unreadAnnouncement = $this->createNotification($user, attributes: ['type' => 'announcement']);
        $unreadVoting = $this->createNotification($user, attributes: ['type' => 'voting']);
        $readSystem = $this->createNotification($user, attributes: [
            'type' => 'system',
            'read_at' => now()->subHour(),
        ]);
        $otherNotification = $this->createNotification($otherUser);

        $this->assertSame(
            [$unreadAnnouncement->id, $unreadVoting->id],
            Notification::unread()->forUser($user)->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [$readSystem->id],
            Notification::read()->forUser($user)->pluck('id')->all()
        );
        $this->assertSame(
            [$unreadVoting->id],
            Notification::type('voting')->pluck('id')->all()
        );
        $this->assertSame(3, Notification::forUser($user)->count());
        $this->assertSame(1, Notification::forUser($otherUser)->count());
        $this->assertSame([$otherNotification->id], Notification::forUser($otherUser)->pluck('id')->all());
    }

    public function test_mark_as_read_updates_read_at_and_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $notification = $this->createNotification();

        $this->assertTrue($notification->markAsRead());
        $this->assertTrue($notification->isRead());
        $this->assertNotNull($notification->read_at);
        $this->assertSame('2026-12-02 10:00:00', $notification->read_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'read_at' => '2026-12-02 10:00:00',
        ]);

        $firstReadAt = $notification->read_at->toDateTimeString();

        $this->assertFalse($notification->markAsRead());
        $this->assertSame($firstReadAt, $notification->fresh()->read_at->toDateTimeString());
    }

    public function test_mark_as_read_returns_false_for_already_read_notification(): void
    {
        $notification = $this->createNotification(attributes: [
            'read_at' => now()->subDay(),
        ]);

        $this->assertTrue($notification->isRead());
        $this->assertFalse($notification->markAsRead());
    }

    public function test_notification_declares_relations(): void
    {
        $relations = [
            'user' => BelongsTo::class,
            'announcement' => BelongsTo::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Notification::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_deleting_announcement_keeps_notification_and_clears_reference(): void
    {
        $user = $this->createUser();
        $announcement = $this->createAnnouncement($user);
        $notification = $this->createNotification($user, $announcement);

        $announcement->delete();

        $notification->refresh();

        $this->assertNull($notification->announcement_id);
        $this->assertNull($notification->announcement);
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Penerima Notifikasi',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ]);
    }

    private function createAnnouncement(User $user): Announcement
    {
        return Announcement::create([
            'user_id' => $user->id,
            'activity_id' => null,
            'title' => 'Pengumuman Uji',
            'content' => 'Isi pengumuman uji.',
        ]);
    }

    private function createNotification(
        ?User $user = null,
        ?Announcement $announcement = null,
        array $attributes = []
    ): Notification {
        $user ??= $this->createUser();

        return Notification::create(array_merge([
            'user_id' => $user->id,
            'announcement_id' => $announcement?->id,
            'type' => 'system',
            'title' => 'Notifikasi Uji',
            'content' => 'Isi notifikasi uji.',
            'read_at' => null,
        ], $attributes));
    }
}
