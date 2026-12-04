<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class VotingCloseTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_close_route_is_registered_at_the_expected_path(): void
    {
        $voting = $this->createVoting();

        $this->assertTrue(Route::has('voting.close'));
        $this->assertSame(
            url('/voting/'.$voting->id.'/close'),
            route('voting.close', $voting)
        );
    }

    public function test_guest_cannot_close_a_voting(): void
    {
        $voting = $this->createVoting();

        $this->patch(route('voting.close', $voting))
            ->assertRedirect(route('auth.login'));

        $this->assertSame('active', $voting->fresh()->status);
    }

    public function test_creator_ketua_can_close_their_own_voting(): void
    {
        $ketua = $this->createPengurus('Ketua');
        $voting = $this->createVoting(['user_id' => $ketua->id]);
        $options = $this->createOptions($voting);

        $this->actingAs($ketua)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Tutup Voting')
            ->assertViewHas('canClose', true);

        $this->actingAs($ketua)
            ->patch(route('voting.close', $voting))
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHas('status', 'Voting berhasil ditutup.');

        $this->assertSame('closed', $voting->fresh()->status);

        $voter = $this->createUserWithPermissions(
            ['voting.view', 'voting.vote'],
            [],
            'Anggota'
        );

        $this->actingAs($voter)
            ->from(route('voting.show', $voting))
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHasErrors([
                'voting' => 'Voting belum dimulai atau sudah berakhir.',
            ]);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_other_ketua_cannot_close_a_voting_they_did_not_create(): void
    {
        $creator = $this->createPengurus('Ketua');
        $otherKetua = $this->createPengurus('Ketua');
        $voting = $this->createVoting(['user_id' => $creator->id]);

        $this->actingAs($otherKetua)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertDontSee('Tutup Voting')
            ->assertViewHas('canClose', false);

        $this->actingAs($otherKetua)
            ->patch(route('voting.close', $voting))
            ->assertForbidden();

        $this->assertSame('active', $voting->fresh()->status);
    }

    public function test_wakil_ketua_can_close_a_voting_as_the_designated_backup(): void
    {
        $ketua = $this->createPengurus('Ketua');
        $wakilKetua = $this->createPengurus('Wakil Ketua');
        $voting = $this->createVoting(['user_id' => $ketua->id]);

        $this->actingAs($wakilKetua)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Tutup Voting')
            ->assertViewHas('canClose', true);

        $this->actingAs($wakilKetua)
            ->patch(route('voting.close', $voting))
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHas('status', 'Voting berhasil ditutup.');

        $this->assertSame('closed', $voting->fresh()->status);
    }

    public function test_super_user_pembina_and_other_pengurus_cannot_close_a_voting(): void
    {
        $creator = $this->createPengurus('Ketua');
        $voting = $this->createVoting(['user_id' => $creator->id]);

        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.close', 'voting.result'],
            ['position' => 'Ketua'],
            'Super User'
        );

        $pembina = $this->createUserWithPermissions(
            ['voting.view', 'voting.close', 'voting.result'],
            ['position' => 'Ketua'],
            'Pembina'
        );

        $sekretaris = $this->createUserWithPermissions(
            ['voting.view', 'voting.close', 'voting.result'],
            ['position' => 'Sekretaris'],
            'Pengurus'
        );

        foreach ([$superUser, $pembina, $sekretaris] as $user) {
            $this->actingAs($user)
                ->patch(route('voting.close', $voting))
                ->assertForbidden();
        }

        $this->assertSame('active', $voting->fresh()->status);
    }

    public function test_an_already_closed_voting_cannot_be_closed_again(): void
    {
        $creator = $this->createPengurus('Ketua');
        $voting = $this->createVoting([
            'user_id' => $creator->id,
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);

        $this->actingAs($creator)
            ->patch(route('voting.close', $voting))
            ->assertForbidden();

        $this->assertSame('closed', $voting->fresh()->status);
    }

    public function test_final_results_follow_voting_result_permission_after_manual_close(): void
    {
        $creator = $this->createPengurus('Ketua');
        $voting = $this->createVoting(['user_id' => $creator->id]);
        $options = $this->createOptions($voting);
        $this->seedVote($voting, $options['yes']);

        $pembina = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            [],
            'Pembina'
        );

        $this->actingAs($pembina)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertDontSee('Rekap suara akhir')
            ->assertViewHas('canViewResults', false);

        $this->actingAs($creator)
            ->patch(route('voting.close', $voting))
            ->assertRedirect(route('voting.show', $voting));

        $this->actingAs($pembina)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Rekap suara akhir')
            ->assertSee('Hasil akhir')
            ->assertViewHas('canViewResults', true)
            ->assertViewHas('results', function (array $results): bool {
                return $results['total_votes'] === 1;
            });
    }

    public function test_sync_command_closes_only_votings_whose_end_time_has_passed(): void
    {
        $expired = $this->createVoting([
            'title' => 'Voting Kedaluwarsa Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'active',
        ]);

        $stillOpen = $this->createVoting([
            'title' => 'Voting Masih Terbuka Uji',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => 'active',
        ]);

        $manuallyClosed = $this->createVoting([
            'title' => 'Voting Sudah Ditutup Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);

        $this->artisan('himasi:sync-votings')
            ->expectsOutputToContain('Sinkronisasi voting selesai: 1 voting ditutup.')
            ->assertExitCode(0);

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('active', $stillOpen->fresh()->status);
        $this->assertSame('closed', $manuallyClosed->fresh()->status);

        $this->artisan('himasi:sync-votings')
            ->expectsOutputToContain('Sinkronisasi voting selesai: 0 voting ditutup.')
            ->assertExitCode(0);
    }

    public function test_sync_command_is_scheduled_every_five_minutes(): void
    {
        $this->app->make(ConsoleKernel::class);

        $schedule = $this->app->make(Schedule::class);

        $event = collect($schedule->events())->first(
            fn ($event): bool => is_string($event->command)
                && str_contains($event->command, 'himasi:sync-votings')
        );

        $this->assertNotNull($event);
        $this->assertSame('*/5 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    /**
     * Create an active Pengurus with voting management permissions.
     */
    private function createPengurus(string $position): User
    {
        return $this->createUserWithPermissions(
            ['voting.view', 'voting.result', 'voting.close'],
            ['position' => $position],
            'Pengurus'
        );
    }

    /**
     * Create an open voting.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createVoting(array $attributes = []): Voting
    {
        return Voting::factory()->create(array_merge([
            'title' => 'Voting Penutupan Uji',
            'question' => 'Apakah usulan pengujian disetujui?',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'status' => 'active',
        ], $attributes));
    }

    /**
     * Create the standard options for a voting.
     *
     * @return array{yes: VotingOption, no: VotingOption, abstain: VotingOption}
     */
    private function createOptions(Voting $voting): array
    {
        return [
            'yes' => VotingOption::factory()->forVoting($voting)->create([
                'name' => 'Setuju',
            ]),
            'no' => VotingOption::factory()->forVoting($voting)->create([
                'name' => 'Tidak Setuju',
            ]),
            'abstain' => VotingOption::factory()->forVoting($voting)->create([
                'name' => 'Abstain',
            ]),
        ];
    }

    /**
     * Seed a vote from a separate user.
     */
    private function seedVote(Voting $voting, VotingOption $option): Vote
    {
        return Vote::factory()
            ->forOption($option)
            ->create(['user_id' => User::factory()->create()->id]);
    }
}
