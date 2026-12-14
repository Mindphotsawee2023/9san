<?php

namespace App\Filament\Resources\Stories\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Stories\StoryResource;
use App\Models\Story;
use App\Support\LegacyMedia;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStory extends EditRecord
{
    use SavesTranslations {
        mutateFormDataBeforeFill as fillTranslations;
    }

    protected static string $resource = StoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        LegacyMedia::ensureOnPublicDisk($data['image_path'] ?? null);

        return $this->fillTranslations($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('ดูหน้าเว็บ')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (Story $record) => route('stories.show', $record), shouldOpenInNewTab: true)
                ->visible(fn (Story $record) => StoryResource::status($record) === 'published'),
            DeleteAction::make()->label('ลบ'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
