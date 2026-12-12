<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voting;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Maximum number of items shown in each dashboard list.
     */
    private const LIST_LIMIT = 5;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Display the authenticated user's dashboard.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user()->loadMissing('role.permissions');
        $roleName = $user->role?->name;

        $canViewActivities = $user->hasPermission('activity.view');
        $canViewAnnouncements = $user->hasPermission('announcement.view');
        $canViewForum = $user->hasPermission('forum.view');

        $upcomingActivities = $canViewActivities
            ? Activity::query()
                ->upcoming()
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(self::LIST_LIMIT)
                ->get()
            : collect();

        $latestAnnouncements = $canViewAnnouncements
            ? Announcement::query()
                ->with(['user:id,name', 'activity:id,title'])
                ->published()
                ->latest('published_at')
                ->limit(self::LIST_LIMIT)
                ->get()
            : collect();

        $recentDiscussions = $canViewForum
            ? Discussion::query()
                ->with('user:id,name')
                ->withCount('messages')
                ->latest()
                ->limit(self::LIST_LIMIT)
                ->get()
            : collect();

        $requestedMonth = $request->query('month');

        return view('dashboard', [
            'user' => $user,
            'roleName' => $roleName,
            'roleLabel' => $this->roleLabel($user),
            'stats' => $this->statsFor($user, $roleName),
            'upcomingActivities' => $upcomingActivities,
            'latestAnnouncements' => $latestAnnouncements,
            'recentDiscussions' => $recentDiscussions,
            'calendar' => $canViewActivities
                ? $this->calendarFor($this->resolveMonth(is_string($requestedMonth) ? $requestedMonth : null))
                : null,
            'myTasks' => $this->tasksFor($user, $roleName),
            'votingParticipation' => $this->votingParticipationFor($user, $roleName),
            'canViewActivities' => $canViewActivities,
            'canViewAnnouncements' => $canViewAnnouncements,
            'canViewForum' => $canViewForum,
            'canViewTasks' => $user->hasPermission('activity.task.view'),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Build the dashboard statistics for the user's role.
     *
     * @return array<int, array{label: string, value: int, icon: string, tone: string, hint: string}>
     */
    private function statsFor(User $user, ?string $roleName): array
    {
        if ($roleName === 'Super User') {
            return [
                $this->stat(__('Total Pengguna'), User::query()->count(), 'bi-people', 'primary', __('Akun terdaftar')),
                $this->stat(__('Pengguna Aktif'), User::query()->where('is_active', true)->count(), 'bi-person-check', 'success', __('Dapat mengakses sistem')),
                $this->stat(__('Total Peran'), Role::query()->count(), 'bi-shield-check', 'info', __('Peran pengguna')),
                $this->stat(__('Izin Akses'), Permission::query()->count(), 'bi-key', 'warning', __('Permission terdaftar')),
            ];
        }

        if ($roleName === 'Pembina') {
            return [
                $this->stat(__('Kegiatan Mendatang'), $this->upcomingActivityCount(), 'bi-calendar-event', 'primary', __('Kegiatan yang akan datang')),
                $this->stat(__('Pengumuman Terbit'), Announcement::query()->published()->count(), 'bi-megaphone', 'info', __('Informasi terbaru')),
                $this->stat(__('Diskusi Terbuka'), Discussion::query()->open()->count(), 'bi-chat-dots', 'success', __('Topik yang dapat diikuti')),
                $this->stat(__('Voting Selesai'), Voting::query()->closed()->count(), 'bi-check2-square', 'secondary', __('Hasil dapat dipantau')),
            ];
        }

        return [
            $this->stat(__('Tugas Saya'), $this->openTasksQuery($user)->count(), 'bi-list-task', 'primary', __('Belum selesai')),
            $this->stat(__('Tugas Terlambat'), $this->openTasksQuery($user)->overdue()->count(), 'bi-exclamation-triangle', 'danger', __('Perlu perhatian')),
            $this->stat(__('Kegiatan Mendatang'), $this->upcomingActivityCount(), 'bi-calendar-event', 'info', __('Kegiatan yang akan datang')),
            $this->stat(__('Voting Aktif'), Voting::query()->active()->count(), 'bi-check2-square', 'success', __('Sedang berlangsung')),
        ];
    }

    /**
     * Build a single statistic card.
     *
     * @return array{label: string, value: int, icon: string, tone: string, hint: string}
     */
    private function stat(string $label, int $value, string $icon, string $tone, string $hint): array
    {
        return compact('label', 'value', 'icon', 'tone', 'hint');
    }

    /**
     * Count the activities that are still upcoming.
     */
    private function upcomingActivityCount(): int
    {
        return Activity::query()
            ->upcoming()
            ->where('starts_at', '>=', now())
            ->count();
    }

    /**
     * Get the active tasks assigned to the user.
     */
    private function openTasksQuery(User $user): Builder
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['done', 'cancelled']);
    }

    /**
     * Get the nearest active tasks for roles that receive assignments.
     */
    private function tasksFor(User $user, ?string $roleName): Collection
    {
        if (! $user->hasPermission('activity.task.view')) {
            return collect();
        }

        if (! in_array($roleName, ['Pengurus', 'Anggota'], true)) {
            return collect();
        }

        return $this->openTasksQuery($user)
            ->with('activity:id,title,starts_at')
            ->orderBy('due_date')
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    /**
     * Summarise the user's participation in currently active votings.
     *
     * @return array{active: int, voted: int, percentage: int}|null
     */
    private function votingParticipationFor(User $user, ?string $roleName): ?array
    {
        if (! $user->hasPermission('voting.vote')) {
            return null;
        }

        if (! in_array($roleName, ['Pengurus', 'Anggota'], true)) {
            return null;
        }

        $activeVotingIds = Voting::query()->active()->pluck('id');

        if ($activeVotingIds->isEmpty()) {
            return ['active' => 0, 'voted' => 0, 'percentage' => 0];
        }

        $voted = Vote::query()
            ->where('user_id', $user->id)
            ->whereIn('voting_id', $activeVotingIds)
            ->count();

        return [
            'active' => $activeVotingIds->count(),
            'voted' => $voted,
            'percentage' => (int) round(($voted / $activeVotingIds->count()) * 100),
        ];
    }

    /**
     * Get the human-readable role label, including a Pengurus position.
     */
    private function roleLabel(User $user): string
    {
        $roleName = $user->role?->name;

        return match ($roleName) {
            'Super User' => 'Super User',
            'Pembina' => 'Pembina HIMASI',
            'Pengurus' => $user->position ? 'Pengurus · '.$user->position : 'Pengurus HIMASI',
            'Anggota' => 'Anggota HIMASI',
            default => $roleName ?? __('Tanpa Peran'),
        };
    }

    /**
     * Resolve the month requested by the user, falling back to the current month.
     */
    private function resolveMonth(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $matches) === 1) {
            return Carbon::create((int) $matches[1], (int) $matches[2], 1)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    /**
     * Build the monthly calendar grid and its activities.
     *
     * @return array{month: Carbon, label: string, previous: string, next: string, weeks: array<int, array<int, array{date: Carbon, inMonth: bool, isToday: bool, activities: Collection}>>}
     */
    private function calendarFor(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $activities = Activity::query()
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Activity $activity): string => $activity->starts_at->toDateString());

        $weeks = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $week = [];

            for ($day = 0; $day < 7; $day++) {
                $date = $cursor->copy();

                $week[] = [
                    'date' => $date,
                    'inMonth' => $date->month === $month->month && $date->year === $month->year,
                    'isToday' => $date->isToday(),
                    'activities' => $activities->get($date->toDateString(), collect()),
                ];

                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return [
            'month' => $month->copy(),
            'label' => $month->copy()->locale(app()->getLocale())->translatedFormat('F Y'),
            'previous' => $month->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $month->copy()->addMonthNoOverflow()->format('Y-m'),
            'weeks' => $weeks,
        ];
    }
}
