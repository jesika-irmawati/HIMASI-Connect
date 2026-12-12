<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Task;
use App\Models\Voting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ActivityService
{
    /**
     * Number of activities shown per page.
     */
    public const PER_PAGE = 9;

    /**
     * Number of upcoming activities shown in the sidebar.
     */
    public const UPCOMING_LIMIT = 5;

    /**
     * Disk and directory used to store activity images.
     */
    private const IMAGE_DISK = 'public';

    private const IMAGE_DIRECTORY = 'activities';

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Paginate activities with the optional status and search filters.
     */
    public function paginate(
        ?string $status = null,
        string $search = '',
        int $perPage = self::PER_PAGE
    ): LengthAwarePaginator {
        return Activity::query()
            ->with('voting:id,title')
            ->search($search)
            ->when($status !== null, fn (Builder $query): Builder => $query->status($status))
            ->orderByRaw("CASE status WHEN 'ongoing' THEN 0 WHEN 'upcoming' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderBy('starts_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get the nearest upcoming activities.
     *
     * @return Collection<int, Activity>
     */
    public function upcoming(int $limit = self::UPCOMING_LIMIT): Collection
    {
        return Activity::query()
            ->upcoming()
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get votings that can still be linked to an activity.
     *
     * @return Collection<int, Voting>
     */
    public function availableVotings(?Activity $activity = null): Collection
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
     * Create an activity and store its optional image.
     *
     * @param  array<string, mixed>  $data
     */
    public function createActivity(array $data, ?UploadedFile $image = null): Activity
    {
        $imagePath = $this->storeImage($image);

        if ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        try {
            return Activity::create($data);
        } catch (Throwable $exception) {
            $this->deleteImage($imagePath);

            throw $exception;
        }
    }

    /**
     * Update an activity and replace or remove its image when requested.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateActivity(
        Activity $activity,
        array $data,
        ?UploadedFile $image = null,
        bool $removeImage = false
    ): Activity {
        $oldImage = $activity->image;
        $newImage = $this->storeImage($image);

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

        return $activity;
    }

    /**
     * Delete an activity and its stored image.
     */
    public function deleteActivity(Activity $activity): void
    {
        $imagePath = $activity->image;

        $activity->delete();
        $this->deleteImage($imagePath);
    }

    /**
     * Create a task for the given activity and notify its assignee.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTask(Activity $activity, array $data): Task
    {
        $task = DB::transaction(function () use ($activity, $data): Task {
            return $activity->tasks()->create($data);
        });

        $this->notifyAssignee($task);

        return $task;
    }

    /**
     * Update the given task and notify a newly assigned user.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTask(Task $task, array $data): Task
    {
        $previousAssigneeId = $task->user_id;

        DB::transaction(function () use ($task, $data): void {
            $task->update($data);
        });

        if ((int) $previousAssigneeId !== (int) $task->user_id) {
            $this->notifyAssignee($task);
        }

        return $task;
    }

    /**
     * Delete the given task.
     */
    public function deleteTask(Task $task): void
    {
        $task->delete();
    }

    /**
     * Send the assignment notification without failing the task operation.
     */
    private function notifyAssignee(Task $task): void
    {
        try {
            $this->notifications->notifyTaskAssigned($task);
        } catch (Throwable $exception) {
            Log::error(__('Gagal membuat notifikasi penugasan kegiatan.'), [
                'task_id' => $task->getKey(),
                'user_id' => $task->user_id,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Store an uploaded activity image on the public disk.
     */
    private function storeImage(?UploadedFile $image): ?string
    {
        if ($image === null) {
            return null;
        }

        $path = $image->storeAs(self::IMAGE_DIRECTORY, $image->hashName(), self::IMAGE_DISK);

        if (! is_string($path)) {
            throw new RuntimeException(__('Gambar kegiatan gagal disimpan.'));
        }

        return $path;
    }

    /**
     * Delete an activity image when it exists.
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
}
