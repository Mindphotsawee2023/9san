<?php

namespace App\Filament\Resources\CourseMenuGroups\Pages;

use App\Filament\Resources\CourseMenuGroups\CourseMenuGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourseMenuGroups extends ListRecords
{
    protected static string $resource = CourseMenuGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('เพิ่มกลุ่ม')];
    }
}
