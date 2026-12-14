<?php

namespace App\Filament\Resources\CourseMenuItems\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\CourseMenuItems\CourseMenuItemResource;
use Filament\Resources\Pages\EditRecord;

class EditCourseMenuItem extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = CourseMenuItemResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
