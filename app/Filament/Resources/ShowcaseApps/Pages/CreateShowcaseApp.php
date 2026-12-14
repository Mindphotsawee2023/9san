<?php

namespace App\Filament\Resources\ShowcaseApps\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\ShowcaseApps\ShowcaseAppResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShowcaseApp extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = ShowcaseAppResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
