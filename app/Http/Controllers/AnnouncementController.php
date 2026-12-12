<?php

namespace App\Http\Controllers;

use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Http\Requests\Announcement\UpdateAnnouncementRequest;
use App\Models\Activity;
use App\Models\Announcement;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AnnouncementController extends Controller
{
    /**
     * Number of announcements shown per page.
     */
    private const PER_PAGE = 9;

    /**
     * Number of announcements shown in the sidebar panels.
     */
    private const SIDEBAR_LIMIT = 5;

    /**
     * Disk and directory used to store announcement images.
     */
    private const IMAGE_DISK = 'public';

    private const IMAGE_DIRECTORY = 'announcements';

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Display the announcement list with search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManage = $user->can('viewAll', Announcement::class);

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $categoryInput = $request->query('category');
        $category = is_string($categoryInput) && trim($categoryInput) !== ''
            ? trim($categoryInput)
            : null;

        $statusInput = $request->query('status');
        $status = $canManage && is_string($statusInput) && in_array($statusInput, Announcement::STATUSES, true)
            ? $statusInput
            : null;

        $important = $request->boolean('important');

        $baseQuery = Announcement::query()
            ->with(['user:id,name', 'activity:id,title']);

        if (! $canManage) {
            $baseQuery->published();
        } elseif ($status !== null) {
            $baseQuery->where('status', $status);
        }

        $announcements = (clone $baseQuery)
            ->search($search)
            ->when($category !== null, fn (Builder $query): Builder => $query->category($category))
            ->when($important, fn (Builder $query): Builder => $query->important())
            ->orderByDesc('is_important')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $importantAnnouncements = Announcement::query()
            ->with(['user:id,name', 'activity:id,title'])
            ->published()
            ->important()
            ->orderByDesc('published_at')
            ->limit(self::SIDEBAR_LIMIT)
            ->get();

        $archivedAnnouncements = $canManage
            ? Announcement::query()
                ->with(['user:id,name', 'activity:id,title'])
                ->archived()
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->limit(self::SIDEBAR_LIMIT)
                ->get()
            : collect();

        return view('announcements.index', [
            'announcements' => $announcements,
            'importantAnnouncements' => $importantAnnouncements,
            'archivedAnnouncements' => $archivedAnnouncements,
            'archiveCount' => $canManage ? Announcement::query()->archived()->count() : 0,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'important' => $important,
            'categories' => $this->categoryOptions($category),
            'statuses' => $this->statusOptions(),
            'canManage' => $canManage,
            'canCreate' => $user->hasPermission('announcement.create'),
            'canUpdate' => $user->hasPermission('announcement.update'),
            'canDelete' => $user->hasPermission('announcement.delete'),
            'canPublish' => $user->hasPermission('announcement.publish'),
            'canArchive' => $user->hasPermission('announcement.archive'),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for creating an announcement.
     */
    public function create(Request $request): View
    {
        return view('announcements.create', [
            'announcement' => null,
            'activities' => $this->availableActivities(),
            'categories' => $this->categoryOptions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Store a newly created announcement as a draft.
     */
    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $this->authorize('create', Announcement::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['status'] = 'draft';
        $data['published_at'] = null;

        $imagePath = $this->storeImage($request);

        if ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        try {
            $announcement = Announcement::create($data);
        } catch (Throwable $exception) {
            $this->deleteImage($imagePath);

            throw $exception;
        }

        return redirect()
            ->route('announcements.show', $announcement)
            ->with('status', __('Pengumuman berhasil disimpan sebagai draf.'));
    }

    /**
     * Display the given announcement.
     */
    public function show(Request $request, Announcement $announcement): View
    {
        $this->authorize('view', $announcement);

        $announcement->load(['user:id,name', 'activity:id,title']);

        $user = $request->user();

        return view('announcements.show', [
            'announcement' => $announcement,
            'canUpdate' => $user->can('update', $announcement),
            'canDelete' => $user->can('delete', $announcement),
            'canPublish' => $user->can('publish', $announcement),
            'canArchive' => $user->can('archive', $announcement),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for editing the given announcement.
     */
    public function edit(Request $request, Announcement $announcement): View
    {
        $this->authorize('update', $announcement);

        return view('announcements.edit', [
            'announcement' => $announcement,
            'activities' => $this->availableActivities(),
            'categories' => $this->categoryOptions($announcement->category),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Update the given announcement.
     */
    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $data = $request->validated();
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['remove_image']);

        $oldImage = $announcement->image;
        $newImage = $this->storeImage($request);

        if ($newImage !== null) {
            $data['image'] = $newImage;
        } elseif ($removeImage) {
            $data['image'] = null;
        }

        try {
            $announcement->update($data);
        } catch (Throwable $exception) {
            $this->deleteImage($newImage);

            throw $exception;
        }

        if (($newImage !== null || $removeImage) && $oldImage !== null && $oldImage !== $newImage) {
            $this->deleteImage($oldImage);
        }

        return redirect()
            ->route('announcements.show', $announcement)
            ->with('status', __('Pengumuman berhasil diperbarui.'));
    }

    /**
     * Delete the given announcement and its image.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);

        $imagePath = $announcement->image;

        $announcement->delete();
        $this->deleteImage($imagePath);

        return redirect()
            ->route('announcements.index')
            ->with('status', __('Pengumuman berhasil dihapus.'));
    }

    /**
     * Publish the given announcement.
     */
    public function publish(Announcement $announcement): RedirectResponse
    {
        $this->authorize('publish', $announcement);

        $announcement->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return redirect()
            ->route('announcements.show', $announcement)
            ->with('status', __('Pengumuman berhasil diterbitkan.'));
    }

    /**
     * Archive the given announcement.
     */
    public function archive(Announcement $announcement): RedirectResponse
    {
        $this->authorize('archive', $announcement);

        $announcement->update(['status' => 'archived']);

        return redirect()
            ->route('announcements.show', $announcement)
            ->with('status', __('Pengumuman berhasil diarsipkan.'));
    }

    /**
     * Store an uploaded announcement image on the public disk.
     */
    private function storeImage(Request $request): ?string
    {
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            return null;
        }

        $path = $file->storeAs(self::IMAGE_DIRECTORY, $file->hashName(), self::IMAGE_DISK);

        if (! is_string($path)) {
            throw new RuntimeException(__('Gambar pengumuman gagal disimpan.'));
        }

        return $path;
    }

    /**
     * Delete an announcement image when it exists.
     */
    private function deleteImage(?string $path): void
    {
        if (
            $path === null
            || $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! str_starts_with($path, self::IMAGE_DIRECTORY.'/')
        ) {
            return;
        }

        Storage::disk(self::IMAGE_DISK)->delete($path);
    }

    /**
     * Get activities that can be linked to an announcement.
     *
     * @return Collection<int, Activity>
     */
    private function availableActivities(): Collection
    {
        return Activity::query()
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    /**
     * Get the category options used by the forms and filters.
     *
     * @return array<int, string>
     */
    private function categoryOptions(?string $current = null): array
    {
        $categories = Announcement::CATEGORIES;

        if ($current !== null && $current !== '' && ! in_array($current, $categories, true)) {
            $categories[] = $current;
        }

        return $categories;
    }

    /**
     * Get the status labels used by the filters and badges.
     *
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            'draft' => __('Draf'),
            'published' => __('Terbit'),
            'archived' => __('Arsip'),
        ];
    }
}
