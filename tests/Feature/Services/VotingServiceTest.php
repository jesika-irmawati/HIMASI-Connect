<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use App\Services\VotingService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class VotingServiceTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    private VotingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');

        $this->service = $this->app->make(VotingService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_can_create_voting_requires_an_active_leader_with_permission(): void
    {
        $role = $this->createRoleWithPermissions('Pengurus', ['voting.view']);
        $withoutPermission = User::factory()->forRole($role)->create(['position' => 'Ketua']);

        $this->assertFalse($this->service->canCreateVoting($withoutPermission));

        $this->createRoleWithPermissions('Pengurus', ['voting.view', 'voting.create']);

        $ketua = User::factory()->forRole($role)->create(['position' => 'Ketua']);
        $wakil = User::factory()->forRole($role)->create(['position' => 'Wakil Ketua']);
        $plainPengurus = User::factory()->forRole($role)->create(['position' => null]);
        $inactive = User::factory()->forRole($role)->inactive()->create(['position' => 'Ketua']);

        $this->assertTrue($this->service->canCreateVoting($ketua));
        $this->assertTrue($this->service->canCreateVoting($wakil));
        $this->assertFalse($this->service->canCreateVoting($plainPengurus));
        $this->assertFalse($this->service->canCreateVoting($inactive));

        $superUser = $this->userWithRole(
            'Super User',
            ['voting.view', 'voting.create'],
            ['position' => 'Ketua']
        );
        $pembina = $this->userWithRole(
            'Pembina',
            ['voting.view', 'voting.create'],
            ['position' => 'Ketua']
        );

        $this->assertFalse($this->service->canCreateVoting($superUser));
        $this->assertFalse($this->service->canCreateVoting($pembina));
    }

    public function test_create_voting_persists_the_voting_and_its_options(): void
    {
        $ketua = $this->pengurus('Ketua', ['voting.view', 'voting.create']);
        $discussion = \App\Models\Discussion::factory()->create();

        $voting = $this->service->createVoting($ketua, [
            'discussion_id' => $discussion->id,
            'title' => 'Voting Program Kerja',
            'question' => 'Apakah program kerja disetujui?',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addWeek(),
            'options' => [
                ['name' => 'Setuju', 'description' => 'Menyetujui usulan.'],
                ['name' => 'Tidak Setuju', 'description' => null],
            ],
        ]);

        $this->assertSame($ketua->id, $voting->user_id);
        $this->assertSame($discussion->id, $voting->discussion_id);
        $this->assertSame('Voting Program Kerja', $voting->title);
        $this->assertSame('active', $voting->status);
        $this->assertSame(2, $voting->options()->count());
        $this->assertDatabaseHas('voting_options', [
            'voting_id' => $voting->id,
            'name' => 'Setuju',
            'description' => 'Menyetujui usulan.',
        ]);
        $this->assertDatabaseHas('voting_options', [
            'voting_id' => $voting->id,
            'name' => 'Tidak Setuju',
            'description' => null,
        ]);
    }

    public function test_create_voting_rejects_an_unauthorized_user(): void
    {
        $member = $this->userWithRole(
            'Anggota',
            ['voting.view', 'voting.create']
        );

        $this->assertAuthorizationDenied(function () use ($member): void {
            $this->service->createVoting($member, [
                'title' => 'Voting Tidak Sah',
                'question' => 'Tidak boleh dibuat?',
                'starts_at' => now(),
                'ends_at' => now()->addDay(),
                'options' => [
                    ['name' => 'Ya', 'description' => null],
                    ['name' => 'Tidak', 'description' => null],
                ],
            ]);
        });

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_cast_vote_persists_one_vote_and_rejects_a_duplicate(): void
    {
        $voter = $this->userWithRole('Anggota', ['voting.view', 'voting.vote']);
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $this->assertTrue($this->service->canVote($voting, $voter));
        $this->assertFalse($this->service->hasVoted($voting, $voter));

        $vote = $this->service->castVote($voting, $voter, $options['yes']->id);

        $this->assertSame($voting->id, $vote->voting_id);
        $this->assertSame($voter->id, $vote->user_id);
        $this->assertSame($options['yes']->id, $vote->voting_option_id);
        $this->assertTrue($this->service->hasVoted($voting, $voter));
        $this->assertFalse($this->service->canVote($voting, $voter));
        $this->assertDatabaseCount('votes', 1);

        $this->assertValidationDenied(
            fn () => $this->service->castVote($voting, $voter, $options['no']->id),
            'voting',
            'Anda sudah memberikan suara pada voting ini.'
        );

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_cast_vote_rejects_ineligible_users(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $withoutPermission = $this->userWithRole('Anggota Tanpa Izin', ['voting.view']);
        $inactive = $this->userWithRole(
            'Anggota',
            ['voting.view', 'voting.vote'],
            ['is_active' => false]
        );
        $superUser = $this->userWithRole(
            'Super User',
            ['voting.view', 'voting.vote']
        );
        $pembina = $this->userWithRole(
            'Pembina',
            ['voting.view', 'voting.vote']
        );

        foreach ([$withoutPermission, $inactive, $superUser, $pembina] as $ineligible) {
            $this->assertAuthorizationDenied(function () use ($voting, $ineligible, $options): void {
                $this->service->castVote($voting, $ineligible, $options['yes']->id);
            });
        }

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_cast_vote_rejects_votings_outside_their_window(): void
    {
        $voter = $this->userWithRole('Anggota', ['voting.view', 'voting.vote']);

        $upcoming = $this->createVoting([
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addWeek(),
        ]);
        $upcomingOptions = $this->createOptions($upcoming);

        $this->assertValidationDenied(
            fn () => $this->service->castVote($upcoming, $voter, $upcomingOptions['yes']->id),
            'voting',
            'Voting belum dimulai atau sudah berakhir.'
        );

        $ended = $this->createVoting([
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
        ]);
        $endedOptions = $this->createOptions($ended);

        $this->assertValidationDenied(
            fn () => $this->service->castVote($ended, $voter, $endedOptions['yes']->id),
            'voting',
            'Voting belum dimulai atau sudah berakhir.'
        );

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_cast_vote_rejects_an_option_from_another_voting(): void
    {
        $voter = $this->userWithRole('Anggota', ['voting.view', 'voting.vote']);
        $voting = $this->createVoting();
        $this->createOptions($voting);

        $otherVoting = $this->createVoting();
        $otherOptions = $this->createOptions($otherVoting);

        $this->assertValidationDenied(
            fn () => $this->service->castVote($voting, $voter, $otherOptions['yes']->id),
            'voting_option_id',
            'Pilihan jawaban tidak valid untuk voting ini.'
        );

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_can_close_voting_follows_ketua_and_wakil_ketua_rules(): void
    {
        $permissions = ['voting.view', 'voting.close', 'voting.result'];

        $creator = $this->pengurus('Ketua', $permissions);
        $otherKetua = $this->pengurus('Ketua', $permissions);
        $wakil = $this->pengurus('Wakil Ketua', $permissions);
        $sekretaris = $this->pengurus('Sekretaris', $permissions);
        $superUser = $this->userWithRole('Super User', $permissions, ['position' => 'Ketua']);
        $pembina = $this->userWithRole('Pembina', $permissions, ['position' => 'Ketua']);

        $voting = $this->createVoting(['user_id' => $creator->id]);

        $this->assertTrue($this->service->canCloseVoting($voting, $creator));
        $this->assertFalse($this->service->canCloseVoting($voting, $otherKetua));
        $this->assertTrue($this->service->canCloseVoting($voting, $wakil));
        $this->assertFalse($this->service->canCloseVoting($voting, $sekretaris));
        $this->assertFalse($this->service->canCloseVoting($voting, $superUser));
        $this->assertFalse($this->service->canCloseVoting($voting, $pembina));

        $voting->update(['status' => 'closed']);

        $this->assertFalse($this->service->canCloseVoting($voting->fresh(), $creator));
    }

    public function test_close_voting_closes_only_with_authorization(): void
    {
        $creator = $this->pengurus('Ketua', ['voting.view', 'voting.close']);
        $otherKetua = $this->pengurus('Ketua', ['voting.view', 'voting.close']);
        $voting = $this->createVoting(['user_id' => $creator->id]);

        $this->assertAuthorizationDenied(function () use ($voting, $otherKetua): void {
            $this->service->closeVoting($voting, $otherKetua);
        });

        $this->assertSame('active', $voting->fresh()->status);

        $closed = $this->service->closeVoting($voting, $creator);

        $this->assertSame('closed', $closed->status);
        $this->assertSame('closed', $voting->fresh()->status);

        $this->assertAuthorizationDenied(function () use ($voting, $creator): void {
            $this->service->closeVoting($voting->fresh(), $creator);
        });
    }

    public function test_close_expired_votings_closes_only_expired_active_votings(): void
    {
        $expired = $this->createVoting([
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
        ]);
        $stillOpen = $this->createVoting([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);
        $upcoming = $this->createVoting([
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addWeek(),
        ]);
        $manuallyClosed = $this->createVoting([
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);

        $this->assertSame(1, $this->service->closeExpiredVotings());

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('active', $stillOpen->fresh()->status);
        $this->assertSame('active', $upcoming->fresh()->status);
        $this->assertSame('closed', $manuallyClosed->fresh()->status);
        $this->assertSame(0, $this->service->closeExpiredVotings());
    }

    public function test_can_view_results_follows_interim_and_final_rules(): void
    {
        $permissions = ['voting.view', 'voting.create', 'voting.result'];
        $creator = $this->pengurus('Ketua', $permissions);
        $otherKetua = $this->pengurus('Ketua', $permissions);
        $wakil = $this->pengurus('Wakil Ketua', $permissions);
        $member = $this->userWithRole('Anggota', ['voting.view', 'voting.result']);
        $superUser = $this->userWithRole('Super User', ['voting.view', 'voting.result']);
        $pembina = $this->userWithRole('Pembina', ['voting.view', 'voting.result']);

        $voting = $this->createVoting(['user_id' => $creator->id]);

        $this->assertTrue($this->service->canViewResults($voting, $creator));
        $this->assertFalse($this->service->canViewResults($voting, $otherKetua));
        $this->assertFalse($this->service->canViewResults($voting, $wakil));
        $this->assertFalse($this->service->canViewResults($voting, $member));
        $this->assertFalse($this->service->canViewResults($voting, $superUser));
        $this->assertFalse($this->service->canViewResults($voting, $pembina));

        $voting->update([
            'status' => 'closed',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
        ]);
        $voting->refresh();

        $this->assertTrue($this->service->canViewResults($voting, $creator));
        $this->assertTrue($this->service->canViewResults($voting, $member));
        $this->assertTrue($this->service->canViewResults($voting, $superUser));
        $this->assertTrue($this->service->canViewResults($voting, $pembina));

        $withoutPermission = $this->userWithRole('Anggota Tanpa Hasil', ['voting.view']);
        $inactive = $this->userWithRole(
            'Anggota',
            ['voting.view', 'voting.result'],
            ['is_active' => false]
        );

        $this->assertFalse($this->service->canViewResults($voting, $withoutPermission));
        $this->assertFalse($this->service->canViewResults($voting, $inactive));
    }

    public function test_creator_without_result_permission_cannot_view_interim_results(): void
    {
        $creator = $this->pengurus('Ketua', ['voting.view', 'voting.create']);
        $voting = $this->createVoting(['user_id' => $creator->id]);

        $this->assertFalse($this->service->canViewResults($voting, $creator));
    }

    public function test_results_returns_options_with_vote_counts(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        Vote::factory()->forOption($options['yes'])->count(2)->create();
        Vote::factory()->forOption($options['no'])->create();

        $results = $this->service->results($voting);

        $this->assertSame(3, $results['total_votes']);
        $this->assertCount(2, $results['options']);
        $this->assertSame('Setuju', $results['options'][0]->name);
        $this->assertSame(2, $results['options'][0]->votes_count);
        $this->assertSame('Tidak Setuju', $results['options'][1]->name);
        $this->assertSame(1, $results['options'][1]->votes_count);
    }

    /**
     * Create a Pengurus user with the given position and permissions.
     *
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function pengurus(
        string $position,
        array $permissions,
        array $attributes = []
    ): User {
        $role = $this->createRoleWithPermissions('Pengurus', $permissions);

        return User::factory()->forRole($role)->create(array_merge([
            'position' => $position,
        ], $attributes));
    }

    /**
     * Create a user with a dedicated role and permissions.
     *
     * @param  array<int, string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(
        string $roleName,
        array $permissions,
        array $attributes = []
    ): User {
        $role = $this->createRoleWithPermissions($roleName, $permissions);

        return User::factory()->forRole($role)->create($attributes);
    }

    /**
     * Create an open voting with deterministic defaults.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createVoting(array $attributes = []): Voting
    {
        return Voting::factory()->create(array_merge([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addWeek(),
            'status' => 'active',
        ], $attributes));
    }

    /**
     * Create the standard yes/no options for a voting.
     *
     * @return array{yes: VotingOption, no: VotingOption}
     */
    private function createOptions(Voting $voting): array
    {
        return [
            'yes' => VotingOption::factory()->forVoting($voting)->create(['name' => 'Setuju']),
            'no' => VotingOption::factory()->forVoting($voting)->create(['name' => 'Tidak Setuju']),
        ];
    }

    /**
     * Assert that the callback throws an authorization exception.
     */
    private function assertAuthorizationDenied(callable $callback): void
    {
        try {
            $callback();

            $this->fail('Akses seharusnya ditolak.');
        } catch (AuthorizationException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }
    }

    /**
     * Assert that the callback throws the expected validation error.
     */
    private function assertValidationDenied(
        callable $callback,
        string $field,
        string $message
    ): void {
        try {
            $callback();

            $this->fail('Validasi seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertSame([$message], $exception->errors()[$field]);
        }
    }
}
