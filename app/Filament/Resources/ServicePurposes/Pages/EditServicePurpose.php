<?php

namespace App\Filament\Resources\ServicePurposes\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\ServicePurposes\ServicePurposeResource;
use Filament\Resources\Pages\EditRecord;

class EditServicePurpose extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = ServicePurposeResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
