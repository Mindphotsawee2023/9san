<?php

namespace App\Filament\Resources\PhotoTopics\Pages;

use App\Filament\Resources\PhotoTopics\PhotoTopicResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhotoTopics extends ListRecords
{
    protected static string $resource = PhotoTopicResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('เพิ่มหมวดรูป')];
    }
}
