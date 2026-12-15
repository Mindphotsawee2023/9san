<?php

namespace App\Filament\Resources\AppOrders\Pages;

use App\Filament\Resources\AppOrders\AppOrderActions;
use App\Filament\Resources\AppOrders\AppOrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAppOrder extends ViewRecord
{
    protected static string $resource = AppOrderResource::class;

    public function getTitle(): string
    {
        return 'คำสั่งซื้อ '.$this->getRecord()->code;
    }

    protected function getHeaderActions(): array
    {
        return AppOrderActions::all();
    }
}
