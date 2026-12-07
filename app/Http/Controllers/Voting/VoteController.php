<?php

namespace App\Http\Controllers\Voting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Voting\StoreVoteRequest;
use App\Models\Voting;
use App\Services\NotificationService;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoteController extends Controller
{
    public function __construct(
        private readonly VotingService $votingService,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Display the voting detail, its vote form, and the visible results.
     */
    public function show(Request $request, Voting $voting): View
    {
        $user = $request->user();

        $voting->load([
            'user:id,name',
            'discussion:id,title',
            'options' => fn ($query) => $query->orderBy('id'),
        ]);

        $hasVoted = $this->votingService->hasVoted($voting, $user);
        $canViewResults = $this->votingService->canViewResults($voting, $user);

        return view('voting.show', [
            'voting' => $voting,
            'hasVoted' => $hasVoted,
            'canVote' => $this->votingService->canVote($voting, $user),
            'canClose' => $this->votingService->canCloseVoting($voting, $user),
            'canViewResults' => $canViewResults,
            'results' => $canViewResults ? $this->votingService->results($voting) : null,
            'userVoteOptionId' => $hasVoted
                ? $voting->votes()->where('user_id', $user->getKey())->value('voting_option_id')
                : null,
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Store the authenticated user's vote for the given voting.
     */
    public function store(StoreVoteRequest $request, Voting $voting): RedirectResponse
    {
        $this->votingService->castVote(
            $voting,
            $request->user(),
            (int) $request->validated('voting_option_id')
        );

        return redirect()
            ->route('voting.show', $voting)
            ->with('status', 'Suara Anda berhasil disimpan.');
    }
}
