<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use App\Models\Voting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class ActivityModelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_activity_uses_expected_table_fillable_defaults_and_casts(): void
    {
        $voting = $this->createVoting();

        $activity = Activity::create([
            'voting_id' => $voting->id,
            'title' => 'Rapat Anggota',
            'type' => 'Rapat',
            'description' => 'Rapat koordinasi program kerja.',
            'starts_at' => '2026-12-05 09:00:00',
            'location' => 'Aula Kampus',
            'status' => 'ongoing',
            'image' => 'kegiatan/rapat-anggota.jpg',
        ]);

        $this->assertSame('activities', $activity->getTable());
        $this->assertInstanceOf(Carbon::class, $activity->starts_at);
        $this->assertSame('2026-12-05 09:00:00', $activity->starts_at->format('Y-m-d H:i:s'));
        $this->assertTrue($activity->voting->is($voting));
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => $voting->id,
            'title' => 'Rapat Anggota',
            'type' => 'Rapat',
            'description' => 'Rapat koordinasi program kerja.',
            'location' => 'Aula Kampus',
            'status' => 'ongoing',
            'image' => 'kegiatan/rapat-anggota.jpg',
        ]);
    }

    public function test_activity_defaults_to_upcoming_status(): void
    {
        $activity = $this->createActivity();

        $this->assertSame('upcoming', $activity->status);
        $this->assertTrue($activity->isUpcoming());
        $this->assertFalse($activity->isOngoing());
        $this->assertFalse($activity->isCompleted());
        $this->assertFalse($activity->isCancelled());
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'upcoming',
        ]);
    }

    public function test_activity_status_scopes_and_helpers(): void
    {
        $activities = [];

        foreach (['upcoming', 'ongoing', 'completed', 'cancelled'] as $status) {
            $activities[$status] = $this->createActivity(['status' => $status]);
        }

        $this->assertTrue($activities['upcoming']->isUpcoming());
        $this->assertTrue($activities['ongoing']->isOngoing());
        $this->assertTrue($activities['completed']->isCompleted());
        $this->assertTrue($activities['cancelled']->isCancelled());

        $this->assertFalse($activities['upcoming']->isOngoing());
        $this->assertFalse($activities['ongoing']->isCompleted());
        $this->assertFalse($activities['completed']->isCancelled());

        $this->assertSame(
            [$activities['upcoming']->id],
            Activity::upcoming()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['ongoing']->id],
            Activity::ongoing()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['completed']->id],
            Activity::completed()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['cancelled']->id],
            Activity::cancelled()->pluck('id')->all()
        );
        $this->assertSame(1, Activity::status('ongoing')->count());
        $this->assertSame(0, Activity::status('archived')->count());
    }

    public function test_activity_search_scope_matches_title_description_and_location(): void
    {
        $titleMatch = $this->createActivity([
            'title' => 'Rapat Koordinasi Divisi',
            'description' => 'Pembahasan program kerja.',
            'location' => 'Ruang 1',
        ]);
        $descriptionMatch = $this->createActivity([
            'title' => 'Pelatihan Kepemimpinan',
            'description' => 'Materi seminar kepemimpinan anggota.',
            'location' => 'Ruang 2',
        ]);
        $locationMatch = $this->createActivity([
            'title' => 'Kunjungan Organisasi',
            'description' => 'Silaturahmi dengan organisasi lain.',
            'location' => 'Aula Kampus',
        ]);
        $this->createActivity([
            'title' => 'Kegiatan Lain',
            'description' => 'Tidak relevan dengan pencarian.',
            'location' => null,
        ]);

        $this->assertSame(
            [$titleMatch->id],
            Activity::search('Rapat')->pluck('id')->all()
        );
        $this->assertSame(
            [$descriptionMatch->id],
            Activity::search('seminar')->pluck('id')->all()
        );
        $this->assertSame(
            [$locationMatch->id],
            Activity::search('Aula')->pluck('id')->all()
        );
        $this->assertSame(4, Activity::search(null)->count());
        $this->assertSame(4, Activity::search('   ')->count());
    }

    public function test_activity_nullable_fields_can_be_null(): void
    {
        $activity = $this->createActivity([
            'voting_id' => null,
            'type' => null,
            'location' => null,
            'image' => null,
        ]);

        $this->assertNull($activity->voting_id);
        $this->assertNull($activity->type);
        $this->assertNull($activity->location);
        $this->assertNull($activity->image);
        $this->assertNull($activity->voting);
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => null,
            'type' => null,
            'location' => null,
            'image' => null,
        ]);
    }

    public function test_activity_declares_domain_relationships(): void
    {
        $relations = [
            'voting' => BelongsTo::class,
            'tasks' => HasMany::class,
            'announcements' => HasMany::class,
            'documents' => HasMany::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Activity::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_deleting_voting_keeps_activity_and_clears_reference(): void
    {
        $voting = $this->createVoting();
        $activity = $this->createActivity(['voting_id' => $voting->id]);

        $voting->delete();

        $activity->refresh();

        $this->assertNull($activity->voting_id);
        $this->assertNull($activity->voting);
        $this->assertDatabaseHas('activities', ['id' => $activity->id]);
    }

    public function test_task_uses_expected_table_fillable_defaults_and_casts(): void
    {
        $user = $this->createUser();
        $activity = $this->createActivity();

        $task = Task::create([
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'title' => 'Menyusun Proposal Kegiatan',
            'description' => 'Menyusun proposal untuk kegiatan mendatang.',
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'in_progress',
        ]);

        $this->assertSame('tasks', $task->getTable());
        $this->assertInstanceOf(Carbon::class, $task->start_date);
        $this->assertInstanceOf(Carbon::class, $task->due_date);
        $this->assertSame('2026-12-01', $task->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-10', $task->due_date->format('Y-m-d'));
        $this->assertTrue($task->activity->is($activity));
        $this->assertTrue($task->user->is($user));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'title' => 'Menyusun Proposal Kegiatan',
            'description' => 'Menyusun proposal untuk kegiatan mendatang.',
            'status' => 'in_progress',
        ]);
    }

    public function test_task_defaults_to_todo_status_and_nullable_fields(): void
    {
        $task = $this->createTask($this->createActivity(), attributes: [
            'description' => null,
            'start_date' => null,
            'due_date' => null,
        ]);

        $this->assertSame('todo', $task->status);
        $this->assertNull($task->description);
        $this->assertNull($task->start_date);
        $this->assertNull($task->due_date);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'description' => null,
            'start_date' => null,
            'due_date' => null,
            'status' => 'todo',
        ]);
    }

    public function test_activity_has_many_tasks(): void
    {
        $activity = $this->createActivity();
        $first = $this->createTask($activity);
        $second = $this->createTask($activity);

        $this->assertSame(2, $activity->tasks()->count());
        $this->assertTrue($activity->tasks->contains($first));
        $this->assertTrue($activity->tasks->contains($second));
    }

    public function test_task_status_scopes(): void
    {
        $activity = $this->createActivity();
        $tasks = [];

        foreach (['todo', 'in_progress', 'done', 'cancelled'] as $status) {
            $tasks[$status] = $this->createTask($activity, attributes: ['status' => $status]);
        }

        $this->assertSame([$tasks['todo']->id], Task::todo()->pluck('id')->all());
        $this->assertSame([$tasks['in_progress']->id], Task::inProgress()->pluck('id')->all());
        $this->assertSame([$tasks['done']->id], Task::done()->pluck('id')->all());
        $this->assertSame([$tasks['cancelled']->id], Task::cancelled()->pluck('id')->all());
        $this->assertSame(1, Task::status('in_progress')->count());
        $this->assertSame(0, Task::status('archived')->count());
    }

    public function test_task_overdue_scope_and_helper(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $activity = $this->createActivity();

        $overdueTodo = $this->createTask($activity, attributes: [
            'due_date' => '2026-12-01',
            'status' => 'todo',
        ]);
        $overdueInProgress = $this->createTask($activity, attributes: [
            'due_date' => '2026-12-01',
            'status' => 'in_progress',
        ]);
        $dueToday = $this->createTask($activity, attributes: [
            'due_date' => '2026-12-02',
            'status' => 'todo',
        ]);
        $donePast = $this->createTask($activity, attributes: [
            'due_date' => '2026-12-01',
            'status' => 'done',
        ]);
        $cancelledPast = $this->createTask($activity, attributes: [
            'due_date' => '2026-12-01',
            'status' => 'cancelled',
        ]);
        $withoutDueDate = $this->createTask($activity, attributes: [
            'due_date' => null,
            'status' => 'todo',
        ]);

        $this->assertTrue($overdueTodo->isOverdue());
        $this->assertTrue($overdueInProgress->isOverdue());
        $this->assertFalse($dueToday->isOverdue());
        $this->assertFalse($donePast->isOverdue());
        $this->assertFalse($cancelledPast->isOverdue());
        $this->assertFalse($withoutDueDate->isOverdue());

        $this->assertSame(
            [$overdueTodo->id, $overdueInProgress->id],
            Task::overdue()->orderBy('id')->pluck('id')->all()
        );
    }

    public function test_deleting_activity_cascades_tasks(): void
    {
        $activity = $this->createActivity();
        $task = $this->createTask($activity);

        $activity->delete();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Pengguna Tugas',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ]);
    }

    private function createTask(
        Activity $activity,
        ?User $user = null,
        array $attributes = []
    ): Task {
        $user ??= $this->createUser();

        return Task::create(array_merge([
            'activity_id' => $activity->id,
            'user_id' => $user->id,
            'title' => 'Tugas Uji',
            'description' => 'Deskripsi tugas uji.',
            'start_date' => null,
            'due_date' => null,
            'status' => 'todo',
        ], $attributes));
    }

    private function createVoting(): Voting
    {
        return Voting::create([
            'discussion_id' => null,
            'title' => 'Voting Kegiatan',
            'question' => 'Apakah kegiatan disetujui?',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
        ]);
    }

    private function createActivity(array $attributes = []): Activity
    {
        return Activity::create(array_merge([
            'voting_id' => null,
            'title' => 'Kegiatan Uji',
            'type' => 'Rapat',
            'description' => 'Deskripsi kegiatan uji.',
            'starts_at' => now()->addDays(3),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ], $attributes));
    }
}
