<?php

namespace App\Filament\Resources\Stories\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Stories\StoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStory extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = StoryResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
