<?php

namespace App\Filament\Concerns;

/** Settings that only the garden owner may see and change (agreed in phase 2). */
trait OwnerOnly
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }
}
