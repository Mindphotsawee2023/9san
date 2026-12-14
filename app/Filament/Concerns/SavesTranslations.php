<?php

namespace App\Filament\Concerns;

use App\Filament\Support\TranslatableFields;
use Illuminate\Database\Eloquent\Model;

/**
 * For Create/Edit pages of spatie-translatable models: fills the form with every
 * language ({th, en, zh}) and saves them, removing languages left empty.
 */
trait SavesTranslations
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach ($this->getRecord()->getTranslatableAttributes() as $key) {
            $data[$key] = $this->getRecord()->getTranslations($key);
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $model = static::getModel();
        $record = new $model;

        return $this->saveWithTranslations($record, $data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->saveWithTranslations($record, $data);
    }

    private function saveWithTranslations(Model $record, array $data): Model
    {
        $translations = [];
        foreach ($record->getTranslatableAttributes() as $key) {
            if (array_key_exists($key, $data)) {
                $translations[$key] = TranslatableFields::clean($data[$key]);
                unset($data[$key]);
            }
        }

        $record->fill($data);
        foreach ($translations as $key => $values) {
            $record->replaceTranslations($key, $values);
        }
        $record->save();

        return $record;
    }
}
