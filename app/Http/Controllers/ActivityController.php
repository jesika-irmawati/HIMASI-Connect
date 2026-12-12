<?php

namespace App\Http\Controllers;

use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activities,
        private readonly NotificationService $notifications
    ) {}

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

        $activities = $this->activities->paginate($status, $search);
        $upcomingActivities = $this->activities->upcoming();

        return view('activities.index', [
            'activities' => $activities,
            'upcomingActivities' => $upcomingActivities,
            'search' => $search,
            'status' => $status,
            'statuses' => $this->statusOptions(),
            'canCreate' => $user->hasPermission('activity.create'),
            'canUpdate' => $user->hasPermission('activity.update'),
            'canDelete' => $user->hasPermission('activity.delete'),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for creating an activity.
     */
    public function create(Request $request): View
    {
        return view('activities.create', [
            'activity' => null,
            'votings' => $this->activities->availableVotings(),
            'statuses' => $this->statusOptions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Store a newly created activity.
     */
    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $activity = $this->activities->createActivity(
            $request->validated(),
            $request->file('image')
        );

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', __('Kegiatan berhasil dibuat.'));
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
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Show the form for editing the given activity.
     */
    public function edit(Request $request, Activity $activity): View
    {
        return view('activities.edit', [
            'activity' => $activity,
            'votings' => $this->activities->availableVotings($activity),
            'statuses' => $this->statusOptions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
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

        $this->activities->updateActivity(
            $activity,
            $data,
            $request->file('image'),
            $removeImage
        );

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', __('Kegiatan berhasil diperbarui.'));
    }

    /**
     * Delete the given activity.
     */
    public function destroy(Activity $activity): RedirectResponse
    {
        $this->activities->deleteActivity($activity);

        return redirect()
            ->route('activities.index')
            ->with('status', __('Kegiatan berhasil dihapus.'));
    }

    /**
     * Get the status labels used by the forms and filters.
     *
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            'upcoming' => __('Akan datang'),
            'ongoing' => __('Berlangsung'),
            'completed' => __('Selesai'),
            'cancelled' => __('Dibatalkan'),
        ];
    }
}
