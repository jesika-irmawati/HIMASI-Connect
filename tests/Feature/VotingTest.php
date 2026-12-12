<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Models\VotingOption;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class VotingTest extends TestCase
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

    public function test_voting_route_is_registered_at_expected_path(): void
    {
        $this->assertTrue(Route::has('voting.index'));
        $this->assertSame(url('/voting'), route('voting.index'));
    }

    public function test_guest_cannot_access_voting_index(): void
    {
        $this->get(route('voting.index'))
            ->assertRedirect(route('auth.login'));

        $this->getJson(route('voting.index'))
            ->assertUnauthorized();
    }

    public function test_inactive_user_is_logged_out_and_redirected_from_voting(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_voting_view_permission_is_forbidden(): void
    {
        $user = $this->createUserWithPermissions(['forum.view']);

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertForbidden();
    }

    public function test_user_with_voting_view_permission_can_switch_between_active_and_history_tabs(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        $active = Voting::factory()->create([
            'title' => 'Voting Anggaran Uji',
            'question' => 'Apakah anggaran kegiatan disetujui?',
        ]);

        VotingOption::factory()->forVoting($active)->create();
        VotingOption::factory()->forVoting($active)->create();

        $closed = Voting::factory()->closed()->create([
            'title' => 'Voting Lama Uji',
        ]);

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('Voting HIMASI')
            ->assertSee('Voting Aktif')
            ->assertSee('Riwayat Voting')
            ->assertSee('Voting Anggaran Uji')
            ->assertSee('2 pilihan jawaban')
            ->assertSee('Aktif')
            ->assertDontSee('Voting Lama Uji')
            ->assertViewHas('tab', 'active')
            ->assertViewHas('activeTabCount', 1)
            ->assertViewHas('historyTabCount', 1);

        $this->actingAs($user)
            ->get(route('voting.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Voting Lama Uji')
            ->assertSee('Selesai')
            ->assertDontSee('Voting Anggaran Uji')
            ->assertViewHas('tab', 'history');
    }

    public function test_active_tab_includes_upcoming_votings_and_status_filter(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        Voting::factory()->create(['title' => 'Voting Berlangsung Uji']);
        Voting::factory()->upcoming()->create(['title' => 'Voting Akan Datang Uji']);
        Voting::factory()->create([
            'title' => 'Voting Berakhir Uji',
            'status' => 'active',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('Voting Berlangsung Uji')
            ->assertSee('Voting Akan Datang Uji')
            ->assertDontSee('Voting Berakhir Uji');

        $this->actingAs($user)
            ->get(route('voting.index', ['status' => 'open']))
            ->assertOk()
            ->assertSee('Voting Berlangsung Uji')
            ->assertDontSee('Voting Akan Datang Uji')
            ->assertDontSee('Voting Berakhir Uji')
            ->assertViewHas('status', 'open');

        $this->actingAs($user)
            ->get(route('voting.index', ['status' => 'upcoming']))
            ->assertOk()
            ->assertSee('Voting Akan Datang Uji')
            ->assertDontSee('Voting Berlangsung Uji')
            ->assertViewHas('status', 'upcoming');

        $this->actingAs($user)
            ->get(route('voting.index', ['status' => 'arsip']))
            ->assertOk()
            ->assertSee('Voting Berlangsung Uji')
            ->assertSee('Voting Akan Datang Uji')
            ->assertViewHas('status', null);
    }

    public function test_history_tab_shows_closed_and_ended_votings_from_newest_to_oldest(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        Voting::factory()->closed()->create([
            'title' => 'Riwayat Terbaru Uji',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subDay(),
        ]);

        Voting::factory()->create([
            'title' => 'Riwayat Berakhir Uji',
            'status' => 'active',
            'starts_at' => now()->subWeeks(2),
            'ends_at' => now()->subDays(2),
        ]);

        Voting::factory()->closed()->create([
            'title' => 'Riwayat Lama Uji',
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDays(5),
        ]);

        $this->actingAs($user)
            ->get(route('voting.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSeeInOrder([
                'Riwayat Terbaru Uji',
                'Riwayat Berakhir Uji',
                'Riwayat Lama Uji',
            ])
            ->assertViewHas('historyTabCount', 3);

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertDontSee('Riwayat Terbaru Uji')
            ->assertDontSee('Riwayat Berakhir Uji')
            ->assertDontSee('Riwayat Lama Uji');
    }

    public function test_voting_search_matches_title_and_question(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        Voting::factory()->create([
            'title' => 'Transparansi Anggaran',
            'question' => 'Bagaimana pendapat Anda?',
        ]);

        Voting::factory()->create([
            'title' => 'Kegiatan Sosial',
            'question' => 'Apakah transparansi dana kegiatan sudah memadai?',
        ]);

        Voting::factory()->create([
            'title' => 'Topik Tidak Relevan',
            'question' => 'Pertanyaan lain yang tidak berkaitan.',
        ]);

        $this->actingAs($user)
            ->get(route('voting.index', ['search' => 'transparansi']))
            ->assertOk()
            ->assertSee('Transparansi Anggaran')
            ->assertSee('Kegiatan Sosial')
            ->assertDontSee('Topik Tidak Relevan')
            ->assertViewHas('search', 'transparansi');
    }

    public function test_participation_filter_matches_the_users_votes(): void
    {
        $user = $this->createUserWithPermissions([
            'voting.view',
            'voting.vote',
        ]);

        $voted = Voting::factory()->create(['title' => 'Voting Sudah Dipilih Uji']);
        $notVoted = Voting::factory()->create(['title' => 'Voting Belum Dipilih Uji']);

        $option = VotingOption::factory()->forVoting($voted)->create();

        Vote::factory()
            ->forOption($option)
            ->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('voting.index', ['participation' => 'voted']))
            ->assertOk()
            ->assertSee('Voting Sudah Dipilih Uji')
            ->assertSee('Sudah memilih')
            ->assertDontSee('Voting Belum Dipilih Uji')
            ->assertViewHas('participation', 'voted');

        $this->actingAs($user)
            ->get(route('voting.index', ['participation' => 'not_voted']))
            ->assertOk()
            ->assertSee('Voting Belum Dipilih Uji')
            ->assertSee('Belum memilih')
            ->assertDontSee('Voting Sudah Dipilih Uji')
            ->assertViewHas('participation', 'not_voted');

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('1/2')
            ->assertSee('50%')
            ->assertSee('Anda telah memberikan suara pada 1 dari 2 voting');
    }

    public function test_participation_filter_and_vote_panel_respect_vote_permission(): void
    {
        $user = $this->createUserWithPermissions(
            ['voting.view', 'voting.result'],
            ['name' => 'Pembina Voting'],
            'Pembina'
        );

        Voting::factory()->create(['title' => 'Voting Pemantauan Satu']);
        Voting::factory()->create(['title' => 'Voting Pemantauan Dua']);

        $this->actingAs($user)
            ->get(route('voting.index', ['participation' => 'voted']))
            ->assertOk()
            ->assertSee('Voting Pemantauan Satu')
            ->assertSee('Voting Pemantauan Dua')
            ->assertSee('Status Partisipasi')
            ->assertSee('Anda berwenang melihat hasil voting')
            ->assertDontSee('name="participation"', false)
            ->assertDontSee('Status Partisipasi Anda')
            ->assertViewHas('participation', null)
            ->assertViewHas('canVote', false)
            ->assertViewHas('canSeeResults', true);
    }

    public function test_voting_index_is_paginated_and_preserves_the_search_query(): void
    {
        $user = $this->createUserWithPermissions(['voting.view']);

        for ($index = 1; $index <= 12; $index++) {
            Voting::factory()->create([
                'title' => sprintf('Voting Paginasi %02d', $index),
            ]);
        }

        $this->actingAs($user)
            ->get(route('voting.index', ['search' => 'Paginasi']))
            ->assertOk()
            ->assertSee('Voting Paginasi 01')
            ->assertSee('Voting Paginasi 10')
            ->assertDontSee('Voting Paginasi 11')
            ->assertDontSee('Voting Paginasi 12')
            ->assertSee('page=2', false)
            ->assertSee('search=Paginasi', false);

        $this->actingAs($user)
            ->get(route('voting.index', ['search' => 'Paginasi', 'page' => 2]))
            ->assertOk()
            ->assertSee('Voting Paginasi 11')
            ->assertSee('Voting Paginasi 12')
            ->assertDontSee('Voting Paginasi 01')
            ->assertDontSee('Voting Paginasi 10')
            ->assertSee('page=1', false)
            ->assertSee('search=Paginasi', false);
    }

    public function test_related_discussion_is_linked_when_the_user_can_view_the_forum(): void
    {
        $user = $this->createUserWithPermissions([
            'voting.view',
            'forum.view',
        ]);

        $discussion = Discussion::factory()->create(['title' => 'Diskusi Voting Uji']);

        Voting::factory()
            ->forDiscussion($discussion)
            ->create(['title' => 'Voting Dengan Diskusi Uji']);

        $this->actingAs($user)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('Voting Dengan Diskusi Uji')
            ->assertSee('Diskusi terkait')
            ->assertSee(route('forum.show', $discussion), false);
    }

    public function test_voting_navigation_link_is_available_to_authorized_users(): void
    {
        $authorized = $this->createUserWithPermissions(['voting.view']);

        $this->actingAs($authorized)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('voting.index').'"', false);

        $unauthorized = $this->createUserWithPermissions(['forum.view'], [], 'Pengurus');

        $this->actingAs($unauthorized)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('href="'.route('voting.index').'"', false);
    }
}
