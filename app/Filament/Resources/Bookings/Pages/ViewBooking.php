<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Bookings\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    use RefreshesLive;

    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'การจอง '.$this->getRecord()->code;
    }

    protected function getHeaderActions(): array
    {
        return BookingActions::all();
    }
}
