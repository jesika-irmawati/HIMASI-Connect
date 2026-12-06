<?php

namespace Tests\Feature\Services;

use App\Models\Activity;
use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NotificationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(NotificationService::class);
    }

    public function test_paginate_only_returns_the_users_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Notification::factory()->count(11)->create(['user_id' => $user->id]);
        Notification::factory()->count(3)->create(['user_id' => $other->id]);

        $notifications = $this->service->paginateFor($user);

        $this->assertSame(10, $notifications->count());
        $this->assertSame(11, $notifications->total());
        $this->assertTrue($notifications->hasMorePages());
        $this->assertTrue(
            $notifications->getCollection()->every(
                fn (Notification $notification): bool => $notification->user_id === $user->id
            )
        );
    }

    public function test_paginate_applies_status_type_and_search_filters(): void
    {
        $user = User::factory()->create();

        $announcement = Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'announcement',
            'title' => 'Pengumuman Rapat Anggota',
            'content' => 'Rapat koordinasi akan dilaksanakan besok.',
        ]);

        $activity = Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'activity',
            'title' => 'Tugas Baru',
            'content' => 'Anda mendapat tugas kegiatan.',
            'read_at' => now()->subHour(),
        ]);

        $voting = Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'voting',
            'title' => 'Voting Anggota',
            'content' => 'Voting pemilihan ketua telah dibuka.',
        ]);

        $this->assertSame(
            2,
            $this->service->paginateFor($user, 'unread')->total()
        );

        $read = $this->service->paginateFor($user, 'read');

        $this->assertSame(1, $read->total());
        $this->assertTrue($read->first()->is($activity));

        $byType = $this->service->paginateFor($user, 'all', 'announcement');

        $this->assertSame(1, $byType->total());
        $this->assertTrue($byType->first()->is($announcement));

        $bySearch = $this->service->paginateFor($user, 'all', null, 'rapat');

        $this->assertSame(1, $bySearch->total());
        $this->assertTrue($bySearch->first()->is($announcement));

        $byVotingSearch = $this->service->paginateFor($user, 'all', null, 'Voting');

        $this->assertSame(1, $byVotingSearch->total());
        $this->assertTrue($byVotingSearch->first()->is($voting));
    }

    public function test_summary_counts_only_the_users_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'announcement',
        ]);
        Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'activity',
            'read_at' => now()->subHour(),
        ]);
        Notification::factory()->create([
            'user_id' => $user->id,
            'type' => 'voting',
        ]);
        Notification::factory()->create(['user_id' => $other->id]);

        $summary = $this->service->summaryFor($user);

        $this->assertSame(3, $summary['total']);
        $this->assertSame(2, $summary['unread']);
        $this->assertSame(1, $summary['read']);
        $this->assertSame(1, $summary['type_counts']->get('announcement'));
        $this->assertSame(1, $summary['type_counts']->get('activity'));
        $this->assertSame(1, $summary['type_counts']->get('voting'));
    }

    public function test_mark_as_read_updates_an_owned_notification_idempotently(): void
    {
        $user = User::factory()->create();
        $notification = Notification::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($this->service->markAsRead($user, $notification));

        $notification->refresh();
        $this->assertNotNull($notification->read_at);
        $readAt = $notification->read_at->toDateTimeString();

        $this->assertFalse($this->service->markAsRead($user, $notification));
        $this->assertSame($readAt, $notification->fresh()->read_at->toDateTimeString());
    }

    public function test_mark_as_read_rejects_another_users_notification(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $notification = Notification::factory()->create(['user_id' => $other->id]);

        $this->expectException(ModelNotFoundException::class);

        try {
            $this->service->markAsRead($user, $notification);
        } finally {
            $this->assertNull($notification->fresh()->read_at);
        }
    }

    public function test_mark_all_as_read_updates_only_the_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $first = Notification::factory()->create(['user_id' => $user->id]);
        $second = Notification::factory()->create(['user_id' => $user->id]);
        $alreadyRead = Notification::factory()->read()->create(['user_id' => $user->id]);
        $otherNotification = Notification::factory()->create(['user_id' => $other->id]);

        $this->assertSame(2, $this->service->markAllAsRead($user));

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNotNull($alreadyRead->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
        $this->assertSame(0, $this->service->markAllAsRead($user));
    }

    public function test_unread_count_only_counts_the_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Notification::factory()->count(2)->create(['user_id' => $user->id]);
        Notification::factory()->read()->create(['user_id' => $user->id]);
        Notification::factory()->create(['user_id' => $other->id]);

        $this->assertSame(2, $this->service->unreadCount($user));
    }

    public function test_notify_task_assigned_creates_an_activity_notification(): void
    {
        $activity = Activity::factory()->create(['title' => 'Bakti Sosial']);
        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'activity_id' => $activity->id,
            'user_id' => $assignee->id,
            'title' => 'Membuat spanduk',
        ]);

        $notification = $this->service->notifyTaskAssigned($task);

        $this->assertSame($assignee->id, $notification->user_id);
        $this->assertNull($notification->announcement_id);
        $this->assertSame('activity', $notification->type);
        $this->assertSame('Tugas baru: Membuat spanduk', $notification->title);
        $this->assertStringContainsString('Bakti Sosial', $notification->content);
        $this->assertStringContainsString('Membuat spanduk', $notification->content);
        $this->assertNull($notification->read_at);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $assignee->id,
            'type' => 'activity',
        ]);
    }
}
