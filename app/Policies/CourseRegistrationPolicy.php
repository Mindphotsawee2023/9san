<?php

namespace App\Policies;

use App\Models\CourseRegistration;
use App\Models\User;

/**
 * Sign-ups come from the public site, so the panel has no create/edit/delete.
 * Every active account may read them (staff "read requests"); status changes
 * are separate actions checked against User::hasAbility().
 */
class CourseRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAbility('requests.read');
    }

    public function view(User $user, CourseRegistration $registration): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, CourseRegistration $registration): bool
    {
        return false;
    }

    public function delete(User $user, CourseRegistration $registration): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
