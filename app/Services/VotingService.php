<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VotingService
{
    /**
     * Determine whether the user may vote in the given voting right now.
     */
    public function canVote(Voting $voting, User $user): bool
    {
        return $voting->canBeVotedBy($user);
    }

    /**
     * Determine whether the user has already voted in the given voting.
     */
    public function hasVoted(Voting $voting, User $user): bool
    {
        return $voting->hasVotedBy($user);
    }

    /**
     * Determine whether the user may create a voting.
     */
    public function canCreateVoting(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('voting.create')
            && $user->isKetuaOrWakilKetua();
    }

    /**
     * Create a voting with its options.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function createVoting(User $user, array $data): Voting
    {
        if (! $this->canCreateVoting($user)) {
            throw new AuthorizationException(__('Anda tidak berwenang membuat voting.'));
        }

        return DB::transaction(function () use ($user, $data): Voting {
            $voting = Voting::create([
                'user_id' => $user->getKey(),
                'discussion_id' => $data['discussion_id'] ?? null,
                'title' => $data['title'],
                'question' => $data['question'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => 'active',
            ]);

            $voting->options()->createMany(
                array_map(fn (array $option): array => [
                    'name' => $option['name'],
                    'description' => $option['description'] ?? null,
                ], $data['options'])
            );

            return $voting;
        }, 3);
    }

    /**
     * Cast a vote for the given option.
     *
     * The unique constraint on (user_id, voting_id) is the final guard against
     * duplicate votes. `insertOrIgnore` makes the check atomic, so two
     * simultaneous requests cannot both create a vote.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function castVote(Voting $voting, User $user, int $votingOptionId): Vote
    {
        $this->ensureUserMayVote($user);

        return DB::transaction(function () use ($voting, $user, $votingOptionId): Vote {
            $lockedVoting = Voting::query()
                ->whereKey($voting->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedVoting->isOpen()) {
                throw ValidationException::withMessages([
                    'voting' => __('Voting belum dimulai atau sudah berakhir.'),
                ]);
            }

            $optionExists = $lockedVoting->options()
                ->whereKey($votingOptionId)
                ->exists();

            if (! $optionExists) {
                throw ValidationException::withMessages([
                    'voting_option_id' => __('Pilihan jawaban tidak valid untuk voting ini.'),
                ]);
            }

            $now = now();

            $inserted = DB::table('votes')->insertOrIgnore([
                'voting_id' => $lockedVoting->getKey(),
                'voting_option_id' => $votingOptionId,
                'user_id' => $user->getKey(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($inserted === 0) {
                throw ValidationException::withMessages([
                    'voting' => __('Anda sudah memberikan suara pada voting ini.'),
                ]);
            }

            return Vote::query()
                ->where('voting_id', $lockedVoting->getKey())
                ->where('user_id', $user->getKey())
                ->firstOrFail();
        }, 3);
    }

    /**
     * Determine whether the user may close the given voting.
     *
     * A Ketua may only close the voting they created. A Wakil Ketua acts as
     * the designated backup and may close an active voting. Super User,
     * Pembina, and other roles are never allowed to close a voting.
     */
    public function canCloseVoting(Voting $voting, User $user): bool
    {
        return $voting->status === 'active'
            && $user->isActive()
            && $user->hasPermission('voting.close')
            && $user->isKetuaOrWakilKetua()
            && ! $user->isSuperUser()
            && ($user->position === 'Wakil Ketua' || $voting->isCreatedBy($user));
    }

    /**
     * Close the given voting manually.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function closeVoting(Voting $voting, User $user): Voting
    {
        if (! $this->canCloseVoting($voting, $user)) {
            throw new AuthorizationException(__('Anda tidak berwenang menutup voting ini.'));
        }

        return DB::transaction(function () use ($voting): Voting {
            $lockedVoting = Voting::query()
                ->whereKey($voting->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVoting->status === 'closed') {
                throw ValidationException::withMessages([
                    'voting' => __('Voting sudah ditutup.'),
                ]);
            }

            $lockedVoting->update(['status' => 'closed']);

            return $lockedVoting;
        }, 3);
    }

    /**
     * Close every active voting whose end time has passed.
     *
     * @return int Number of votings closed.
     */
    public function closeExpiredVotings(): int
    {
        return Voting::query()
            ->where('status', 'active')
            ->where('ends_at', '<', now())
            ->update(['status' => 'closed']);
    }

    /**
     * Determine whether the user may view the result of the given voting.
     *
     * Interim results are restricted to the active Ketua or Wakil Ketua who
     * created the voting and holds the voting.result permission. No other
     * leader, the Super User, or the Pembina may see interim results.
     *
     * Once the voting is closed or its period has ended, every active user
     * with the voting.result permission may see the final result. This follows
     * the agreed permission rules rather than an automatic administrator role.
     */
    public function canViewResults(Voting $voting, User $user): bool
    {
        if (! $user->isActive() || ! $user->hasPermission('voting.result')) {
            return false;
        }

        if ($voting->isClosed()) {
            return true;
        }

        return $voting->isOpen()
            && $voting->isCreatedBy($user)
            && $user->isKetuaOrWakilKetua()
            && ! $user->isSuperUser()
            && $user->role?->name !== 'Pembina';
    }

    /**
     * Build the result summary for the given voting.
     *
     * @return array{options: \Illuminate\Support\Collection<int, \App\Models\VotingOption>, total_votes: int}
     */
    public function results(Voting $voting): array
    {
        $options = $voting->options()
            ->withCount('votes')
            ->orderBy('id')
            ->get();

        return [
            'options' => $options,
            'total_votes' => (int) $options->sum('votes_count'),
        ];
    }

    /**
     * Ensure the user is allowed to cast a vote by role and permission.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    private function ensureUserMayVote(User $user): void
    {
        if (
            ! $user->isActive()
            || ! $user->hasPermission('voting.vote')
            || $user->isSuperUser()
            || $user->role?->name === 'Pembina'
        ) {
            throw new AuthorizationException(__('Anda tidak memiliki hak suara pada voting ini.'));
        }
    }
}
