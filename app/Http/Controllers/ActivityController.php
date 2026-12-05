<?php

namespace App\Http\Controllers;

use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use App\Models\Voting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ActivityController extends Controller
{
    /**
     * Number of activities shown per page.
     */
    private const PER_PAGE = 9;

    /**
     * Number of upcoming activities shown in the sidebar.
     */
    private const UPCOMING_LIMIT = 5;

    /**
     * Disk and directory used to store activity images.
     */
    private const IMAGE_DISK = 'public';

    private const IMAGE_DIRECTORY = 'activities';

    /**
     * Display the activity list with search and status filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $statusInput = $request->query('status');
        $status = is_string($statusInput) && in_array($statusInput, Activity::STATUSES, true)
            ? $statusInput
            : null;

        $activities = Activity::query()
            ->with('voting:id,title')
            ->search($search)
            ->when($status !== null, fn (Builder $query): Builder => $query->status($status))
            ->orderByRaw("CASE status WHEN 'ongoing' THEN 0 WHEN 'upcoming' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderBy('starts_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $upcomingActivities = Activity::query()
            ->upcoming()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(self::UPCOMING_LIMIT)
            ->get();

        return view('activities.index', [
            'activities' => $activities,
            'upcomingActivities' => $upcomingActivities,
            'search' => $search,
            'status' => $status,
            'statuses' => $this->statusOptions(),
            'canCreate' => $user->hasPermission('activity.create'),
            'canUpdate' => $user->hasPermission('activity.update'),
            'canDelete' => $user->hasPermission('activity.delete'),
            'unreadNotifications' => $user->notifications()->unread()->count(),
        ]);
    }

    /**
     * Show the form for creating an activity.
     */
    public function create(Request $request): View
    {
        return view('activities.create', [
            'activity' => null,
            'votings' => $this->availableVotings(),
            'statuses' => $this->statusOptions(),
            'unreadNotifications' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    /**
     * Store a newly created activity.
     */
    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $this->storeImage($request);

        if ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        try {
            $activity = Activity::create($data);
        } catch (Throwable $exception) {
            $this->deleteImage($imagePath);

            throw $exception;
        }

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', 'Kegiatan berhasil dibuat.');
    }

    /**
     * Display the given activity.
     */
    public function show(Request $request, Activity $activity): View
    {
        $activity->load('voting:id,title,status');
        $activity->loadCount(['tasks', 'announcements', 'documents']);

        $canViewTasks = $request->user()->can('viewAny', Task::class);
        $canManageTasks = $request->user()->can('create', Task::class);

        if ($canViewTasks) {
            $activity->load(['tasks' => function ($query): void {
                $query->with('user:id,name')
                    ->orderByRaw('due_date IS NULL')
                    ->orderBy('due_date')
                    ->orderBy('id');
            }]);
        }

        return view('activities.show', [
            'activity' => $activity,
            'tasks' => $canViewTasks ? $activity->tasks : collect(),
            'assignees' => $canManageTasks
                ? User::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : collect(),
            'canViewTasks' => $canViewTasks,
            'canManageTasks' => $canManageTasks,
            'canUpdate' => $request->user()->hasPermission('activity.update'),
            'canDelete' => $request->user()->hasPermission('activity.delete'),
            'unreadNotifications' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    /**
     * Show the form for editing the given activity.
     */
    public function edit(Request $request, Activity $activity): View
    {
        return view('activities.edit', [
            'activity' => $activity,
            'votings' => $this->availableVotings($activity),
            'statuses' => $this->statusOptions(),
            'unreadNotifications' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    /**
     * Update the given activity.
     */
    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $data = $request->validated();
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['remove_image']);

        $oldImage = $activity->image;
        $newImage = $this->storeImage($request);

        if ($newImage !== null) {
            $data['image'] = $newImage;
        } elseif ($removeImage) {
            $data['image'] = null;
        }

        try {
            $activity->update($data);
        } catch (Throwable $exception) {
            $this->deleteImage($newImage);

            throw $exception;
        }

        if (($newImage !== null || $removeImage) && $oldImage !== null && $oldImage !== $newImage) {
            $this->deleteImage($oldImage);
        }

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Delete the given activity.
     */
    public function destroy(Activity $activity): RedirectResponse
    {
        $imagePath = $activity->image;

        $activity->delete();
        $this->deleteImage($imagePath);

        return redirect()
            ->route('activities.index')
            ->with('status', 'Kegiatan berhasil dihapus.');
    }

    /**
     * Store an uploaded activity image on the public disk.
     */
    private function storeImage(Request $request): ?string
    {
        $file = $request->file('image');

        if ($file === null) {
            return null;
        }

        $path = $file->store(self::IMAGE_DIRECTORY, self::IMAGE_DISK);

        return is_string($path) ? $path : null;
    }

    /**
     * Delete an activity image when it exists.
     */
    private function deleteImage(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk(self::IMAGE_DISK)->delete($path);
    }

    /**
     * Get votings that can still be linked to an activity.
     *
     * @return Collection<int, Voting>
     */
    private function availableVotings(?Activity $activity = null): Collection
    {
        return Voting::query()
            ->where(function (Builder $query) use ($activity): void {
                $query->whereDoesntHave('activity');

                if ($activity?->voting_id !== null) {
                    $query->orWhere('id', $activity->voting_id);
                }
            })
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    /**
     * Get the status labels used by the forms and filters.
     *
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            'upcoming' => 'Akan datang',
            'ongoing' => 'Berlangsung',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }
}
