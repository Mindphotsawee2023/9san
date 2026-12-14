<?php

namespace App\Filament\Resources\TimeSlots\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\TimeSlots\TimeSlotResource;
use Filament\Resources\Pages\EditRecord;

class EditTimeSlot extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = TimeSlotResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
