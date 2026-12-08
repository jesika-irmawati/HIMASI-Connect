<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Voting;
use App\Models\VotingOption;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_from_representative_protected_routes(): void
    {
        [$voting, $option] = $this->makeVotingWithOption();

        $this->get(route('admin.users.index'))->assertRedirect(route('auth.login'));
        $this->get(route('admin.roles.index'))->assertRedirect(route('auth.login'));

        $this->post(route('voting.store'), $this->validVotingPayload())
            ->assertRedirect(route('auth.login'));

        $this->post(route('voting.vote', $voting), [
            'voting_option_id' => $option->id,
        ])->assertRedirect(route('auth.login'));

        $this->patch(route('voting.close', $voting))->assertRedirect(route('auth.login'));

        $this->assertDatabaseCount('votings', 1);
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_inactive_authenticated_user_is_logged_out_from_representative_protected_routes(): void
    {
        $inactive = $this->user('Pengurus', [
            'position' => 'Ketua',
            'is_active' => false,
        ]);

        $this->actingAs($inactive)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('error', __('auth.inactive'));

        $this->assertGuest();
    }

    public function test_active_user_without_permission_gets_403_for_representative_routes(): void
    {
        $anggota = $this->user('Anggota');
        $pembina = $this->user('Pembina');
        $announcement = $this->createAnnouncementDraft();

        $this->actingAs($anggota)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($pembina)
            ->patch(route('announcements.publish', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'draft',
        ]);
    }

    public function test_admin_role_management_matrix_by_system_role(): void
    {
        $superUser = $this->user('Super User');
        $pengurus = $this->pengurus('Sekretaris');
        $anggota = $this->user('Anggota');
        $pembina = $this->user('Pembina');

        $this->actingAs($superUser)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($superUser)->get(route('admin.roles.index'))->assertOk();

        foreach ([$pengurus, $anggota, $pembina] as $forbiddenUser) {
            $this->actingAs($forbiddenUser)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($forbiddenUser)->get(route('admin.roles.index'))->assertForbidden();
        }
    }

    public function test_voting_create_store_is_restricted_by_permission_and_pengurus_position(): void
    {
        $ketua = $this->pengurus('Ketua');
        $wakil = $this->pengurus('Wakil Ketua');
        $pengurusBiasa = $this->pengurus('Sekretaris');
        $anggota = $this->user('Anggota');
        $pembina = $this->user('Pembina');
        $superUser = $this->user('Super User', ['position' => 'Ketua']);

        $this->actingAs($ketua)
            ->get(route('voting.create'))
            ->assertOk();

        $this->actingAs($ketua)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Ketua',
            ]))
            ->assertRedirect(route('voting.index'));

        $this->assertDatabaseHas('votings', [
            'title' => 'Voting Ketua',
            'user_id' => $ketua->id,
        ]);

        $this->actingAs($wakil)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Wakil',
            ]))
            ->assertRedirect(route('voting.index'));

        $this->assertDatabaseHas('votings', [
            'title' => 'Voting Wakil',
            'user_id' => $wakil->id,
        ]);

        $this->actingAs($pengurusBiasa)
            ->get(route('voting.create'))
            ->assertForbidden();

        $this->actingAs($pengurusBiasa)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Pengurus Biasa',
            ]))
            ->assertForbidden();

        $this->actingAs($anggota)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Anggota',
            ]))
            ->assertForbidden();

        $this->actingAs($pembina)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Pembina',
            ]))
            ->assertForbidden();

        $this->actingAs($superUser)
            ->get(route('voting.create'))
            ->assertForbidden();

        $this->actingAs($superUser)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Super User',
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('votings', ['title' => 'Voting Pengurus Biasa']);
        $this->assertDatabaseMissing('votings', ['title' => 'Voting Anggota']);
        $this->assertDatabaseMissing('votings', ['title' => 'Voting Pembina']);
        $this->assertDatabaseMissing('votings', ['title' => 'Voting Super User']);
        $this->assertDatabaseCount('votings', 2);
    }

    public function test_voting_vote_is_restricted_by_permission_and_domain_role_rules(): void
    {
        [$voting, $option] = $this->makeVotingWithOption();

        $anggota = $this->user('Anggota');
        $pengurusBiasa = $this->pengurus('Sekretaris');
        $pembina = $this->user('Pembina');
        $superUser = $this->user('Super User');

        $this->actingAs($anggota)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $option->id,
            ])
            ->assertRedirect(route('voting.show', $voting));

        $this->assertDatabaseHas('votes', [
            'voting_id' => $voting->id,
            'user_id' => $anggota->id,
            'voting_option_id' => $option->id,
        ]);

        $this->actingAs($pengurusBiasa)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $option->id,
            ])
            ->assertRedirect(route('voting.show', $voting));

        $this->assertDatabaseHas('votes', [
            'voting_id' => $voting->id,
            'user_id' => $pengurusBiasa->id,
            'voting_option_id' => $option->id,
        ]);

        $this->actingAs($pembina)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $option->id,
            ])
            ->assertForbidden();

        $this->actingAs($superUser)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $option->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('votes', [
            'voting_id' => $voting->id,
            'user_id' => $pembina->id,
        ]);
        $this->assertDatabaseMissing('votes', [
            'voting_id' => $voting->id,
            'user_id' => $superUser->id,
        ]);
        $this->assertDatabaseCount('votes', 2);
    }

    public function test_voting_close_is_restricted_by_permission_position_and_ownership(): void
    {
        $ownerKetua = $this->pengurus('Ketua');
        $wakil = $this->pengurus('Wakil Ketua');
        $otherKetua = $this->pengurus('Ketua');
        $pengurusBiasa = $this->pengurus('Sekretaris');
        $pembina = $this->user('Pembina');
        $superUser = $this->user('Super User');

        $votingOwnedByKetua = $this->makeVoting($ownerKetua);
        $votingForWakil = $this->makeVoting($ownerKetua);
        $votingForOtherKetua = $this->makeVoting($ownerKetua);
        $votingForPengurusBiasa = $this->makeVoting($ownerKetua);
        $votingForPembina = $this->makeVoting($ownerKetua);
        $votingForSuperUser = $this->makeVoting($ownerKetua);

        $this->actingAs($ownerKetua)
            ->patch(route('voting.close', $votingOwnedByKetua))
            ->assertRedirect(route('voting.show', $votingOwnedByKetua));
        $this->assertSame('closed', $votingOwnedByKetua->fresh()->status);

        $this->actingAs($wakil)
            ->patch(route('voting.close', $votingForWakil))
            ->assertRedirect(route('voting.show', $votingForWakil));
        $this->assertSame('closed', $votingForWakil->fresh()->status);

        $this->actingAs($otherKetua)
            ->patch(route('voting.close', $votingForOtherKetua))
            ->assertForbidden();
        $this->assertSame('active', $votingForOtherKetua->fresh()->status);

        $this->actingAs($pengurusBiasa)
            ->patch(route('voting.close', $votingForPengurusBiasa))
            ->assertForbidden();
        $this->assertSame('active', $votingForPengurusBiasa->fresh()->status);

        $this->actingAs($pembina)
            ->patch(route('voting.close', $votingForPembina))
            ->assertForbidden();
        $this->assertSame('active', $votingForPembina->fresh()->status);

        $this->assertTrue($superUser->hasPermission('voting.close'));

        $this->actingAs($superUser)
            ->patch(route('voting.close', $votingForSuperUser))
            ->assertForbidden();
        $this->assertSame('active', $votingForSuperUser->fresh()->status);
    }

    public function test_voting_result_visibility_follows_permission_position_and_timing(): void
    {
        $ownerKetua = $this->pengurus('Ketua');
        $otherKetua = $this->pengurus('Ketua');
        $wakil = $this->pengurus('Wakil Ketua');
        $pembina = $this->user('Pembina');
        $superUser = $this->user('Super User');
        $anggota = $this->user('Anggota');

        $openVoting = $this->makeVoting($ownerKetua, [
            'title' => 'Voting Terbuka',
            'status' => 'active',
            'starts_at' => Carbon::now()->subHour(),
            'ends_at' => Carbon::now()->addHour(),
        ]);
        $option = $this->attachOption($openVoting, 'Setuju');

        $this->actingAs($ownerKetua)
            ->get(route('voting.show', $openVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', true)
            ->assertViewHas('results', fn ($results): bool => is_array($results)
                && collect($results['options'])->contains(fn (VotingOption $resultOption): bool => $resultOption->is($option)
                    && $resultOption->votes_count === 0));

        $this->actingAs($wakil)
            ->get(route('voting.show', $openVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);

        $this->actingAs($otherKetua)
            ->get(route('voting.show', $openVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);

        $this->actingAs($pembina)
            ->get(route('voting.show', $openVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);

        $this->actingAs($superUser)
            ->get(route('voting.show', $openVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', false)
            ->assertViewHas('results', null);

        $closedVoting = $this->makeVoting($ownerKetua, [
            'title' => 'Voting Selesai',
            'status' => 'closed',
            'starts_at' => Carbon::now()->subDay(),
            'ends_at' => Carbon::now()->subHour(),
        ]);
        $closedOption = $this->attachOption($closedVoting, 'Setuju');

        $this->actingAs($pembina)
            ->get(route('voting.show', $closedVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', true)
            ->assertViewHas('results', fn ($results): bool => is_array($results)
                && (int) $results['total_votes'] === 0
                && collect($results['options'])->contains(fn (VotingOption $resultOption): bool => $resultOption->is($closedOption)));

        $this->actingAs($superUser)
            ->get(route('voting.show', $closedVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', true)
            ->assertViewHas('results', fn ($results): bool => is_array($results)
                && collect($results['options'])->contains(fn (VotingOption $resultOption): bool => $resultOption->is($closedOption)));

        $this->actingAs($anggota)
            ->get(route('voting.show', $closedVoting))
            ->assertOk()
            ->assertViewHas('canViewResults', true)
            ->assertViewHas('results', fn ($results): bool => is_array($results));
    }

    public function test_direct_sensitive_write_requests_are_blocked_for_unauthorized_roles(): void
    {
        $anggota = $this->user('Anggota');
        $pembina = $this->user('Pembina');
        $pengurusBiasa = $this->pengurus('Sekretaris');
        $ownerKetua = $this->pengurus('Ketua');
        $superUser = $this->user('Super User');

        $announcement = $this->createAnnouncementDraft();
        $targetRole = Role::query()->where('name', 'Anggota')->firstOrFail();
        [$voting, $option] = $this->makeVotingWithOption($ownerKetua);

        $this->actingAs($anggota)
            ->post(route('admin.users.store'), [
                'name' => 'User Ilegal',
                'email' => 'ilegal@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role_id' => $targetRole->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'ilegal@example.com']);

        $this->actingAs($anggota)
            ->delete(route('admin.roles.destroy', $targetRole))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $targetRole->id]);

        $this->actingAs($pembina)
            ->patch(route('announcements.publish', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'draft',
        ]);

        $this->actingAs($pengurusBiasa)
            ->post(route('voting.store'), $this->validVotingPayload([
                'title' => 'Voting Tidak Sah',
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('votings', ['title' => 'Voting Tidak Sah']);

        $this->assertTrue($superUser->hasPermission('voting.close'));

        $this->actingAs($superUser)
            ->patch(route('voting.close', $voting))
            ->assertForbidden();

        $this->assertSame('active', $voting->fresh()->status);

        $this->actingAs($pembina)
            ->post(route('voting.vote', $voting), [
                'voting_option_id' => $option->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('votes', 0);
    }

    /**
     * Create a user for a seeded system role.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function user(string $roleName, array $attributes = []): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->for($role)->create($attributes);
    }

    /**
     * Create a Pengurus user with a specific position.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function pengurus(string $position, array $attributes = []): User
    {
        return $this->user('Pengurus', array_merge([
            'position' => $position,
        ], $attributes));
    }

    /**
     * Build a valid voting payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validVotingPayload(array $overrides = []): array
    {
        $startsAt = Carbon::now()->addHour()->startOfMinute();
        $endsAt = $startsAt->copy()->addDay();

        return array_merge([
            'title' => 'Voting Rencana Kerja',
            'question' => 'Apakah rencana kerja disetujui?',
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
            'options' => [
                ['name' => 'Setuju', 'description' => 'Ya'],
                ['name' => 'Tidak setuju', 'description' => 'Tidak'],
            ],
        ], $overrides);
    }

    /**
     * Create an open voting owned by a leader.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function makeVoting(?User $owner = null, array $attributes = []): Voting
    {
        $owner ??= $this->pengurus('Ketua');

        return Voting::query()->create(array_merge([
            'user_id' => $owner->id,
            'title' => 'Voting Uji',
            'question' => 'Apakah voting ini disetujui?',
            'starts_at' => Carbon::now()->subHour(),
            'ends_at' => Carbon::now()->addHour(),
            'status' => 'active',
        ], $attributes));
    }

    /**
     * Create an open voting with one option.
     *
     * @return array{0: Voting, 1: VotingOption}
     */
    private function makeVotingWithOption(?User $owner = null): array
    {
        $voting = $this->makeVoting($owner);
        $option = $this->attachOption($voting, 'Setuju');

        return [$voting, $option];
    }

    private function attachOption(Voting $voting, string $name): VotingOption
    {
        return $voting->options()->create([
            'name' => $name,
            'description' => null,
        ]);
    }

    private function createAnnouncementDraft(): \App\Models\Announcement
    {
        $author = $this->pengurus('Sekretaris');

        return \App\Models\Announcement::query()->create([
            'user_id' => $author->id,
            'title' => 'Pengumuman Draf',
            'content' => 'Isi pengumuman.',
            'category' => 'umum',
            'status' => 'draft',
            'is_pinned' => false,
        ]);
    }
}
