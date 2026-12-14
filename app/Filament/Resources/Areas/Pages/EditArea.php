<?php

namespace App\Filament\Resources\Areas\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Areas\AreaResource;
use Filament\Resources\Pages\EditRecord;

class EditArea extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = AreaResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
