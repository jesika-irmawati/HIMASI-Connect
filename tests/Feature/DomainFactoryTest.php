<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Document;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class DomainFactoryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_user_factory_creates_valid_user_with_hashed_password(): void
    {
        $user = User::factory()->create();

        $this->assertSame('users', $user->getTable());
        $this->assertNotEmpty($user->name);
        $this->assertNotEmpty($user->email);
        $this->assertNotEmpty($user->nim);
        $this->assertNull($user->role_id);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(
            (int) config('hashing.bcrypt.rounds'),
            password_get_info($user->password)['options']['cost']
        );
    }

    public function test_user_factory_states_and_unique_fields(): void
    {
        $role = Role::factory()->create();
        $user = User::factory()
            ->forRole($role)
            ->inactive()
            ->unverified()
            ->withPassword('secret')
            ->create();

        $this->assertTrue($user->role->is($role));
        $this->assertFalse($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret', $user->password));

        $users = User::factory()->count(3)->create();

        $this->assertCount(3, $users->unique('email'));
        $this->assertCount(3, $users->unique('nim'));
    }

    public function test_role_factory_creates_unique_roles_and_supports_permissions(): void
    {
        $roles = Role::factory()->count(3)->create();

        $this->assertCount(3, $roles->unique('name'));
        $this->assertFalse($roles->first()->is_system);

        $permission = Permission::factory()->create();
        $role = $roles->first();
        $role->permissions()->attach($permission);

        $this->assertTrue($role->permissions->contains($permission));
        $this->assertTrue($permission->roles->contains($role));
    }

    public function test_role_factory_system_state(): void
    {
        $role = Role::factory()->system()->create();

        $this->assertTrue($role->isSystem());
    }

    public function test_permission_factory_creates_unique_permissions_and_groups(): void
    {
        $permissions = Permission::factory()->count(3)->create();

        $this->assertCount(3, $permissions->unique('name'));
        $this->assertNotEmpty($permissions->first()->group_name);
        $this->assertNotEmpty($permissions->first()->label);

        $grouped = Permission::factory()->forGroup('Forum')->create();

        $this->assertSame('Forum', $grouped->group_name);
    }

    public function test_discussion_factory_defaults_relations_and_states(): void
    {
        $discussion = Discussion::factory()->create();

        $this->assertTrue($discussion->user->exists);
        $this->assertSame('Umum', $discussion->category);
        $this->assertTrue($discussion->isOpen());
        $this->assertSame(0, $discussion->messages()->count());
        $this->assertNull($discussion->voting);

        $closed = Discussion::factory()->closed()->category('Evaluasi')->create();

        $this->assertTrue($closed->isClosed());
        $this->assertSame('Evaluasi', $closed->category);
    }

    public function test_message_factory_relations(): void
    {
        $discussion = Discussion::factory()->create();
        $message = Message::factory()->for($discussion)->create();

        $this->assertTrue($message->discussion->is($discussion));
        $this->assertTrue($message->user->exists);
        $this->assertNotEmpty($message->body);
        $this->assertSame(1, $discussion->messages()->count());
    }

    public function test_voting_factory_defaults_relations_and_states(): void
    {
        $voting = Voting::factory()->create();

        $this->assertNull($voting->discussion_id);
        $this->assertNotNull($voting->user_id);
        $this->assertTrue($voting->user->exists);
        $this->assertSame('active', $voting->status);
        $this->assertTrue($voting->isOpen());
        $this->assertSame(0, $voting->options()->count());

        $discussion = Discussion::factory()->create();
        $attached = Voting::factory()->forDiscussion($discussion)->create();

        $this->assertTrue($attached->discussion->is($discussion));
        $this->assertTrue($discussion->voting->is($attached));

        $creator = User::factory()->create();
        $created = Voting::factory()->forCreator($creator)->create();

        $this->assertTrue($created->user->is($creator));
        $this->assertTrue($created->isCreatedBy($creator));

        $upcoming = Voting::factory()->upcoming()->create();
        $this->assertTrue($upcoming->isUpcoming());

        $closed = Voting::factory()->closed()->create();
        $this->assertTrue($closed->isClosed());
        $this->assertTrue($closed->isEnded());
    }

    public function test_voting_factory_allows_only_one_voting_per_discussion(): void
    {
        $discussion = Discussion::factory()->create();
        Voting::factory()->forDiscussion($discussion)->create();

        $this->expectException(QueryException::class);

        Voting::factory()->forDiscussion($discussion)->create();
    }

    public function test_voting_option_factory_is_unique_per_voting(): void
    {
        $voting = Voting::factory()->create();
        $options = VotingOption::factory()->count(3)->forVoting($voting)->create();

        $this->assertCount(3, $options->unique('name'));
        $this->assertTrue(
            $options->every(fn (VotingOption $option) => $option->voting->is($voting))
        );

        $this->expectException(QueryException::class);

        VotingOption::factory()->forVoting($voting)->create([
            'name' => $options->first()->name,
        ]);
    }

    public function test_vote_factory_creates_consistent_vote_and_guards_unique_user(): void
    {
        $vote = Vote::factory()->create();

        $this->assertSame($vote->voting_id, $vote->votingOption->voting_id);
        $this->assertTrue($vote->voting->is($vote->votingOption->voting));
        $this->assertTrue($vote->user->exists);

        $option = VotingOption::factory()->create();
        $user = User::factory()->create();
        $explicit = Vote::factory()->forOption($option)->for($user)->create();

        $this->assertTrue($explicit->votingOption->is($option));
        $this->assertTrue($explicit->voting->is($option->voting));
        $this->assertTrue($explicit->user->is($user));

        $this->expectException(QueryException::class);

        Vote::factory()->forOption($option)->for($user)->create();
    }

    public function test_vote_factory_rejects_mismatched_option_and_voting(): void
    {
        $option = VotingOption::factory()->create();
        $otherVoting = Voting::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        Vote::factory()->create([
            'voting_id' => $otherVoting->id,
            'voting_option_id' => $option->id,
        ]);
    }

    public function test_activity_factory_defaults_relations_and_states(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $activity = Activity::factory()->create();

        $this->assertNull($activity->voting_id);
        $this->assertSame('upcoming', $activity->status);
        $this->assertTrue($activity->isUpcoming());
        $this->assertSame('2026-12-09 10:00:00', $activity->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, $activity->tasks()->count());

        $voting = Voting::factory()->create();
        $attached = Activity::factory()->forVoting($voting)->create();

        $this->assertTrue($attached->voting->is($voting));
        $this->assertTrue($voting->activity->is($attached));

        $this->assertTrue(Activity::factory()->ongoing()->create()->isOngoing());
        $this->assertTrue(Activity::factory()->completed()->create()->isCompleted());
        $this->assertTrue(Activity::factory()->cancelled()->create()->isCancelled());
    }

    public function test_activity_factory_allows_only_one_activity_per_voting(): void
    {
        $voting = Voting::factory()->create();
        Activity::factory()->forVoting($voting)->create();

        $this->expectException(QueryException::class);

        Activity::factory()->forVoting($voting)->create();
    }

    public function test_task_factory_defaults_relations_and_states(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $task = Task::factory()->create();

        $this->assertSame('todo', $task->status);
        $this->assertTrue($task->activity->exists);
        $this->assertTrue($task->user->exists);
        $this->assertSame('2026-12-02', $task->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-09', $task->due_date->format('Y-m-d'));
        $this->assertFalse($task->isOverdue());

        $this->assertSame('in_progress', Task::factory()->inProgress()->create()->status);
        $this->assertSame('done', Task::factory()->done()->create()->status);
        $this->assertSame('cancelled', Task::factory()->cancelled()->create()->status);
        $this->assertTrue(Task::factory()->overdue()->create()->isOverdue());

        $withoutDates = Task::factory()->withoutDates()->create();

        $this->assertNull($withoutDates->start_date);
        $this->assertNull($withoutDates->due_date);
        $this->assertFalse($withoutDates->isOverdue());
    }

    public function test_announcement_factory_defaults_relations_and_states(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $announcement = Announcement::factory()->create();

        $this->assertSame('draft', $announcement->status);
        $this->assertSame('Umum', $announcement->category);
        $this->assertFalse($announcement->isImportant());
        $this->assertNull($announcement->published_at);
        $this->assertFalse($announcement->isPublished());
        $this->assertTrue($announcement->user->exists);

        $published = Announcement::factory()->published()->important()->create();
        $this->assertTrue($published->isPublished());
        $this->assertTrue($published->isImportant());

        $scheduled = Announcement::factory()->scheduled()->create();
        $this->assertFalse($scheduled->isPublished());

        $archived = Announcement::factory()->archived()->create();
        $this->assertFalse($archived->isPublished());

        $activity = Activity::factory()->create();
        $attached = Announcement::factory()->forActivity($activity)->create();

        $this->assertTrue($attached->activity->is($activity));
        $this->assertTrue($activity->announcements->contains($attached));
    }

    public function test_notification_factory_defaults_relations_and_states(): void
    {
        $notification = Notification::factory()->create();

        $this->assertSame('system', $notification->type);
        $this->assertFalse($notification->isRead());
        $this->assertNull($notification->announcement_id);
        $this->assertTrue($notification->user->exists);

        $this->assertTrue(Notification::factory()->read()->create()->isRead());
        $this->assertFalse(Notification::factory()->unread()->create()->isRead());
        $this->assertSame('voting', Notification::factory()->type('voting')->create()->type);

        $announcement = Announcement::factory()->create();
        $attached = Notification::factory()->forAnnouncement($announcement)->create();

        $this->assertTrue($attached->announcement->is($announcement));
        $this->assertTrue($announcement->notifications->contains($attached));
    }

    public function test_document_factory_defaults_relations_and_states(): void
    {
        $document = Document::factory()->create();

        $this->assertSame('Umum', $document->type);
        $this->assertNull($document->activity_id);
        $this->assertTrue($document->user->exists);
        $this->assertStringStartsWith('documents/private/', $document->file_path);
        $this->assertStringEndsWith('.pdf', $document->file_name);
        $this->assertSame('application/pdf', $document->file_mime);
        $this->assertIsInt($document->file_size);
        $this->assertFalse(Str::startsWith($document->file_path, [
            'http://',
            'https://',
            '/storage/',
        ]));

        $activity = Activity::factory()->create();
        $attached = Document::factory()->forActivity($activity)->type('Proposal')->create();

        $this->assertTrue($attached->activity->is($activity));
        $this->assertTrue($activity->documents->contains($attached));
        $this->assertSame('Proposal', $attached->type);
    }

    public function test_factories_can_build_a_complete_domain_graph(): void
    {
        $role = Role::factory()->create(['name' => 'Anggota']);
        $permission = Permission::factory()->create(['name' => 'forum.view']);
        $role->permissions()->attach($permission);

        $author = User::factory()->forRole($role)->create();
        $member = User::factory()->forRole($role)->create();

        $discussion = Discussion::factory()->for($author)->create();
        Message::factory()->for($discussion)->for($member)->create();

        $voting = Voting::factory()->forDiscussion($discussion)->create();
        $optionA = VotingOption::factory()->forVoting($voting)->create(['name' => 'Setuju']);
        $optionB = VotingOption::factory()->forVoting($voting)->create(['name' => 'Tidak Setuju']);
        Vote::factory()->forOption($optionA)->for($author)->create();
        Vote::factory()->forOption($optionB)->for($member)->create();

        $activity = Activity::factory()->forVoting($voting)->create();
        Task::factory()->for($activity)->for($member)->create();
        $announcement = Announcement::factory()->forActivity($activity)->for($author)->create();
        Notification::factory()->forAnnouncement($announcement)->for($member)->create();
        Document::factory()->forActivity($activity)->for($author)->create();

        $this->assertSame(2, $role->users()->count());
        $this->assertTrue($author->hasPermission('forum.view'));
        $this->assertSame(1, $discussion->messages()->count());
        $this->assertSame(2, $voting->options()->count());
        $this->assertSame(2, $voting->votes()->count());
        $this->assertTrue($voting->activity->is($activity));
        $this->assertSame(1, $activity->tasks()->count());
        $this->assertSame(1, $activity->announcements()->count());
        $this->assertSame(1, $activity->documents()->count());
        $this->assertSame(1, $announcement->notifications()->count());
        $this->assertSame(1, $member->notifications()->count());
    }
}
