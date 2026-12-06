<?php

namespace Tests\Feature\Services;

use App\Models\Activity;
use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use App\Models\Voting;
use App\Services\ActivityService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ActivityServiceTest extends TestCase
{
    use RefreshDatabase;

    private ActivityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 10:00:00');
        Storage::fake('public');

        $this->service = $this->app->make(ActivityService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_paginate_filters_and_orders_activities(): void
    {
        Activity::factory()->create([
            'title' => 'Kegiatan Berlangsung',
            'status' => 'ongoing',
            'starts_at' => now()->subHour(),
        ]);
        Activity::factory()->create([
            'title' => 'Kegiatan Akan Datang',
            'status' => 'upcoming',
            'starts_at' => now()->addDay(),
        ]);
        Activity::factory()->create([
            'title' => 'Rapat Evaluasi Program',
            'status' => 'completed',
            'starts_at' => now()->subWeek(),
        ]);

        $activities = $this->service->paginate();

        $this->assertSame(3, $activities->total());
        $this->assertSame(
            ['ongoing', 'upcoming', 'completed'],
            $activities->getCollection()->pluck('status')->all()
        );

        $upcoming = $this->service->paginate('upcoming');

        $this->assertSame(1, $upcoming->total());
        $this->assertSame('Kegiatan Akan Datang', $upcoming->first()->title);

        $search = $this->service->paginate(null, 'Evaluasi');

        $this->assertSame(1, $search->total());
        $this->assertSame('Rapat Evaluasi Program', $search->first()->title);

        $paginated = $this->service->paginate(null, '', 2);

        $this->assertSame(2, $paginated->count());
        $this->assertSame(3, $paginated->total());
    }

    public function test_upcoming_returns_only_future_upcoming_activities_limited(): void
    {
        foreach (range(1, 6) as $number) {
            Activity::factory()->create([
                'title' => 'Kegiatan Mendatang '.$number,
                'status' => 'upcoming',
                'starts_at' => now()->addDays($number),
            ]);
        }

        Activity::factory()->create([
            'title' => 'Kegiatan Mendatang Lewat',
            'status' => 'upcoming',
            'starts_at' => now()->subDay(),
        ]);
        Activity::factory()->create([
            'title' => 'Kegiatan Berlangsung',
            'status' => 'ongoing',
            'starts_at' => now()->addDay(),
        ]);

        $upcoming = $this->service->upcoming();

        $this->assertCount(5, $upcoming);
        $this->assertTrue(
            $upcoming->every(
                fn (Activity $activity): bool => $activity->status === 'upcoming'
                    && $activity->starts_at->gte(now())
            )
        );
        $this->assertCount(2, $this->service->upcoming(2));
    }

    public function test_available_votings_excludes_linked_votings_and_keeps_the_current_one(): void
    {
        $available = Voting::factory()->create(['title' => 'Voting A']);
        $linked = Voting::factory()->create(['title' => 'Voting B']);
        $current = Voting::factory()->create(['title' => 'Voting C']);

        Activity::factory()->create(['voting_id' => $linked->id]);
        $activity = Activity::factory()->create(['voting_id' => $current->id]);

        $this->assertSame(
            ['Voting A', 'Voting C'],
            $this->service->availableVotings($activity)->pluck('title')->all()
        );

        $this->assertSame(
            ['Voting A'],
            $this->service->availableVotings()->pluck('title')->all()
        );
    }

    public function test_create_activity_stores_data_and_image(): void
    {
        $image = UploadedFile::fake()->image('kegiatan.jpg', 800, 600);

        $activity = $this->service->createActivity($this->activityData(), $image);

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'title' => 'Seminar Teknologi',
            'status' => 'upcoming',
        ]);
        $this->assertNotNull($activity->image);
        $this->assertStringStartsWith('activities/', $activity->image);
        Storage::disk('public')->assertExists($activity->image);
    }

    public function test_create_activity_deletes_the_image_when_the_insert_fails(): void
    {
        $image = UploadedFile::fake()->image('gagal.jpg');

        try {
            $this->service->createActivity(
                $this->activityData(['voting_id' => 999999]),
                $image
            );

            $this->fail('Penyimpanan kegiatan seharusnya gagal.');
        } catch (QueryException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertDatabaseCount('activities', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('activities'));
    }

    public function test_update_activity_keeps_or_removes_the_existing_image(): void
    {
        $oldPath = 'activities/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $activity = Activity::factory()->create([
            'title' => 'Judul Lama',
            'image' => $oldPath,
        ]);

        $this->service->updateActivity($activity, ['title' => 'Judul Baru']);

        $activity->refresh();
        $this->assertSame('Judul Baru', $activity->title);
        $this->assertSame($oldPath, $activity->image);
        Storage::disk('public')->assertExists($oldPath);

        $this->service->updateActivity(
            $activity,
            ['title' => 'Judul Tanpa Gambar'],
            null,
            true
        );

        $activity->refresh();
        $this->assertSame('Judul Tanpa Gambar', $activity->title);
        $this->assertNull($activity->image);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_update_activity_replaces_and_deletes_the_old_image(): void
    {
        $oldPath = 'activities/gambar-lama.jpg';
        Storage::disk('public')->put($oldPath, 'old-image');

        $activity = Activity::factory()->create(['image' => $oldPath]);
        $newImage = UploadedFile::fake()->image('gambar-baru.png', 640, 480);

        $this->service->updateActivity($activity, ['title' => 'Judul Baru'], $newImage);

        $activity->refresh();

        $this->assertNotSame($oldPath, $activity->image);
        $this->assertNotNull($activity->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($activity->image);
    }

    public function test_delete_activity_removes_the_activity_and_its_image(): void
    {
        $imagePath = 'activities/gambar-hapus.jpg';
        Storage::disk('public')->put($imagePath, 'image-to-delete');

        $activity = Activity::factory()->create(['image' => $imagePath]);

        $this->service->deleteActivity($activity);

        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_create_task_persists_the_task_and_notifies_the_assignee(): void
    {
        $activity = Activity::factory()->create(['title' => 'Bakti Sosial']);
        $assignee = User::factory()->create();

        $task = $this->service->createTask($activity, $this->taskData($assignee));

        $this->assertSame($activity->id, $task->activity_id);
        $this->assertSame($assignee->id, $task->user_id);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'activity_id' => $activity->id,
            'user_id' => $assignee->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $assignee->id,
            'type' => 'activity',
        ]);
    }

    public function test_update_task_notifies_only_when_the_assignee_changes(): void
    {
        $activity = Activity::factory()->create();
        $firstAssignee = User::factory()->create();
        $newAssignee = User::factory()->create();

        $task = $this->service->createTask($activity, $this->taskData($firstAssignee));

        $this->assertSame(1, Notification::query()->count());

        $this->service->updateTask($task, $this->taskData($firstAssignee, [
            'title' => 'Judul Diperbarui',
        ]));

        $this->assertSame(1, Notification::query()->count());

        $this->service->updateTask($task, $this->taskData($newAssignee));

        $task->refresh();

        $this->assertSame($newAssignee->id, $task->user_id);
        $this->assertSame(2, Notification::query()->count());
        $this->assertSame(
            $newAssignee->id,
            Notification::query()->orderByDesc('id')->value('user_id')
        );
    }

    public function test_delete_task_removes_the_task(): void
    {
        $task = Task::factory()->create();

        $this->service->deleteTask($task);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_notification_failure_does_not_cancel_task_creation(): void
    {
        Log::spy();

        $this->mock(NotificationService::class, function ($mock): void {
            $mock->shouldReceive('notifyTaskAssigned')
                ->once()
                ->andThrow(new RuntimeException('Notifikasi gagal dikirim.'));
        });

        $service = $this->app->make(ActivityService::class);
        $activity = Activity::factory()->create();
        $assignee = User::factory()->create();

        $task = $service->createTask($activity, $this->taskData($assignee));

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        $this->assertDatabaseCount('notifications', 0);
        Log::shouldHaveReceived('error')->once();
    }

    /**
     * Build valid activity data.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function activityData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Seminar Teknologi',
            'type' => 'Seminar',
            'description' => 'Seminar teknologi untuk seluruh anggota.',
            'starts_at' => '2026-12-12 09:00:00',
            'location' => 'Ruang Seminar',
            'status' => 'upcoming',
            'voting_id' => null,
        ], $overrides);
    }

    /**
     * Build valid task data.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function taskData(User $assignee, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $assignee->id,
            'title' => 'Membuat spanduk',
            'description' => 'Menyiapkan spanduk kegiatan.',
            'start_date' => '2026-12-06',
            'due_date' => '2026-12-08',
            'status' => 'todo',
        ], $overrides);
    }
}
