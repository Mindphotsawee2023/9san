<?php

namespace App\Filament\Resources\CourseMenuItems\Pages;

use App\Filament\Resources\CourseMenuItems\CourseMenuItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourseMenuItems extends ListRecords
{
    protected static string $resource = CourseMenuItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('เพิ่มรายการ')];
    }
}
