<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use App\Services\VotingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class VotingVoteTest extends TestCase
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

    public function test_vote_routes_are_registered_at_expected_paths(): void
    {
        $voting = Voting::factory()->create();

        $this->assertTrue(Route::has('voting.show'));
        $this->assertTrue(Route::has('voting.vote'));
        $this->assertSame(url('/voting/'.$voting->id), route('voting.show', $voting));
        $this->assertSame(url('/voting/'.$voting->id.'/vote'), route('voting.vote', $voting));
    }

    public function test_guest_cannot_open_voting_detail_or_submit_a_vote(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $this->get(route('voting.show', $voting))
            ->assertRedirect(route('auth.login'));

        $this->post(route('voting.vote', $voting), [
            'voting_option_id' => $options['yes']->id,
        ])->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_inactive_user_is_logged_out_from_voting_detail_and_vote_submission(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('voting.show', $voting))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();

        $this->actingAs($user)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertRedirect(route('auth.login'));

        $this->assertGuest();
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_voting_detail_and_vote_submission_require_their_permissions(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $withoutView = $this->createUserWithPermissions(
            ['voting.vote'],
            ['name' => 'Tanpa Izin Lihat'],
            'Tanpa Izin Lihat'
        );

        $this->actingAs($withoutView)
            ->get(route('voting.show', $voting))
            ->assertForbidden();

        $withoutVote = $this->createUserWithPermissions(
            ['voting.view'],
            ['name' => 'Tanpa Izin Suara'],
            'Tanpa Izin Suara'
        );

        $this->actingAs($withoutVote)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_eligible_member_can_view_options_and_submit_one_vote(): void
    {
        $voter = $this->createVoter();
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $this->actingAs($voter)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Pertanyaan Voting')
            ->assertSee('Apakah usulan pengujian disetujui?')
            ->assertSee('Setuju')
            ->assertSee('Tidak Setuju')
            ->assertSee('Kirim Suara')
            ->assertSee('name="voting_option_id"', false)
            ->assertSee(route('voting.vote', $voting), false)
            ->assertViewHas('canVote', true)
            ->assertViewHas('hasVoted', false)
            ->assertViewHas('canViewResults', false);

        $this->actingAs($voter)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHas('status', 'Suara Anda berhasil disimpan.');

        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('votes', [
            'voting_id' => $voting->id,
            'voting_option_id' => $options['yes']->id,
            'user_id' => $voter->id,
        ]);
        $this->assertTrue($voting->hasVotedBy($voter));

        $this->actingAs($voter)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Suara Anda berhasil disimpan.')
            ->assertSee('Anda sudah memberikan suara pada voting ini.')
            ->assertSee('Pilihan Anda:')
            ->assertViewHas('canVote', false)
            ->assertViewHas('hasVoted', true);
    }

    public function test_user_cannot_submit_a_second_vote(): void
    {
        $voter = $this->createVoter();
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $this->actingAs($voter)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $voting));

        $this->actingAs($voter)
            ->from(route('voting.show', $voting))
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['no']->id,
            ])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHasErrors([
                'voting' => 'Anda sudah memberikan suara pada voting ini.',
            ]);

        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('votes', [
            'voting_id' => $voting->id,
            'voting_option_id' => $options['yes']->id,
            'user_id' => $voter->id,
        ]);
    }

    public function test_voting_service_rejects_a_duplicate_vote_atomically(): void
    {
        $voter = $this->createVoter();
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);
        $service = app(VotingService::class);

        $service->castVote($voting, $voter, $options['yes']->id);

        try {
            $service->castVote($voting, $voter, $options['no']->id);
            $this->fail('Suara kedua seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Anda sudah memberikan suara pada voting ini.'],
                $exception->errors()['voting']
            );
        }

        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('votes', [
            'voting_id' => $voting->id,
            'voting_option_id' => $options['yes']->id,
            'user_id' => $voter->id,
        ]);
    }

    public function test_pembina_and_super_user_cannot_vote_even_when_given_the_permission(): void
    {
        $voting = $this->createVoting();
        $options = $this->createOptions($voting);

        $pembina = $this->createUserWithPermissions(
            ['voting.view', 'voting.vote', 'voting.result'],
            ['name' => 'Pembina Pengujian'],
            'Pembina'
        );

        $this->actingAs($pembina)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Anda tidak memiliki hak suara pada voting ini.')
            ->assertViewHas('canVote', false);

        $this->actingAs($pembina)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertForbidden();

        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.vote', 'voting.result'],
            ['name' => 'Super User Pengujian', 'position' => 'Ketua'],
            'Super User'
        );

        $this->actingAs($superUser)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertSee('Anda tidak memiliki hak suara pada voting ini.')
            ->assertViewHas('canVote', false)
            ->assertViewHas('canViewResults', false);

        $this->actingAs($superUser)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $options['yes']->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_vote_is_rejected_before_the_voting_starts_or_after_it_ends(): void
    {
        $voter = $this->createVoter();

        $upcoming = $this->createVoting([
            'title' => 'Voting Akan Datang Uji',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addWeek(),
        ]);
        $upcomingOptions = $this->createOptions($upcoming);

        $this->actingAs($voter)
            ->get(route('voting.show', $upcoming))
            ->assertOk()
            ->assertSee('Voting belum dimulai.')
            ->assertViewHas('canVote', false);

        $this->actingAs($voter)
            ->from(route('voting.show', $upcoming))
            ->post(route('voting.vote', $upcoming), [
                'voting_option_id' => $upcomingOptions['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $upcoming))
            ->assertSessionHasErrors([
                'voting' => 'Voting belum dimulai atau sudah berakhir.',
            ]);

        $ended = $this->createVoting([
            'title' => 'Voting Berakhir Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'active',
        ]);
        $endedOptions = $this->createOptions($ended);

        $this->actingAs($voter)
            ->get(route('voting.show', $ended))
            ->assertOk()
            ->assertSee('Voting telah berakhir.')
            ->assertViewHas('canVote', false);

        $this->actingAs($voter)
            ->from(route('voting.show', $ended))
            ->post(route('voting.vote', $ended), [
                'voting_option_id' => $endedOptions['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $ended))
            ->assertSessionHasErrors([
                'voting' => 'Voting belum dimulai atau sudah berakhir.',
            ]);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_vote_requires_a_valid_option_from_the_same_voting(): void
    {
        $voter = $this->createVoter();
        $voting = $this->createVoting(['title' => 'Voting Utama Uji']);
        $this->createOptions($voting);

        $otherVoting = $this->createVoting(['title' => 'Voting Lain Uji']);
        $otherOptions = $this->createOptions($otherVoting);

        $this->actingAs($voter)
            ->from(route('voting.show', $voting))
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $otherOptions['yes']->id,
            ])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHasErrors([
                'voting_option_id' => 'Pilihan jawaban tidak valid untuk voting ini.',
            ]);

        $this->actingAs($voter)
            ->from(route('voting.show', $voting))
            ->post(route('voting.vote', $voting), [])
            ->assertRedirect(route('voting.show', $voting))
            ->assertSessionHasErrors([
                'voting_option_id' => 'Pilih salah satu jawaban sebelum mengirim suara.',
            ]);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_voting_creator_can_see_interim_results(): void
    {
        $pengurusRole = $this->createRoleWithPermissions('Pengurus', [
            'voting.view',
            'voting.create',
            'voting.vote',
            'voting.result',
        ]);

        $ketua = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Ketua Pembuat',
            'position' => 'Ketua',
        ]);

        $wakil = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Wakil Pembuat',
            'position' => 'Wakil Ketua',
        ]);

        foreach ([[$ketua, 'Voting Ketua'], [$wakil, 'Voting Wakil']] as [$creator, $title]) {
            $voting = $this->createVoting([
                'user_id' => $creator->id,
                'title' => $title,
            ]);
            $options = $this->createOptions($voting);

            $this->seedVote($voting, $options['yes']);
            $this->seedVote($voting, $options['yes']);
            $this->seedVote($voting, $options['no']);

            $this->actingAs($creator)
                ->get(route('voting.show', $voting))
                ->assertOk()
                ->assertSee('Rekap suara sementara')
                ->assertSee('Hasil sementara')
                ->assertSee('2 suara')
                ->assertSee('67%')
                ->assertSee($creator->name)
                ->assertViewHas('canViewResults', true);
        }
    }

    public function test_other_ketua_and_wakil_ketua_cannot_see_interim_results(): void
    {
        $pengurusRole = $this->createRoleWithPermissions('Pengurus', [
            'voting.view',
            'voting.create',
            'voting.vote',
            'voting.result',
        ]);

        $creator = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Ketua Pembuat Tunggal',
            'position' => 'Ketua',
        ]);

        $voting = $this->createVoting([
            'user_id' => $creator->id,
            'title' => 'Voting Hasil Sementara Pemimpin Lain',
        ]);
        $options = $this->createOptions($voting);

        $this->seedVote($voting, $options['yes']);
        $this->seedVote($voting, $options['yes']);
        $this->seedVote($voting, $options['no']);

        $otherKetua = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Ketua Lain',
            'position' => 'Ketua',
        ]);

        $otherWakil = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Wakil Lain',
            'position' => 'Wakil Ketua',
        ]);

        $plainPengurus = User::factory()->forRole($pengurusRole)->create([
            'name' => 'Pengurus Biasa',
            'position' => null,
        ]);

        foreach ([$otherKetua, $otherWakil, $plainPengurus] as $otherLeader) {
            $this->actingAs($otherLeader)
                ->get(route('voting.show', $voting))
                ->assertOk()
                ->assertDontSee('Rekap suara sementara')
                ->assertDontSee('2 suara')
                ->assertDontSee('67%')
                ->assertViewHas('canViewResults', false)
                ->assertViewHas('results', null);
        }
    }

    public function test_super_user_and_pembina_cannot_see_interim_results(): void
    {
        $creator = User::factory()->create(['name' => 'Ketua Pembuat Lain']);

        $voting = $this->createVoting([
            'user_id' => $creator->id,
            'title' => 'Voting Hasil Sementara Super User Pembina',
        ]);
        $options = $this->createOptions($voting);

        $this->seedVote($voting, $options['yes']);
        $this->seedVote($voting, $options['no']);

        $pembina = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Pembina Hasil Sementara'],
            'Pembina'
        );

        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Super User Hasil Sementara', 'position' => 'Ketua'],
            'Super User'
        );

        foreach ([$pembina, $superUser] as $restricted) {
            $this->actingAs($restricted)
                ->get(route('voting.show', $voting))
                ->assertOk()
                ->assertDontSee('Rekap suara sementara')
                ->assertDontSee('1 suara')
                ->assertDontSee('50%')
                ->assertViewHas('canViewResults', false)
                ->assertViewHas('results', null);
        }

        foreach ([$pembina, $superUser] as $restricted) {
            $assignedVoting = $this->createVoting([
                'user_id' => $restricted->id,
                'title' => 'Voting Pembuat Tidak Berwenang '.$restricted->name,
            ]);
            $this->createOptions($assignedVoting);

            $this->actingAs($restricted)
                ->get(route('voting.show', $assignedVoting))
                ->assertOk()
                ->assertViewHas('canViewResults', false)
                ->assertViewHas('results', null);
        }
    }

    public function test_creator_without_voting_result_permission_cannot_see_interim_results(): void
    {
        $leader = $this->createUserWithPermissions(
            ['voting.view', 'voting.create', 'voting.vote'],
            ['name' => 'Ketua Tanpa Izin Hasil', 'position' => 'Ketua'],
            'Pengurus'
        );

        $voting = $this->createVoting([
            'user_id' => $leader->id,
            'title' => 'Voting Pembuat Tanpa Izin Hasil',
        ]);
        $options = $this->createOptions($voting);
        $this->seedVote($voting, $options['yes']);

        $this->actingAs($leader)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertDontSee('Rekap suara sementara')
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);
    }

    public function test_pembina_can_see_final_results_after_the_voting_closes_or_ends(): void
    {
        $closed = $this->createVoting([
            'title' => 'Voting Ditutup Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);
        $closedOptions = $this->createOptions($closed);
        $this->seedVote($closed, $closedOptions['yes']);
        $this->seedVote($closed, $closedOptions['yes']);
        $this->seedVote($closed, $closedOptions['no']);

        $ended = $this->createVoting([
            'title' => 'Voting Berakhir Alami Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'active',
        ]);
        $endedOptions = $this->createOptions($ended);
        $this->seedVote($ended, $endedOptions['yes']);

        $pembina = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Pembina Hasil Akhir'],
            'Pembina'
        );

        foreach ([$closed, $ended] as $voting) {
            $this->actingAs($pembina)
                ->get(route('voting.show', $voting))
                ->assertOk()
                ->assertSee('Rekap suara akhir')
                ->assertSee('Hasil akhir')
                ->assertViewHas('canViewResults', true)
                ->assertViewHas('results', fn (?array $results): bool => $results !== null);
        }

        $this->actingAs($pembina)
            ->get(route('voting.show', $closed))
            ->assertSee('2 suara')
            ->assertSee('67%');
    }

    public function test_final_results_require_voting_result_permission_and_super_user_may_see_them(): void
    {
        $voting = $this->createVoting([
            'title' => 'Voting Hasil Akhir Izin Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);
        $options = $this->createOptions($voting);
        $this->seedVote($voting, $options['yes']);
        $this->seedVote($voting, $options['no']);

        $anggota = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Anggota Hasil Akhir'],
            'Anggota Hasil Akhir'
        );

        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Super User Hasil Akhir'],
            'Super User'
        );

        $withoutResult = $this->createUserWithPermissions(
            ['voting.view'],
            ['name' => 'Tanpa Izin Hasil'],
            'Tanpa Izin Hasil'
        );

        foreach ([$anggota, $superUser] as $authorized) {
            $this->actingAs($authorized)
                ->get(route('voting.show', $voting))
                ->assertOk()
                ->assertSee('Rekap suara akhir')
                ->assertSee('1 suara')
                ->assertSee('50%')
                ->assertViewHas('canViewResults', true);
        }

        $this->actingAs($withoutResult)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertDontSee('Rekap suara akhir')
            ->assertDontSee('50%')
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);
    }

    public function test_super_user_does_not_get_result_access_without_the_permission(): void
    {
        $voting = $this->createVoting([
            'title' => 'Voting Super User Tanpa Izin Hasil',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
            'status' => 'closed',
        ]);
        $options = $this->createOptions($voting);
        $this->seedVote($voting, $options['yes']);

        $superUser = $this->createUserWithPermissions(
            ['voting.view'],
            ['name' => 'Super User Tanpa Izin Hasil'],
            'Super User'
        );

        $this->actingAs($superUser)
            ->get(route('voting.show', $voting))
            ->assertOk()
            ->assertDontSee('Rekap suara akhir')
            ->assertDontSee('100%')
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);
    }

    public function test_voting_index_links_to_the_voting_detail_and_vote_form(): void
    {
        $voter = $this->createVoter();
        $voting = $this->createVoting(['title' => 'Voting Tautan Detail Uji']);
        $this->createOptions($voting);

        $this->actingAs($voter)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('Voting Tautan Detail Uji')
            ->assertSee(route('voting.show', $voting), false)
            ->assertSee('Beri Suara');
    }

    /**
     * Create an open voting.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createVoting(array $attributes = []): Voting
    {
        return Voting::factory()->create(array_merge([
            'title' => 'Voting Pengujian Suara',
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
                'description' => 'Menyetujui usulan.',
            ]),
            'no' => VotingOption::factory()->forVoting($voting)->create([
                'name' => 'Tidak Setuju',
                'description' => 'Tidak menyetujui usulan.',
            ]),
            'abstain' => VotingOption::factory()->forVoting($voting)->create([
                'name' => 'Abstain',
                'description' => 'Tidak memberikan pilihan.',
            ]),
        ];
    }

    /**
     * Create an active Anggota who may vote and see final results.
     */
    private function createVoter(): User
    {
        return $this->createUserWithPermissions(
            ['voting.view', 'voting.vote', 'voting.result'],
            ['name' => 'Anggota Pemilih Uji'],
            'Anggota'
        );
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
