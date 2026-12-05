<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    /**
     * Determine whether the user can view the announcement list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.view');
    }

    /**
     * Determine whether the user can view the given announcement.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        return $this->viewAny($user)
            && ($announcement->isPublished() || $this->viewAll($user));
    }

    /**
     * Determine whether the user can see announcements in every status.
     */
    public function viewAll(User $user): bool
    {
        return $user->isActive() && (
            $user->hasPermission('announcement.create')
            || $user->hasPermission('announcement.update')
            || $user->hasPermission('announcement.delete')
            || $user->hasPermission('announcement.publish')
            || $user->hasPermission('announcement.archive')
        );
    }

    /**
     * Determine whether the user can create an announcement.
     */
    public function create(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.create');
    }

    /**
     * Determine whether the user can update the given announcement.
     */
    public function update(User $user, Announcement $announcement): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.update');
    }

    /**
     * Determine whether the user can delete the given announcement.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.delete');
    }

    /**
     * Determine whether the user can publish the given announcement.
     */
    public function publish(User $user, Announcement $announcement): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.publish')
            && $announcement->status !== 'published';
    }

    /**
     * Determine whether the user can archive the given announcement.
     */
    public function archive(User $user, Announcement $announcement): bool
    {
        return $user->isActive()
            && $user->hasPermission('announcement.archive')
            && $announcement->status !== 'archived';
    }
}
