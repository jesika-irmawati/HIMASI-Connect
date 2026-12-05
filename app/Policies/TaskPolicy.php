<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Determine whether the user can view activity tasks.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('activity.task.view');
    }

    /**
     * Determine whether the user can view the given task.
     */
    public function view(User $user, Task $task): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create an activity task.
     */
    public function create(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('activity.task.manage');
    }

    /**
     * Determine whether the user can update the given task.
     */
    public function update(User $user, Task $task): bool
    {
        return $this->create($user);
    }

    /**
     * Determine whether the user can delete the given task.
     */
    public function delete(User $user, Task $task): bool
    {
        return $this->create($user);
    }
}
