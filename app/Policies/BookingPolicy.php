<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Bookings come from the public site, so the panel has no create/edit/delete.
 * Status changes are separate actions, each checked against User::hasAbility().
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Booking $booking): bool
    {
        return false;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
