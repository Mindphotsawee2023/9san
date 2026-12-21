<?php

namespace App\Filament\Resources\CourseMenuGroups\Pages;

use App\Filament\Concerns\AppendsToSortOrder;
use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\CourseMenuGroups\CourseMenuGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseMenuGroup extends CreateRecord
{
    use AppendsToSortOrder;
    use SavesTranslations;

    protected static string $resource = CourseMenuGroupResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
