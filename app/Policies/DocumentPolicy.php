<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine whether the user can view the document list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('document.view');
    }

    /**
     * Determine whether the user can view the given document.
     */
    public function view(User $user, Document $document): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can upload a document.
     */
    public function create(User $user): bool
    {
        return $user->isActive()
            && $user->hasPermission('document.create');
    }

    /**
     * Determine whether the user can update the given document.
     */
    public function update(User $user, Document $document): bool
    {
        return $user->isActive()
            && $user->hasPermission('document.update');
    }

    /**
     * Determine whether the user can delete the given document.
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->isActive()
            && $user->hasPermission('document.delete');
    }

    /**
     * Determine whether the user can download the given document.
     */
    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document)
            && $user->hasPermission('document.download');
    }
}
