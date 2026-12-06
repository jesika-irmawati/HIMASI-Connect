<?php

namespace App\Http\Controllers;

use App\Http\Requests\Document\StoreDocumentRequest;
use App\Http\Requests\Document\UpdateDocumentRequest;
use App\Models\Activity;
use App\Models\Document;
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

class DocumentController extends Controller
{
    /**
     * Number of documents shown per page.
     */
    private const PER_PAGE = 9;

    /**
     * Number of recent documents shown in the sidebar.
     */
    private const SIDEBAR_LIMIT = 5;

    /**
     * Disk and directory used to store document files.
     */
    private const FILE_DISK = 'private';

    private const FILE_DIRECTORY = 'documents';

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Display the document list with search and filters.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $searchInput = $request->query('search');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $typeInput = $request->query('type');
        $type = is_string($typeInput) && trim($typeInput) !== ''
            ? trim($typeInput)
            : null;

        $activityInput = $request->query('activity_id');
        $activityId = is_string($activityInput) && ctype_digit($activityInput) && (int) $activityInput > 0
            ? (int) $activityInput
            : null;

        $dateFrom = $this->normalizeDate($request->query('date_from'));
        $dateTo = $this->normalizeDate($request->query('date_to'));

        $documents = Document::query()
            ->with(['user:id,name', 'activity:id,title'])
            ->search($search)
            ->when($type !== null, fn (Builder $query): Builder => $query->type($type))
            ->when($activityId !== null, fn (Builder $query): Builder => $query->where('activity_id', $activityId))
            ->when($dateFrom !== null, fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $typeCounts = Document::query()
            ->select('type')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->orderBy('type')
            ->get();

        $recentDocuments = Document::query()
            ->with(['user:id,name', 'activity:id,title'])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::SIDEBAR_LIMIT)
            ->get();

        return view('documents.index', [
            'documents' => $documents,
            'typeCounts' => $typeCounts,
            'recentDocuments' => $recentDocuments,
            'search' => $search,
            'type' => $type,
            'activityId' => $activityId,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'types' => $this->typeOptions($type),
            'activities' => $this->availableActivities(),
            'canCreate' => $user->hasPermission('document.create'),
            'canUpdate' => $user->hasPermission('document.update'),
            'canDelete' => $user->hasPermission('document.delete'),
            'canDownload' => $user->hasPermission('document.download'),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for uploading a document.
     */
    public function create(Request $request): View
    {
        return view('documents.create', [
            'document' => null,
            'activities' => $this->availableActivities(),
            'types' => $this->typeOptions(),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Store a newly uploaded document on the private disk.
     */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $this->authorize('create', Document::class);

        $data = $request->validated();
        unset($data['file']);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw new RuntimeException('File dokumentasi tidak ditemukan pada permintaan.');
        }

        $path = $file->store(self::FILE_DIRECTORY, self::FILE_DISK);

        if (! is_string($path)) {
            throw new RuntimeException('File dokumentasi gagal disimpan.');
        }

        $data['user_id'] = $request->user()->id;
        $data = array_merge($data, $this->fileMetadata($file, $path));

        try {
            $document = Document::create($data);
        } catch (Throwable $exception) {
            $this->deleteFile($path);

            throw $exception;
        }

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Dokumentasi berhasil diunggah.');
    }

    /**
     * Display the given document.
     */
    public function show(Request $request, Document $document): View
    {
        $this->authorize('view', $document);

        $document->load(['user:id,name', 'activity:id,title']);

        $user = $request->user();

        return view('documents.show', [
            'document' => $document,
            'canUpdate' => $user->can('update', $document),
            'canDelete' => $user->can('delete', $document),
            'canDownload' => $user->can('download', $document),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Show the form for editing the given document.
     */
    public function edit(Request $request, Document $document): View
    {
        $this->authorize('update', $document);

        return view('documents.edit', [
            'document' => $document,
            'activities' => $this->availableActivities(),
            'types' => $this->typeOptions($document->type),
            'unreadNotifications' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    /**
     * Update the given document, replacing its file when a new one is uploaded.
     */
    public function update(UpdateDocumentRequest $request, Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $data = $request->validated();
        unset($data['file']);

        $oldPath = $document->file_path;
        $newPath = null;
        $file = $request->file('file');

        if ($file instanceof UploadedFile) {
            $newPath = $file->store(self::FILE_DIRECTORY, self::FILE_DISK);

            if (! is_string($newPath)) {
                throw new RuntimeException('File dokumentasi gagal disimpan.');
            }

            $data = array_merge($data, $this->fileMetadata($file, $newPath));
        }

        try {
            $document->update($data);
        } catch (Throwable $exception) {
            $this->deleteFile($newPath);

            throw $exception;
        }

        if ($newPath !== null && $oldPath !== $newPath) {
            $this->deleteFile($oldPath);
        }

        return redirect()
            ->route('documents.show', $document)
            ->with('status', 'Dokumentasi berhasil diperbarui.');
    }

    /**
     * Delete the given document and its private file.
     */
    public function destroy(Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $path = $document->file_path;

        $document->delete();
        $this->deleteFile($path);

        return redirect()
            ->route('documents.index')
            ->with('status', 'Dokumentasi berhasil dihapus.');
    }

    /**
     * Build the file metadata stored alongside the document.
     *
     * @return array{file_path: string, file_name: string, file_mime: string|null, file_size: int}
     */
    private function fileMetadata(UploadedFile $file, string $path): array
    {
        return [
            'file_path' => $path,
            'file_name' => $this->safeFileName($file),
            'file_mime' => $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
        ];
    }

    /**
     * Keep the original file name safe and within the database column limit.
     */
    private function safeFileName(UploadedFile $file): string
    {
        $name = basename($file->getClientOriginalName());

        if ($name === '') {
            $name = 'dokumen';
        }

        return mb_substr($name, 0, 255);
    }

    /**
     * Delete a managed document file without touching unrelated files.
     */
    private function deleteFile(?string $path): void
    {
        if ($path === null || $path === '' || ! str_starts_with($path, self::FILE_DIRECTORY.'/')) {
            return;
        }

        Storage::disk(self::FILE_DISK)->delete($path);
    }

    /**
     * Normalise a date filter to Y-m-d or ignore invalid input.
     */
    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }

    /**
     * Get the type options used by the forms and filters.
     *
     * @return array<int, string>
     */
    private function typeOptions(?string $current = null): array
    {
        $types = Document::TYPES;
        $existingTypes = Document::query()
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->filter()
            ->all();

        $types = array_values(array_unique(array_merge($types, $existingTypes)));

        if ($current !== null && $current !== '' && ! in_array($current, $types, true)) {
            $types[] = $current;
        }

        return $types;
    }

    /**
     * Get activities that can be linked to a document.
     *
     * @return Collection<int, Activity>
     */
    private function availableActivities(): Collection
    {
        return Activity::query()
            ->orderBy('title')
            ->get(['id', 'title']);
    }
}
