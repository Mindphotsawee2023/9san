<?php

namespace App\Filament\Resources\ServicePurposes\Pages;

use App\Filament\Resources\ServicePurposes\ServicePurposeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServicePurposes extends ListRecords
{
    protected static string $resource = ServicePurposeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('เพิ่มหัวข้อ')];
    }
}
