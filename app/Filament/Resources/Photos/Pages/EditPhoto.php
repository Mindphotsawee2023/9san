<?php

namespace App\Filament\Resources\Photos\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Photos\PhotoResource;
use App\Support\LegacyMedia;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPhoto extends EditRecord
{
    use SavesTranslations {
        mutateFormDataBeforeFill as fillTranslations;
    }

    protected static string $resource = PhotoResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        LegacyMedia::ensureOnPublicDisk($data['path'] ?? null);

        return $this->fillTranslations($data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('ลบรูปนี้')];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
