<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use ReflectionMethod;
use Tests\TestCase;

class VotingModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_voting_uses_expected_table_fillable_defaults_and_casts(): void
    {
        $user = $this->createUser();
        $discussion = $this->createDiscussion($user);

        $voting = $this->createVoting([
            'discussion_id' => $discussion->id,
            'title' => 'Voting Anggaran',
            'question' => 'Apakah anggaran disetujui?',
        ]);

        $this->assertSame('votings', $voting->getTable());
        $this->assertSame('active', $voting->status);
        $this->assertInstanceOf(Carbon::class, $voting->starts_at);
        $this->assertInstanceOf(Carbon::class, $voting->ends_at);
        $this->assertTrue($voting->discussion->is($discussion));
        $this->assertDatabaseHas('votings', [
            'id' => $voting->id,
            'discussion_id' => $discussion->id,
            'title' => 'Voting Anggaran',
            'question' => 'Apakah anggaran disetujui?',
            'status' => 'active',
        ]);
    }

    public function test_voting_option_and_vote_relationships(): void
    {
        $user = $this->createUser();
        $voting = $this->createVoting();
        $option = $this->createOption($voting, 'Setuju');
        $otherOption = $this->createOption($voting, 'Tidak Setuju');
        $vote = $this->castVote($voting, $option, $user);

        $this->assertSame(2, $voting->options()->count());
        $this->assertTrue($voting->options->contains($option));
        $this->assertTrue($option->voting->is($voting));
        $this->assertTrue($option->votes->contains($vote));
        $this->assertFalse($otherOption->votes->contains($vote));
        $this->assertSame(1, $voting->votes()->count());
        $this->assertTrue($vote->voting->is($voting));
        $this->assertTrue($vote->votingOption->is($option));
        $this->assertTrue($vote->user->is($user));
    }

    public function test_voting_state_helpers_and_scopes(): void
    {
        $active = $this->createVoting([
            'title' => 'Voting Aktif',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
        ]);
        $upcoming = $this->createVoting([
            'title' => 'Voting Akan Datang',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(7),
        ]);
        $ended = $this->createVoting([
            'title' => 'Voting Berakhir',
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->subDay(),
        ]);
        $closed = $this->createVoting([
            'title' => 'Voting Ditutup',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
            'status' => 'closed',
        ]);

        $this->assertTrue($active->isOpen());
        $this->assertFalse($active->isUpcoming());
        $this->assertFalse($active->isEnded());
        $this->assertFalse($active->isClosed());

        $this->assertFalse($upcoming->isOpen());
        $this->assertTrue($upcoming->isUpcoming());
        $this->assertFalse($upcoming->isEnded());
        $this->assertFalse($upcoming->isClosed());

        $this->assertFalse($ended->isOpen());
        $this->assertFalse($ended->isUpcoming());
        $this->assertTrue($ended->isEnded());
        $this->assertTrue($ended->isClosed());

        $this->assertFalse($closed->isOpen());
        $this->assertFalse($closed->isUpcoming());
        $this->assertFalse($closed->isEnded());
        $this->assertTrue($closed->isClosed());

        $this->assertSame([$active->id], Voting::active()->orderBy('id')->pluck('id')->all());
        $this->assertSame([$upcoming->id], Voting::upcoming()->orderBy('id')->pluck('id')->all());
        $this->assertSame([$ended->id, $closed->id], Voting::closed()->orderBy('id')->pluck('id')->all());
        $this->assertSame(3, Voting::status('active')->count());
        $this->assertSame(1, Voting::status('closed')->count());
    }

    public function test_voting_has_voted_by(): void
    {
        $voter = $this->createUser();
        $otherUser = $this->createUser();
        $voting = $this->createVoting();
        $option = $this->createOption($voting);

        $this->assertFalse($voting->hasVotedBy($voter));

        $this->castVote($voting, $option, $voter);

        $this->assertTrue($voting->hasVotedBy($voter));
        $this->assertFalse($voting->hasVotedBy($otherUser));
    }

    public function test_can_be_voted_by_eligible_member(): void
    {
        $role = $this->createRoleWithPermissions('Anggota', ['voting.vote']);
        $user = $this->createUser($role);
        $voting = $this->createVoting();

        $this->assertTrue($voting->canBeVotedBy($user));
    }

    public function test_can_be_voted_by_requires_permission_and_active_account(): void
    {
        $voting = $this->createVoting();

        $roleWithoutPermission = $this->createRoleWithPermissions('Anggota', []);
        $withoutPermission = $this->createUser($roleWithoutPermission);
        $this->assertFalse($voting->canBeVotedBy($withoutPermission));

        $roleWithPermission = $this->createRoleWithPermissions('Pengurus', ['voting.vote']);
        $inactiveUser = $this->createUser($roleWithPermission, false);
        $this->assertFalse($voting->canBeVotedBy($inactiveUser));
    }

    public function test_can_be_voted_by_rejects_pembina_and_super_user(): void
    {
        $voting = $this->createVoting();

        $pembinaRole = $this->createRoleWithPermissions('Pembina', ['voting.vote']);
        $pembina = $this->createUser($pembinaRole);
        $this->assertFalse($voting->canBeVotedBy($pembina));

        $superUserRole = $this->createRoleWithPermissions('Super User', ['voting.vote']);
        $superUser = $this->createUser($superUserRole);
        $this->assertFalse($voting->canBeVotedBy($superUser));
    }

    public function test_can_be_voted_by_rejects_voting_outside_open_window(): void
    {
        $role = $this->createRoleWithPermissions('Anggota', ['voting.vote']);
        $user = $this->createUser($role);

        $upcoming = $this->createVoting([
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(7),
        ]);
        $ended = $this->createVoting([
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->subDay(),
        ]);
        $closed = $this->createVoting(['status' => 'closed']);

        $this->assertFalse($upcoming->canBeVotedBy($user));
        $this->assertFalse($ended->canBeVotedBy($user));
        $this->assertFalse($closed->canBeVotedBy($user));
    }

    public function test_can_be_voted_by_rejects_user_who_already_voted(): void
    {
        $role = $this->createRoleWithPermissions('Anggota', ['voting.vote']);
        $user = $this->createUser($role);
        $voting = $this->createVoting();
        $option = $this->createOption($voting);

        $this->castVote($voting, $option, $user);

        $this->assertFalse($voting->canBeVotedBy($user));
    }

    public function test_vote_unique_constraint_prevents_second_vote(): void
    {
        $user = $this->createUser();
        $voting = $this->createVoting();
        $firstOption = $this->createOption($voting, 'Setuju');
        $secondOption = $this->createOption($voting, 'Tidak Setuju');

        $this->castVote($voting, $firstOption, $user);

        $this->expectException(QueryException::class);

        $this->castVote($voting, $secondOption, $user);
    }

    public function test_vote_option_must_belong_to_the_same_voting(): void
    {
        $user = $this->createUser();
        $firstVoting = $this->createVoting();
        $secondVoting = $this->createVoting();
        $this->createOption($firstVoting, 'Setuju');
        $foreignOption = $this->createOption($secondVoting, 'Setuju');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Pilihan voting harus berasal dari voting yang sama.');

        Vote::create([
            'voting_id' => $firstVoting->id,
            'voting_option_id' => $foreignOption->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_vote_cannot_be_updated_directly(): void
    {
        $user = $this->createUser();
        $voting = $this->createVoting();
        $selectedOption = $this->createOption($voting, 'Setuju');
        $otherOption = $this->createOption($voting, 'Tidak Setuju');
        $vote = $this->castVote($voting, $selectedOption, $user);

        try {
            $vote->update(['voting_option_id' => $otherOption->id]);
            $this->fail('Vote seharusnya tidak dapat diubah.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'Suara yang sudah diberikan tidak dapat diubah.',
                $exception->getMessage()
            );
        }

        $this->assertSame($selectedOption->id, $vote->fresh()->voting_option_id);
    }

    public function test_vote_cannot_be_deleted_directly(): void
    {
        $user = $this->createUser();
        $voting = $this->createVoting();
        $option = $this->createOption($voting);
        $vote = $this->castVote($voting, $option, $user);

        try {
            $vote->delete();
            $this->fail('Vote seharusnya tidak dapat dihapus.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'Suara yang sudah diberikan tidak dapat dihapus.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('votes', ['id' => $vote->id]);
    }

    public function test_deleting_voting_cascades_options_and_votes(): void
    {
        $user = $this->createUser();
        $voting = $this->createVoting();
        $option = $this->createOption($voting);
        $vote = $this->castVote($voting, $option, $user);

        $voting->delete();

        $this->assertDatabaseMissing('votings', ['id' => $voting->id]);
        $this->assertDatabaseMissing('voting_options', ['id' => $option->id]);
        $this->assertDatabaseMissing('votes', ['id' => $vote->id]);
    }

    public function test_voting_option_name_is_unique_per_voting(): void
    {
        $firstVoting = $this->createVoting();
        $secondVoting = $this->createVoting();

        $this->createOption($firstVoting, 'Setuju');
        $this->createOption($secondVoting, 'Setuju');

        $this->expectException(QueryException::class);

        $this->createOption($firstVoting, 'Setuju');
    }

    public function test_voting_declares_activity_relationship(): void
    {
        $method = new ReflectionMethod(Voting::class, 'activity');

        $this->assertTrue($method->isPublic());
        $this->assertSame(HasOne::class, (string) $method->getReturnType());
    }

    private function createRoleWithPermissions(string $name, array $permissionNames): Role
    {
        $role = Role::create(['name' => $name]);

        foreach ($permissionNames as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                ['label' => $permissionName, 'group_name' => 'Voting']
            );

            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        return $role;
    }

    private function createUser(?Role $role = null, bool $isActive = true): User
    {
        return User::create([
            'name' => 'Pengguna Voting',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'role_id' => $role?->id,
            'is_active' => $isActive,
        ]);
    }

    private function createDiscussion(User $user): Discussion
    {
        return Discussion::create([
            'user_id' => $user->id,
            'title' => 'Diskusi Voting',
            'description' => 'Diskusi untuk voting uji.',
        ]);
    }

    private function createVoting(array $attributes = []): Voting
    {
        return Voting::create(array_merge([
            'discussion_id' => null,
            'title' => 'Voting Uji',
            'question' => 'Apakah Anda setuju?',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
            'status' => 'active',
        ], $attributes));
    }

    private function createOption(
        Voting $voting,
        string $name = 'Setuju',
        ?string $description = null
    ): VotingOption {
        return VotingOption::create([
            'voting_id' => $voting->id,
            'name' => $name,
            'description' => $description,
        ]);
    }

    private function castVote(Voting $voting, VotingOption $option, User $user): Vote
    {
        return Vote::create([
            'voting_id' => $voting->id,
            'voting_option_id' => $option->id,
            'user_id' => $user->id,
        ]);
    }
}
