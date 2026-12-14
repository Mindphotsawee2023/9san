<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourse extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = CourseResource::class;

    /** Straight to the edit page, where the sessions are added. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
