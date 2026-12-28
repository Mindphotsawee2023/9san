<?php

namespace App\Filament\Resources\ShowcaseApps\Pages;

use App\Filament\Resources\ShowcaseApps\ShowcaseAppResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShowcaseApps extends ListRecords
{
    protected static string $resource = ShowcaseAppResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('เพิ่มบริการใหม่')];
    }
}
