<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class ActivityTaskTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_task_routes_are_registered_at_expected_nested_paths(): void
    {
        $activity = $this->createActivity();
        $task = $this->createTask($activity);

        $this->assertTrue(Route::has('activities.tasks.store'));
        $this->assertTrue(Route::has('activities.tasks.update'));
        $this->assertTrue(Route::has('activities.tasks.destroy'));

        $this->assertSame(
            url('/activities/'.$activity->id.'/tasks'),
            route('activities.tasks.store', $activity)
        );
        $this->assertSame(
            url('/activities/'.$activity->id.'/tasks/'.$task->id),
            route('activities.tasks.update', [$activity, $task])
        );
        $this->assertSame(
            url('/activities/'.$activity->id.'/tasks/'.$task->id),
            route('activities.tasks.destroy', [$activity, $task])
        );
    }

    public function test_guest_cannot_access_task_management_routes(): void
    {
        $activity = $this->createActivity();
        $task = $this->createTask($activity);
        $assignee = User::factory()->create();

        $this->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id))
            ->assertRedirect(route('auth.login'));

        $this->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($assignee->id))
            ->assertRedirect(route('auth.login'));

        $this->delete(route('activities.tasks.destroy', [$activity, $task]))
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => $task->title,
        ]);
    }

    public function test_user_without_manage_permission_cannot_create_update_or_delete_tasks(): void
    {
        $viewer = $this->createViewer();
        $activity = $this->createActivity();
        $task = $this->createTask($activity, ['user_id' => $viewer->id]);

        $this->actingAs($viewer)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($viewer->id))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($viewer->id, [
                'title' => 'Judul Tidak Sah',
                'status' => 'done',
            ]))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->delete(route('activities.tasks.destroy', [$activity, $task]))
            ->assertForbidden();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => $task->title,
            'status' => 'todo',
        ]);
    }

    public function test_assignee_cannot_change_their_own_task_status(): void
    {
        $assignee = $this->createViewer();
        $activity = $this->createActivity();
        $task = $this->createTask($activity, ['user_id' => $assignee->id]);

        $this->actingAs($assignee)
            ->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($assignee->id, [
                'status' => 'done',
            ]))
            ->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_viewer_with_task_view_permission_can_see_the_task_list(): void
    {
        $viewer = $this->createViewer();
        $assignee = User::factory()->create(['name' => 'Budi Santoso']);
        $activity = $this->createActivity();
        $task = $this->createTask($activity, [
            'user_id' => $assignee->id,
            'title' => 'Menyiapkan materi workshop',
            'description' => 'Menyiapkan slide dan modul praktik.',
            'start_date' => '2026-12-10',
            'due_date' => '2026-12-12',
            'status' => 'in_progress',
        ]);

        $this->actingAs($viewer)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Pembagian Tugas')
            ->assertSee($task->title)
            ->assertSee($assignee->name)
            ->assertSee('Sedang dikerjakan')
            ->assertDontSee('Tambah Tugas')
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->count() === 1);
    }

    public function test_activity_detail_hides_tasks_without_task_view_permission(): void
    {
        $user = $this->createUserWithPermissions(['activity.view'], [], 'Anggota');
        $activity = $this->createActivity();
        $task = $this->createTask($activity, ['title' => 'Tugas Rahasia Uji']);

        $this->actingAs($user)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee($activity->title)
            ->assertDontSee('Pembagian Tugas')
            ->assertDontSee($task->title)
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->isEmpty());
    }

    public function test_manager_sees_task_management_controls_on_activity_detail(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $task = $this->createTask($activity, ['title' => 'Tugas yang Dapat Dikelola']);

        $this->actingAs($manager)
            ->get(route('activities.show', $activity))
            ->assertOk()
            ->assertSee('Tambah Tugas')
            ->assertSee('Edit Tugas')
            ->assertSee(route('activities.tasks.store', $activity), false)
            ->assertSee(route('activities.tasks.update', [$activity, $task]), false)
            ->assertSee(route('activities.tasks.destroy', [$activity, $task]), false)
            ->assertSee('name="user_id"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="due_date"', false)
            ->assertSee('name="status"', false);
    }

    public function test_manager_can_create_a_task_and_notifies_the_assignee(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $assignee = User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id))
            ->assertRedirect(route('activities.show', $activity))
            ->assertSessionHas('status', 'Tugas berhasil ditambahkan.');

        $task = Task::query()->firstOrFail();

        $this->assertSame($activity->id, $task->activity_id);
        $this->assertSame($assignee->id, $task->user_id);
        $this->assertSame('Menyiapkan materi kegiatan', $task->title);
        $this->assertSame('Menyiapkan slide dan modul praktik.', $task->description);
        $this->assertSame('2026-12-10', $task->start_date?->toDateString());
        $this->assertSame('2026-12-12', $task->due_date?->toDateString());
        $this->assertSame('todo', $task->status);

        $notification = Notification::query()->firstOrFail();

        $this->assertSame($assignee->id, $notification->user_id);
        $this->assertNull($notification->announcement_id);
        $this->assertSame('activity', $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertStringContainsString($task->title, $notification->title);
        $this->assertStringContainsString($activity->title, $notification->content);
        $this->assertStringContainsString($task->title, $notification->content);
    }

    public function test_task_validation_rejects_missing_fields_invalid_status_inactive_assignee_and_invalid_dates(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $assignee = User::factory()->create();
        $inactive = User::factory()->inactive()->create();

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), [])
            ->assertSessionHasErrors(['user_id', 'title', 'status']);

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id, [
                'status' => 'pending',
            ]))
            ->assertSessionHasErrors([
                'status' => 'Status tugas tidak valid.',
            ]);

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($inactive->id))
            ->assertSessionHasErrors([
                'user_id' => 'Penanggung jawab tugas harus pengguna aktif.',
            ]);

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id, [
                'start_date' => '2026-12-15',
                'due_date' => '2026-12-14',
            ]))
            ->assertSessionHasErrors([
                'due_date' => 'Tanggal tenggat tidak boleh sebelum tanggal mulai.',
            ]);

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_task_dates_are_optional_and_due_date_may_be_omitted(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $assignee = User::factory()->create();

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id, [
                'start_date' => '2026-12-15',
                'due_date' => '',
            ]))
            ->assertRedirect(route('activities.show', $activity));

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id, [
                'start_date' => '',
                'due_date' => '2026-12-20',
            ]))
            ->assertRedirect(route('activities.show', $activity));

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id, [
                'start_date' => '',
                'due_date' => '',
            ]))
            ->assertRedirect(route('activities.show', $activity));

        $tasks = Task::query()->orderBy('id')->get();

        $this->assertCount(3, $tasks);
        $this->assertSame('2026-12-15', $tasks[0]->start_date?->toDateString());
        $this->assertNull($tasks[0]->due_date);
        $this->assertNull($tasks[1]->start_date);
        $this->assertSame('2026-12-20', $tasks[1]->due_date?->toDateString());
        $this->assertNull($tasks[2]->start_date);
        $this->assertNull($tasks[2]->due_date);
    }

    public function test_manager_can_update_a_task_without_duplicating_the_notification(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $assignee = User::factory()->create();

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id));

        $task = Task::query()->firstOrFail();

        $this->actingAs($manager)
            ->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($assignee->id, [
                'title' => 'Judul Tugas Diperbarui',
                'description' => 'Deskripsi tugas yang diperbarui.',
                'status' => 'in_progress',
                'start_date' => '2026-12-11',
                'due_date' => '2026-12-13',
            ]))
            ->assertRedirect(route('activities.show', $activity))
            ->assertSessionHas('status', 'Tugas berhasil diperbarui.');

        $task->refresh();

        $this->assertSame('Judul Tugas Diperbarui', $task->title);
        $this->assertSame('Deskripsi tugas yang diperbarui.', $task->description);
        $this->assertSame('in_progress', $task->status);
        $this->assertSame('2026-12-11', $task->start_date?->toDateString());
        $this->assertSame('2026-12-13', $task->due_date?->toDateString());
        $this->assertSame(1, Notification::query()->count());
    }

    public function test_reassigning_a_task_notifies_only_the_new_assignee(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $firstAssignee = User::factory()->create(['name' => 'Assignee Lama']);
        $newAssignee = User::factory()->create(['name' => 'Assignee Baru']);

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($firstAssignee->id));

        $task = Task::query()->firstOrFail();

        $this->actingAs($manager)
            ->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($newAssignee->id))
            ->assertRedirect(route('activities.show', $activity));

        $task->refresh();

        $this->assertSame($newAssignee->id, $task->user_id);
        $this->assertSame(2, Notification::query()->count());

        $notifications = Notification::query()->orderBy('id')->get();

        $this->assertSame($firstAssignee->id, $notifications[0]->user_id);
        $this->assertSame($newAssignee->id, $notifications[1]->user_id);
        $this->assertSame('activity', $notifications[1]->type);
        $this->assertStringContainsString($task->title, $notifications[1]->content);
    }

    public function test_task_from_another_activity_returns_not_found(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity(['title' => 'Kegiatan Pertama']);
        $otherActivity = $this->createActivity(['title' => 'Kegiatan Kedua']);
        $task = $this->createTask($otherActivity);

        $this->actingAs($manager)
            ->put(route('activities.tasks.update', [$activity, $task]), $this->validPayload($task->user_id, [
                'title' => 'Tidak Boleh Tersimpan',
            ]))
            ->assertNotFound();

        $this->actingAs($manager)
            ->delete(route('activities.tasks.destroy', [$activity, $task]))
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'activity_id' => $otherActivity->id,
            'title' => $task->title,
        ]);
    }

    public function test_manager_can_delete_a_task(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $task = $this->createTask($activity);

        $this->actingAs($manager)
            ->delete(route('activities.tasks.destroy', [$activity, $task]))
            ->assertRedirect(route('activities.show', $activity))
            ->assertSessionHas('status', 'Tugas berhasil dihapus.');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_notification_failure_does_not_cancel_task_creation(): void
    {
        $manager = $this->createManager();
        $activity = $this->createActivity();
        $assignee = User::factory()->create();

        Log::spy();

        $this->mock(NotificationService::class, function ($mock): void {
            $mock->shouldReceive('notifyTaskAssigned')
                ->once()
                ->andThrow(new RuntimeException('Notifikasi gagal dikirim.'));
        });

        $this->actingAs($manager)
            ->post(route('activities.tasks.store', $activity), $this->validPayload($assignee->id))
            ->assertRedirect(route('activities.show', $activity))
            ->assertSessionHas('status', 'Tugas berhasil ditambahkan.');

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseCount('notifications', 0);
        Log::shouldHaveReceived('error')->once();
    }

    /**
     * Create a Pengurus who can manage activity tasks.
     */
    private function createManager(): User
    {
        return $this->createUserWithPermissions(
            ['activity.view', 'activity.task.view', 'activity.task.manage'],
            ['position' => 'Pengurus'],
            'Pengurus'
        );
    }

    /**
     * Create an Anggota who can view activities and tasks.
     */
    private function createViewer(): User
    {
        return $this->createUserWithPermissions(
            ['activity.view', 'activity.task.view'],
            [],
            'Anggota'
        );
    }

    /**
     * Create an activity with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createActivity(array $attributes = []): Activity
    {
        return Activity::factory()->create(array_merge([
            'title' => 'Workshop Tugas Uji',
            'type' => 'Workshop',
            'description' => 'Kegiatan untuk pengujian pembagian tugas.',
            'starts_at' => now()->addWeek(),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ], $attributes));
    }

    /**
     * Create a task with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createTask(Activity $activity, array $attributes = []): Task
    {
        return Task::factory()->create(array_merge([
            'activity_id' => $activity->id,
            'user_id' => User::factory(),
            'title' => 'Menyiapkan materi kegiatan',
            'description' => 'Menyiapkan slide dan modul praktik.',
            'start_date' => '2026-12-10',
            'due_date' => '2026-12-12',
            'status' => 'todo',
        ], $attributes));
    }

    /**
     * Build a valid task payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(int $userId, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $userId,
            'title' => 'Menyiapkan materi kegiatan',
            'description' => 'Menyiapkan slide dan modul praktik.',
            'start_date' => '2026-12-10',
            'due_date' => '2026-12-12',
            'status' => 'todo',
        ], $overrides);
    }
}
