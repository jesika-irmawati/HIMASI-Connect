<?php

namespace App\Http\Requests\Activity;

class UpdateTaskRequest extends StoreTaskRequest
{
    /**
     * Determine if the user is authorized to update the task.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && $user->hasPermission('activity.task.manage');
    }
}
