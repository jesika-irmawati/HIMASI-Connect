<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Supported notification types and their display metadata.
     *
     * @return array<string, array{label: string, icon: string, tone: string}>
     */
    private function types(): array
    {
        return [
            'announcement' => ['label' => __('Pengumuman'), 'icon' => 'bi-megaphone', 'tone' => 'info'],
            'activity' => ['label' => __('Kegiatan'), 'icon' => 'bi-calendar-event', 'tone' => 'primary'],
            'voting' => ['label' => __('Voting'), 'icon' => 'bi-check2-square', 'tone' => 'success'],
            'system' => ['label' => __('Sistem'), 'icon' => 'bi-info-circle', 'tone' => 'secondary'],
        ];
    }

    /**
     * Supported read-status filters.
     *
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return [
            'all' => __('Semua'),
            'unread' => __('Belum Dibaca'),
            'read' => __('Sudah Dibaca'),
        ];
    }

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Display the authenticated user's notifications with search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $statusInput = $request->query('status');
        $status = is_string($statusInput) && array_key_exists($statusInput, $this->statuses())
            ? $statusInput
            : 'all';

        $typeInput = $request->query('type');
        $type = is_string($typeInput) && array_key_exists($typeInput, $this->types())
            ? $typeInput
            : null;

        $notifications = $this->notifications->paginateFor($user, $status, $type, $search);
        $summary = $this->notifications->summaryFor($user);
        $typeCounts = $summary['type_counts'];

        $stats = [
            [
                'label' => __('Total Notifikasi'),
                'value' => $summary['total'],
                'icon' => 'bi-bell',
                'tone' => 'primary',
                'hint' => __('Seluruh notifikasi Anda'),
            ],
            [
                'label' => __('Belum Dibaca'),
                'value' => $summary['unread'],
                'icon' => 'bi-envelope',
                'tone' => 'danger',
                'hint' => __('Menunggu untuk dibaca'),
            ],
            [
                'label' => __('Sudah Dibaca'),
                'value' => $summary['read'],
                'icon' => 'bi-envelope-open',
                'tone' => 'success',
                'hint' => __('Telah dibaca'),
            ],
            [
                'label' => __('Jenis Notifikasi'),
                'value' => $typeCounts->count(),
                'icon' => 'bi-tags',
                'tone' => 'info',
                'hint' => __('Kategori notifikasi'),
            ],
        ];

        return view('notifications.index', [
            'notifications' => $notifications,
            'stats' => $stats,
            'typeCounts' => $typeCounts,
            'types' => $this->types(),
            'statuses' => $this->statuses(),
            'search' => $search,
            'status' => $status,
            'type' => $type,
            'canMarkRead' => $user->hasPermission('notification.mark-read'),
            'canMarkAllRead' => $user->hasPermission('notification.mark-all-read'),
            'unreadNotifications' => $summary['unread'],
        ]);
    }

    /**
     * Mark the given notification as read when it belongs to the current user.
     */
    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $marked = $this->notifications->markAsRead($request->user(), $notification);

        return redirect()
            ->route('notifications.index')
            ->with('status', $marked
                ? __('Notifikasi berhasil ditandai sebagai sudah dibaca.')
                : __('Notifikasi sudah ditandai sebagai sudah dibaca.'));
    }

    /**
     * Mark every unread notification belonging to the current user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $updated = $this->notifications->markAllAsRead($request->user());

        return redirect()
            ->route('notifications.index')
            ->with('status', $updated > 0
                ? __(':count notifikasi berhasil ditandai sebagai sudah dibaca.', ['count' => $updated])
                : __('Tidak ada notifikasi yang belum dibaca.'));
    }

    /**
     * Return the current user's unread notification count for polling.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $this->notifications->unreadCount($request->user()),
        ]);
    }
}
