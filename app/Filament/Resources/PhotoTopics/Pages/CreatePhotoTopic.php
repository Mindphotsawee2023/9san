<?php

namespace App\Filament\Resources\PhotoTopics\Pages;

use App\Filament\Concerns\AppendsToSortOrder;
use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\PhotoTopics\PhotoTopicResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePhotoTopic extends CreateRecord
{
    use AppendsToSortOrder;
    use SavesTranslations;

    protected static string $resource = PhotoTopicResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
