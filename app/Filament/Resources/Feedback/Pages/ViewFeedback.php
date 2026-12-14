<?php

namespace App\Filament\Resources\Feedback\Pages;

use App\Filament\Resources\Feedback\FeedbackResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewFeedback extends ViewRecord
{
    protected static string $resource = FeedbackResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->getRecord()->markRead();
    }

    public function getTitle(): string
    {
        return 'ความคิดเห็นจาก '.($this->getRecord()->name ?: 'ผู้ไม่ระบุชื่อ');
    }

    protected function getHeaderActions(): array
    {
        return [
            FeedbackResource::markUnreadAction()
                ->after(fn () => $this->redirect(FeedbackResource::getUrl('index'))),
            DeleteAction::make()->label('ลบ'),
        ];
    }
}
