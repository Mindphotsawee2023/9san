<?php

namespace App\Filament\Resources\Instructors\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Instructors\InstructorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInstructor extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = InstructorResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
