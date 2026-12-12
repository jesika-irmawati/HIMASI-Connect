<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Number of notifications shown per page.
     */
    public const PER_PAGE = 10;

    /**
     * Build a notification query scoped to the given user.
     */
    public function queryFor(User $user): Builder
    {
        return Notification::query()->forUser($user);
    }

    /**
     * Paginate the user's notifications using the requested filters.
     */
    public function paginateFor(
        User $user,
        string $status = 'all',
        ?string $type = null,
        string $search = ''
    ): LengthAwarePaginator {
        return $this->filteredQuery($user, $status, $type, $search)
            ->with(['announcement:id,title,status,published_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Build the notification counters used by the notification page.
     *
     * @return array{
     *     total: int,
     *     unread: int,
     *     read: int,
     *     type_counts: \Illuminate\Support\Collection<string, int>
     * }
     */
    public function summaryFor(User $user): array
    {
        $baseQuery = $this->queryFor($user);

        return [
            'total' => (clone $baseQuery)->count(),
            'unread' => (clone $baseQuery)->unread()->count(),
            'read' => (clone $baseQuery)->read()->count(),
            'type_counts' => (clone $baseQuery)
                ->select('type')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('type')
                ->pluck('total', 'type'),
        ];
    }

    /**
     * Mark one of the user's notifications as read.
     *
     * Returns false when the notification was already read.
     */
    public function markAsRead(User $user, Notification $notification): bool
    {
        $ownedNotification = $this->queryFor($user)
            ->findOrFail($notification->getKey());

        return $ownedNotification->markAsRead();
    }

    /**
     * Mark every unread notification belonging to the user as read.
     *
     * @return int Number of updated notifications.
     */
    public function markAllAsRead(User $user): int
    {
        return $this->queryFor($user)
            ->unread()
            ->update(['read_at' => now()]);
    }

    /**
     * Count the user's unread notifications.
     */
    public function unreadCount(User $user): int
    {
        return $this->queryFor($user)->unread()->count();
    }

    /**
     * Notify the assignee that a task has been assigned to them.
     */
    public function notifyTaskAssigned(Task $task): Notification
    {
        $task->load('activity:id,title', 'user:id,name');

        return Notification::create([
            'user_id' => $task->user_id,
            'announcement_id' => null,
            'type' => 'activity',
            'title' => Str::limit(__('Tugas baru: ').$task->title, 255, ''),
            'content' => __('Anda ditugaskan pada kegiatan ":activity" untuk tugas ":task".', [
                'activity' => $task->activity->title,
                'task' => $task->title,
            ]),
            'read_at' => null,
        ]);
    }

    /**
     * Apply the supported notification filters to the user's query.
     */
    private function filteredQuery(
        User $user,
        string $status,
        ?string $type,
        string $search
    ): Builder {
        return $this->queryFor($user)
            ->when($status === 'unread', fn (Builder $query): Builder => $query->unread())
            ->when($status === 'read', fn (Builder $query): Builder => $query->read())
            ->when($type !== null, fn (Builder $query): Builder => $query->type($type))
            ->when($search !== '', function (Builder $query) use ($search): Builder {
                $like = '%'.$search.'%';

                return $query->where(function (Builder $query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like);
                });
            });
    }
}
