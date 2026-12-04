<?php

namespace App\Http\Controllers\Voting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Voting\StoreVotingRequest;
use App\Models\Discussion;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Services\VotingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VotingController extends Controller
{
    /**
     * Number of votings shown per page.
     */
    private const PER_PAGE = 10;

    /**
     * Tabs accepted by the voting index.
     *
     * @var array<int, string>
     */
    private const TABS = ['active', 'history'];

    /**
     * Status filters accepted by the active tab.
     *
     * @var array<int, string>
     */
    private const ACTIVE_STATUSES = ['open', 'upcoming'];

    /**
     * Participation filters accepted for users who may vote.
     *
     * @var array<int, string>
     */
    private const PARTICIPATION_FILTERS = ['voted', 'not_voted'];

    public function __construct(private readonly VotingService $votingService)
    {
    }

    /**
     * Display active votings or the voting history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $tabInput = $request->query('tab');
        $tab = is_string($tabInput) && in_array($tabInput, self::TABS, true)
            ? $tabInput
            : 'active';

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $canVote = $user->hasPermission('voting.vote');
        $canSeeResults = $user->hasPermission('voting.result');

        $status = null;

        if ($tab === 'active') {
            $statusInput = $request->query('status');
            $status = is_string($statusInput) && in_array($statusInput, self::ACTIVE_STATUSES, true)
                ? $statusInput
                : null;
        }

        $participationInput = $request->query('participation');
        $participation = $canVote
            && is_string($participationInput)
            && in_array($participationInput, self::PARTICIPATION_FILTERS, true)
                ? $participationInput
                : null;

        $votings = $this->votingQuery($user->id, $tab, $status, $search, $participation)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $activeTabCount = Voting::query()
            ->where('status', 'active')
            ->where('ends_at', '>=', now())
            ->count();

        $historyTabCount = Voting::query()->closed()->count();

        $activeCount = Voting::query()->active()->count();

        $votedCount = 0;

        if ($canVote && $activeCount > 0) {
            $votedCount = Vote::query()
                ->where('user_id', $user->id)
                ->whereHas('voting', fn (Builder $query): Builder => $query->active())
                ->count();
        }

        $participationPercentage = $activeCount > 0
            ? (int) round(($votedCount / $activeCount) * 100)
            : 0;

        return view('voting.index', [
            'votings' => $votings,
            'tab' => $tab,
            'search' => $search,
            'status' => $status,
            'participation' => $participation,
            'activeTabCount' => $activeTabCount,
            'historyTabCount' => $historyTabCount,
            'activeCount' => $activeCount,
            'votedCount' => $votedCount,
            'participationPercentage' => $participationPercentage,
            'canVote' => $canVote,
            'canSeeResults' => $canSeeResults,
            'canCreateVoting' => $this->canCreateVoting($user),
            'unreadNotifications' => $user->notifications()->unread()->count(),
        ]);
    }

    /**
     * Show the form for creating a new voting.
     */
    public function create(Request $request): View
    {
        $user = $request->user();

        abort_unless($this->canCreateVoting($user), 403);

        $discussions = Discussion::query()
            ->doesntHave('voting')
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'category', 'status']);

        return view('voting.create', [
            'discussions' => $discussions,
            'unreadNotifications' => $user->notifications()->unread()->count(),
        ]);
    }

    /**
     * Store a newly created voting and its options.
     */
    public function store(StoreVotingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $voting = Voting::create([
                'user_id' => $request->user()->getKey(),
                'discussion_id' => $validated['discussion_id'] ?? null,
                'title' => $validated['title'],
                'question' => $validated['question'],
                'starts_at' => $validated['starts_at'],
                'ends_at' => $validated['ends_at'],
                'status' => 'active',
            ]);

            $voting->options()->createMany(
                array_map(fn (array $option): array => [
                    'name' => $option['name'],
                    'description' => $option['description'] ?? null,
                ], $validated['options'])
            );
        });

        return redirect()
            ->route('voting.index')
            ->with('status', 'Voting berhasil dibuat.');
    }

    /**
     * Close the given voting manually.
     */
    public function close(Request $request, Voting $voting): RedirectResponse
    {
        $this->votingService->closeVoting($voting, $request->user());

        return redirect()
            ->route('voting.show', $voting)
            ->with('status', 'Voting berhasil ditutup.');
    }

    /**
     * Determine whether the user may create votings.
     */
    private function canCreateVoting(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('voting.create')
            && $user->isKetuaOrWakilKetua();
    }

    /**
     * Build the filtered voting query for the requested tab.
     */
    private function votingQuery(
        int $userId,
        string $tab,
        ?string $status,
        string $search,
        ?string $participation
    ): Builder {
        $query = Voting::query()
            ->with('discussion:id,title')
            ->withCount('options')
            ->withCount([
                'votes as user_votes_count' => fn (Builder $query): Builder => $query->where('user_id', $userId),
            ]);

        if ($tab === 'history') {
            $query->closed()
                ->orderByDesc('ends_at')
                ->orderByDesc('id');
        } else {
            $query->where('status', 'active')
                ->where('ends_at', '>=', now());

            if ($status === 'open') {
                $query->active();
            } elseif ($status === 'upcoming') {
                $query->upcoming();
            }

            $query->orderBy('starts_at')
                ->orderBy('id');
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('question', 'like', "%{$search}%");
            });
        }

        if ($participation === 'voted') {
            $query->whereHas('votes', fn (Builder $query): Builder => $query->where('user_id', $userId));
        } elseif ($participation === 'not_voted') {
            $query->whereDoesntHave('votes', fn (Builder $query): Builder => $query->where('user_id', $userId));
        }

        return $query;
    }
}
