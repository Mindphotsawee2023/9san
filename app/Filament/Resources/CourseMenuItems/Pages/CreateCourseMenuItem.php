<?php

namespace App\Filament\Resources\CourseMenuItems\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\CourseMenuItems\CourseMenuItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseMenuItem extends CreateRecord
{
    use SavesTranslations;

    protected static string $resource = CourseMenuItemResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /** Items need a unique key; owners never see it. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['key'] = 'item-'.strtolower(\Illuminate\Support\Str::random(10));

        return $data;
    }}
