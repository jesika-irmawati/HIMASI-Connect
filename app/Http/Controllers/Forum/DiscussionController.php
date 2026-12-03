<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscussionController extends Controller
{
    /**
     * Number of discussions shown per page.
     */
    private const PER_PAGE = 10;

    /**
     * Number of popular discussions shown in the sidebar.
     */
    private const POPULAR_LIMIT = 5;

    /**
     * Number of days used to calculate popular discussions.
     */
    private const POPULAR_DAYS = 30;

    /**
     * Discussion statuses accepted by the filter.
     *
     * @var array<int, string>
     */
    private const STATUSES = ['open', 'closed'];

    /**
     * Display the forum discussion index.
     */
    public function index(Request $request): View
    {
        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $categories = Discussion::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $categoryInput = $request->query('category');
        $category = is_string($categoryInput) && in_array($categoryInput, $categories->all(), true)
            ? $categoryInput
            : null;

        $statusInput = $request->query('status');
        $status = is_string($statusInput) && in_array($statusInput, self::STATUSES, true)
            ? $statusInput
            : null;

        $discussions = Discussion::query()
            ->with('user:id,name')
            ->withCount('messages')
            ->search($search)
            ->when($category !== null, fn (Builder $query): Builder => $query->category($category))
            ->when($status !== null, fn (Builder $query): Builder => $query->status($status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $popularSince = now()->subDays(self::POPULAR_DAYS);

        $popularDiscussions = Discussion::query()
            ->with('user:id,name')
            ->withCount('messages')
            ->withCount([
                'messages as recent_messages_count' => fn (Builder $query): Builder => $query->where('created_at', '>=', $popularSince),
            ])
            ->whereHas('messages', fn (Builder $query): Builder => $query->where('created_at', '>=', $popularSince))
            ->orderByDesc('recent_messages_count')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::POPULAR_LIMIT)
            ->get();

        return view('forum.index', [
            'discussions' => $discussions,
            'popularDiscussions' => $popularDiscussions,
            'categories' => $categories,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'unreadNotifications' => $request->user()->notifications()->unread()->count(),
        ]);
    }
}
