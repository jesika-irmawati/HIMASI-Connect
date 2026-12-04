<?php

namespace App\Policies;

use App\Models\Discussion;
use App\Models\User;

class DiscussionPolicy
{
    /**
     * Determine whether the user can reply to the discussion.
     */
    public function reply(User $user, Discussion $discussion): bool
    {
        return $user->isActive()
            && $user->hasPermission('forum.reply')
            && $discussion->isOpen();
    }

    /**
     * Determine whether the user can close the discussion.
     */
    public function close(User $user, Discussion $discussion): bool
    {
        return $user->isActive()
            && $user->hasPermission('forum.close')
            && $discussion->isOpen();
    }
}
