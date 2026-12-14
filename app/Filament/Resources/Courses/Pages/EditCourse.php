<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Concerns\SavesTranslations;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCourse extends EditRecord
{
    use SavesTranslations;

    protected static string $resource = CourseResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->title ?: 'แก้ไขคอร์ส';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('ดูหน้าเว็บ')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->visible(fn () => $this->getRecord()->is_published)
                ->url(fn () => route('courses.show', $this->getRecord()), shouldOpenInNewTab: true),
        ];
    }
}
