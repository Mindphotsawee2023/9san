<?php

namespace App\Filament\Resources\Areas\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Areas\AreaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArea extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = AreaResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
