<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Number of notifications shown per page.
     */
    private const PER_PAGE = 10;

    /**
     * Supported notification types and their display metadata.
     *
     * @var array<string, array{label: string, icon: string, tone: string}>
     */
    private const TYPES = [
        'announcement' => ['label' => 'Pengumuman', 'icon' => 'bi-megaphone', 'tone' => 'info'],
        'activity' => ['label' => 'Kegiatan', 'icon' => 'bi-calendar-event', 'tone' => 'primary'],
        'voting' => ['label' => 'Voting', 'icon' => 'bi-check2-square', 'tone' => 'success'],
        'system' => ['label' => 'Sistem', 'icon' => 'bi-info-circle', 'tone' => 'secondary'],
    ];

    /**
     * Supported read-status filters.
     *
     * @var array<string, string>
     */
    private const STATUSES = [
        'all' => 'Semua',
        'unread' => 'Belum Dibaca',
        'read' => 'Sudah Dibaca',
    ];

    /**
     * Display the authenticated user's notifications with search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $statusInput = $request->query('status');
        $status = is_string($statusInput) && array_key_exists($statusInput, self::STATUSES)
            ? $statusInput
            : 'all';

        $typeInput = $request->query('type');
        $type = is_string($typeInput) && array_key_exists($typeInput, self::TYPES)
            ? $typeInput
            : null;

        $baseQuery = $this->notificationsFor($user);

        $notifications = (clone $baseQuery)
            ->with(['announcement:id,title,status,published_at'])
            ->when($status === 'unread', fn (Builder $query): Builder => $query->unread())
            ->when($status === 'read', fn (Builder $query): Builder => $query->read())
            ->when($type !== null, fn (Builder $query): Builder => $query->type($type))
            ->when($search !== '', function (Builder $query) use ($search): Builder {
                $like = '%'.$search.'%';

                return $query->where(function (Builder $query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $total = (clone $baseQuery)->count();
        $unread = (clone $baseQuery)->unread()->count();
        $read = (clone $baseQuery)->read()->count();

        $typeCounts = (clone $baseQuery)
            ->select('type')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $stats = [
            [
                'label' => 'Total Notifikasi',
                'value' => $total,
                'icon' => 'bi-bell',
                'tone' => 'primary',
                'hint' => 'Seluruh notifikasi Anda',
            ],
            [
                'label' => 'Belum Dibaca',
                'value' => $unread,
                'icon' => 'bi-envelope',
                'tone' => 'danger',
                'hint' => 'Menunggu untuk dibaca',
            ],
            [
                'label' => 'Sudah Dibaca',
                'value' => $read,
                'icon' => 'bi-envelope-open',
                'tone' => 'success',
                'hint' => 'Telah dibaca',
            ],
            [
                'label' => 'Jenis Notifikasi',
                'value' => $typeCounts->count(),
                'icon' => 'bi-tags',
                'tone' => 'info',
                'hint' => 'Kategori notifikasi',
            ],
        ];

        return view('notifications.index', [
            'notifications' => $notifications,
            'stats' => $stats,
            'typeCounts' => $typeCounts,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'search' => $search,
            'status' => $status,
            'type' => $type,
            'canMarkRead' => $user->hasPermission('notification.mark-read'),
            'canMarkAllRead' => $user->hasPermission('notification.mark-all-read'),
            'unreadNotifications' => $unread,
        ]);
    }

    /**
     * Mark the given notification as read when it belongs to the current user.
     */
    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $notification = $this->notificationsFor($request->user())
            ->findOrFail($notification->getKey());

        $marked = $notification->markAsRead();

        return redirect()
            ->route('notifications.index')
            ->with('status', $marked
                ? 'Notifikasi berhasil ditandai sebagai sudah dibaca.'
                : 'Notifikasi sudah ditandai sebagai sudah dibaca.');
    }

    /**
     * Mark every unread notification belonging to the current user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $updated = $this->notificationsFor($request->user())
            ->unread()
            ->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('status', $updated > 0
                ? $updated.' notifikasi berhasil ditandai sebagai sudah dibaca.'
                : 'Tidak ada notifikasi yang belum dibaca.');
    }

    /**
     * Return the current user's unread notification count for polling.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $this->notificationsFor($request->user())->unread()->count(),
        ]);
    }

    /**
     * Build a notification query scoped to the given user.
     */
    private function notificationsFor(User $user): Builder
    {
        return Notification::query()->forUser($user);
    }
}
