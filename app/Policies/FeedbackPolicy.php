<?php

namespace App\Policies;

use App\Models\Feedback;
use App\Models\User;

/**
 * Comments come from the public site and are never edited. Every account that may
 * read requests can read them and mark them read; only the owner deletes.
 */
class FeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAbility('requests.read');
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return false;
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        return $user->is_active && $user->isOwner();
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && $user->isOwner();
    }
}
