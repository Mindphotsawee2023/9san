<?php

namespace App\Filament\Resources\ServiceCategories\Pages;

use App\Filament\Concerns\AppendsToSortOrder;
use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\ServiceCategories\ServiceCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceCategory extends CreateRecord
{
    use AppendsToSortOrder;
    use SavesTranslations;

    protected static string $resource = ServiceCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
