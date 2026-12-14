<?php

namespace App\Filament\Resources\TimeSlots\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\TimeSlots\TimeSlotResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTimeSlot extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = TimeSlotResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
