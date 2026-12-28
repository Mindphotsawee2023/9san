<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/**
 * Re-render when the live-updates script says something changed
 * (resources/views/filament/live-updates.blade.php). A record page reloads its record first.
 */
trait RefreshesLive
{
    #[On('admin-live-refresh')]
    public function refreshLive(): void
    {
        if (property_exists($this, 'record') && $this->record instanceof Model && $this->record->exists) {
            $this->record->refresh();
        }
    }
}
