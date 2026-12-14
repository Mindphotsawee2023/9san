<?php

namespace App\Filament\Resources\Photos\Pages;

use App\Filament\Concerns\AppendsToSortOrder;
use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Photos\PhotoResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePhoto extends CreateRecord
{
    use AppendsToSortOrder;
    use SavesTranslations;

    protected static string $resource = PhotoResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
