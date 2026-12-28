<?php

namespace App\Filament\Resources\Feedback\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\Feedback\FeedbackResource;
use App\Models\Feedback;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListFeedback extends ListRecords
{
    use RefreshesLive;

    protected static string $resource = FeedbackResource::class;

    public function getTabs(): array
    {
        $unread = Feedback::unread()->count();
        $low = Feedback::lowRating()->count();

        return [
            'unread' => Tab::make('ยังไม่อ่าน')
                ->modifyQueryUsing(fn (Builder $query) => $query->unread())
                ->badge($unread ?: null)
                ->badgeColor('warning'),
            'low' => Tab::make('ควรปรับปรุง (1–2 ดาว)')
                ->modifyQueryUsing(fn (Builder $query) => $query->lowRating())
                ->badge($low ?: null)
                ->badgeColor('danger'),
            'all' => Tab::make('ทั้งหมด'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Feedback::unread()->exists() ? 'unread' : 'all';
    }
}
