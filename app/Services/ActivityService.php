<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * Create a task for the given activity and notify its assignee.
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
            Log::error('Gagal membuat notifikasi penugasan kegiatan.', [
                'task_id' => $task->getKey(),
                'user_id' => $task->user_id,
                'exception' => $exception,
            ]);
        }
    }
}
