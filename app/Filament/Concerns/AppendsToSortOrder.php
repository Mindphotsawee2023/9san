<?php

namespace App\Filament\Concerns;

/** For Create pages of drag-sorted lists: a new record goes to the end, not the top. */
trait AppendsToSortOrder
{
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sort_order'] = (int) static::getModel()::max('sort_order') + 1;

        return $data;
    }
}
