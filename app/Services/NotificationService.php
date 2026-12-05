<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Task;
use Illuminate\Support\Str;

class NotificationService
{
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
            'title' => Str::limit('Tugas baru: '.$task->title, 255, ''),
            'content' => 'Anda ditugaskan pada kegiatan "'
                .$task->activity->title
                .'" untuk tugas "'
                .$task->title
                .'".',
            'read_at' => null,
        ]);
    }
}
