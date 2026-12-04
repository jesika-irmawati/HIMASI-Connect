<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use App\Models\Voting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class VotingCreateTest extends TestCase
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

    public function test_voting_create_routes_are_registered_at_expected_paths(): void
    {
        $this->assertTrue(Route::has('voting.create'));
        $this->assertTrue(Route::has('voting.store'));
        $this->assertSame(url('/voting/create'), route('voting.create'));
        $this->assertSame(url('/voting'), route('voting.store'));
    }

    public function test_guest_cannot_open_the_voting_form_or_create_a_voting(): void
    {
        $this->get(route('voting.create'))
            ->assertRedirect(route('auth.login'));

        $this->post(route('voting.store'), $this->validPayload())
            ->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_inactive_user_is_logged_out_and_redirected_from_voting_creation(): void
    {
        $user = User::factory()->inactive()->create(['position' => 'Ketua']);

        $this->actingAs($user)
            ->get(route('voting.create'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_user_without_voting_create_permission_is_forbidden(): void
    {
        $user = $this->createUserWithPermissions(['voting.view'], [], 'Anggota');

        $this->actingAs($user)
            ->get(route('voting.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('voting.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_super_user_cannot_create_a_voting_even_with_the_permission(): void
    {
        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.create'],
            ['position' => 'Ketua'],
            'Super User'
        );

        $this->actingAs($superUser)
            ->get(route('voting.create'))
            ->assertForbidden();

        $this->actingAs($superUser)
            ->post(route('voting.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_pengurus_without_leadership_position_cannot_create_a_voting(): void
    {
        $user = $this->createUserWithPermissions(
            ['voting.view', 'voting.create'],
            ['position' => null],
            'Pengurus'
        );

        $this->actingAs($user)
            ->get(route('voting.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('voting.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_ketua_can_open_the_voting_creation_form(): void
    {
        $ketua = $this->createLeader('Ketua');

        $availableDiscussion = Discussion::factory()->create([
            'title' => 'Diskusi Tersedia Uji',
        ]);

        $linkedDiscussion = Discussion::factory()->create([
            'title' => 'Diskusi Sudah Voting Uji',
        ]);

        Voting::factory()->forDiscussion($linkedDiscussion)->create();

        $this->actingAs($ketua)
            ->get(route('voting.create'))
            ->assertOk()
            ->assertSee('Buat Voting Baru')
            ->assertSee(route('voting.store'), false)
            ->assertSee('name="options[0][name]"', false)
            ->assertSee('name="options[1][name]"', false)
            ->assertSee('Tambah Pilihan')
            ->assertSee('Diskusi Tersedia Uji')
            ->assertDontSee('Diskusi Sudah Voting Uji')
            ->assertSee('Hanya Ketua dan Wakil Ketua');
    }

    public function test_wakil_ketua_can_create_a_voting_with_options_and_a_related_discussion(): void
    {
        $wakil = $this->createLeader('Wakil Ketua');
        $discussion = Discussion::factory()->create();

        $payload = $this->validPayload([
            'title' => '  Voting Program Kerja  ',
            'question' => '  Apakah program kerja disetujui?  ',
            'discussion_id' => $discussion->id,
            'options' => [
                ['name' => '  Setuju  ', 'description' => '  Menyetujui usulan.  '],
                ['name' => 'Tidak Setuju', 'description' => ''],
                ['name' => '   ', 'description' => '   '],
            ],
        ]);

        $this->actingAs($wakil)
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.index'))
            ->assertSessionHas('status', 'Voting berhasil dibuat.');

        $voting = Voting::query()->firstOrFail();

        $this->assertSame('Voting Program Kerja', $voting->title);
        $this->assertSame('Apakah program kerja disetujui?', $voting->question);
        $this->assertSame('active', $voting->status);
        $this->assertSame($wakil->id, $voting->user_id);
        $this->assertTrue($voting->user->is($wakil));
        $this->assertSame($discussion->id, $voting->discussion_id);
        $this->assertTrue($voting->starts_at->equalTo(Carbon::parse($payload['starts_at'])));
        $this->assertTrue($voting->ends_at->equalTo(Carbon::parse($payload['ends_at'])));
        $this->assertTrue($voting->discussion->is($discussion));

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
        $this->assertDatabaseCount('votes', 0);

        $this->actingAs($wakil)
            ->get(route('voting.index'))
            ->assertOk()
            ->assertSee('Voting berhasil dibuat.')
            ->assertSee('Voting Program Kerja')
            ->assertSee('2 pilihan jawaban');
    }

    public function test_ketua_can_create_a_voting_without_a_related_discussion(): void
    {
        $ketua = $this->createLeader('Ketua');

        $payload = $this->validPayload(['discussion_id' => '']);

        $this->actingAs($ketua)
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.index'));

        $voting = Voting::query()->firstOrFail();

        $this->assertNull($voting->discussion_id);
        $this->assertSame($ketua->id, $voting->user_id);
        $this->assertTrue($voting->user->is($ketua));
        $this->assertSame(2, $voting->options()->count());
        $this->assertSame('active', $voting->status);
    }

    public function test_voting_creation_requires_core_fields_and_at_least_two_options(): void
    {
        $ketua = $this->createLeader('Ketua');

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), [])
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'title',
                'question',
                'starts_at',
                'ends_at',
                'options',
            ]);

        $this->assertDatabaseCount('votings', 0);

        $payload = $this->validPayload([
            'options' => [
                ['name' => 'Setuju', 'description' => null],
            ],
        ]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'options' => 'Voting harus memiliki minimal 2 pilihan jawaban.',
            ]);

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_option_names_must_be_unique_ignoring_case(): void
    {
        $ketua = $this->createLeader('Ketua');

        $payload = $this->validPayload([
            'options' => [
                ['name' => 'Setuju', 'description' => null],
                ['name' => 'setuju', 'description' => null],
            ],
        ]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'options.0.name' => 'Nama pilihan tidak boleh sama.',
                'options.1.name' => 'Nama pilihan tidak boleh sama.',
            ]);

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $ketua = $this->createLeader('Ketua');

        $payload = $this->validPayload([
            'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'ends_at' => 'Waktu selesai harus setelah waktu mulai.',
            ]);

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_voting_cannot_have_more_than_ten_options(): void
    {
        $ketua = $this->createLeader('Ketua');

        $options = [];

        for ($index = 1; $index <= 11; $index++) {
            $options[] = [
                'name' => sprintf('Pilihan %02d', $index),
                'description' => null,
            ];
        }

        $payload = $this->validPayload(['options' => $options]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'options' => 'Voting tidak boleh memiliki lebih dari 10 pilihan jawaban.',
            ]);

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_discussion_can_only_be_linked_to_one_voting(): void
    {
        $ketua = $this->createLeader('Ketua');
        $discussion = Discussion::factory()->create();

        Voting::factory()->forDiscussion($discussion)->create();

        $payload = $this->validPayload(['discussion_id' => $discussion->id]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'discussion_id' => 'Diskusi tersebut sudah memiliki voting.',
            ]);

        $this->assertDatabaseCount('votings', 1);
    }

    public function test_related_discussion_must_exist(): void
    {
        $ketua = $this->createLeader('Ketua');

        $payload = $this->validPayload(['discussion_id' => 999999]);

        $this->actingAs($ketua)
            ->from(route('voting.create'))
            ->post(route('voting.store'), $payload)
            ->assertRedirect(route('voting.create'))
            ->assertSessionHasErrors([
                'discussion_id' => 'Diskusi terkait tidak ditemukan.',
            ]);

        $this->assertDatabaseCount('votings', 0);
    }

    public function test_create_voting_button_is_only_visible_to_ketua_and_wakil_ketua(): void
    {
        $role = $this->createRoleWithPermissions('Pengurus', [
            'voting.view',
            'voting.create',
        ]);

        $ketua = User::factory()->forRole($role)->create(['position' => 'Ketua']);
        $wakil = User::factory()->forRole($role)->create(['position' => 'Wakil Ketua']);
        $pengurus = User::factory()->forRole($role)->create(['position' => null]);

        $superUser = $this->createUserWithPermissions(
            ['voting.view', 'voting.create'],
            [],
            'Super User'
        );

        $anggota = $this->createUserWithPermissions(['voting.view'], [], 'Anggota');

        foreach ([$ketua, $wakil] as $leader) {
            $this->actingAs($leader)
                ->get(route('voting.index'))
                ->assertOk()
                ->assertSee('Buat Voting')
                ->assertSee(route('voting.create'), false);
        }

        foreach ([$pengurus, $superUser, $anggota] as $nonLeader) {
            $this->actingAs($nonLeader)
                ->get(route('voting.index'))
                ->assertOk()
                ->assertDontSee('Buat Voting')
                ->assertDontSee(route('voting.create'), false);
        }
    }

    /**
     * Create an active Pengurus user with a leadership position.
     */
    private function createLeader(string $position): User
    {
        return $this->createUserWithPermissions(
            ['voting.view', 'voting.create'],
            ['name' => $position.' Uji', 'position' => $position],
            'Pengurus'
        );
    }

    /**
     * Build a valid voting creation payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Voting Pengujian',
            'question' => 'Apakah usulan pengujian disetujui?',
            'starts_at' => now()->addHour()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'options' => [
                ['name' => 'Setuju', 'description' => 'Menyetujui usulan.'],
                ['name' => 'Tidak Setuju', 'description' => 'Tidak menyetujui usulan.'],
            ],
        ], $overrides);
    }
}
