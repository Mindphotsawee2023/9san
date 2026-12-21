<?php

namespace App\Filament\Resources\CourseMenuGroups\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\CourseMenuGroups\CourseMenuGroupResource;
use Filament\Resources\Pages\EditRecord;

class EditCourseMenuGroup extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = CourseMenuGroupResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [CourseMenuGroupResource::deleteAction()];
    }
}
