<?php

namespace App\Http\Controllers;

use App\Http\Requests\Activity\StoreTaskRequest;
use App\Http\Requests\Activity\UpdateTaskRequest;
use App\Models\Activity;
use App\Models\Task;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;

class ActivityTaskController extends Controller
{
    public function __construct(private ActivityService $activities) {}

    /**
     * Store a newly created task for the given activity.
     */
    public function store(StoreTaskRequest $request, Activity $activity): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $this->activities->createTask($activity, $request->validated());

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', __('Tugas berhasil ditambahkan.'));
    }

    /**
     * Update the given task.
     */
    public function update(UpdateTaskRequest $request, Activity $activity, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $this->activities->updateTask($task, $request->validated());

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', __('Tugas berhasil diperbarui.'));
    }

    /**
     * Delete the given task.
     */
    public function destroy(Activity $activity, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $this->activities->deleteTask($task);

        return redirect()
            ->route('activities.show', $activity)
            ->with('status', __('Tugas berhasil dihapus.'));
    }
}
