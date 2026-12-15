<?php

namespace App\Filament\Resources\ShowcaseApps\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\ShowcaseApps\ShowcaseAppResource;
use App\Filament\Resources\ShowcaseApps\Widgets\AppOrderStats;
use App\Models\ShowcaseApp;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditShowcaseApp extends EditRecord
{
    use SavesTranslations {
        mutateFormDataBeforeFill as fillTranslations;
    }

    protected static string $resource = ShowcaseAppResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // A manual uploaded before manuals were private: move it so the private field finds it.
        ShowcaseApp::movePdfToPrivate($data['manual_pdf_path'] ?? null);

        return $this->fillTranslations($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('ดูหน้าเว็บ')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (ShowcaseApp $record) => route('apps.show', $record), shouldOpenInNewTab: true)
                ->visible(fn (ShowcaseApp $record) => $record->is_published),
            DeleteAction::make()->label('ลบ'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [AppOrderStats::class];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
