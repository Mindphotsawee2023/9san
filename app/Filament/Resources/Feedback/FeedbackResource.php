<?php

namespace App\Filament\Resources\Feedback;

use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\Feedback\Pages\ViewFeedback;
use App\Models\Feedback;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class FeedbackResource extends Resource
{
    protected static ?string $model = Feedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $navigationLabel = 'ความคิดเห็น';

    protected static ?string $modelLabel = 'ความคิดเห็น';

    protected static ?string $pluralModelLabel = 'ความคิดเห็น';

    protected static ?string $slug = 'feedback';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = Feedback::unread()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'ความคิดเห็นที่ยังไม่ได้อ่าน';
    }

    /** "★★★★☆ ประทับใจ" — stars for a glance, words for clarity. */
    public static function ratingText(?int $rating): string
    {
        if ($rating === null) {
            return 'ไม่ได้ให้คะแนน';
        }

        return str_repeat('★', $rating).str_repeat('☆', 5 - $rating).' '.(Feedback::RATING_LABELS[$rating] ?? '');
    }

    public static function ratingColor(?int $rating): string
    {
        return match (true) {
            $rating === null => 'gray',
            $rating >= 4 => 'success',
            $rating === 3 => 'warning',
            default => 'danger',
        };
    }

    public static function markReadAction(): Action
    {
        return Action::make('markRead')
            ->label('ทำเครื่องหมายว่าอ่านแล้ว')
            ->icon(Heroicon::OutlinedCheck)
            ->visible(fn (Feedback $record) => $record->read_at === null)
            ->action(fn (Feedback $record) => $record->markRead());
    }

    public static function markUnreadAction(): Action
    {
        return Action::make('markUnread')
            ->label('ทำเครื่องหมายว่ายังไม่อ่าน')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->visible(fn (Feedback $record) => $record->read_at !== null)
            ->action(fn (Feedback $record) => $record->markUnread());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Feedback $record) => static::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('ไม่มีความคิดเห็นในหมวดนี้')
            ->columns([
                TextColumn::make('message')
                    ->label('ความคิดเห็น')
                    ->searchable(['message', 'name'])
                    ->limit(110)
                    ->wrap()
                    ->weight(fn (Feedback $record) => $record->read_at ? null : 'bold')
                    ->description(fn (Feedback $record) => ($record->read_at ? '' : 'ใหม่ · ')
                        .($record->name ?: 'ไม่ระบุชื่อ').' · '
                        .display_date($record->created_at, 'j M', false).' '.$record->created_at->format('H:i')),
                TextColumn::make('rating')
                    ->label('คะแนน')
                    ->badge()
                    ->getStateUsing(fn (Feedback $record) => $record->rating
                        ? str_repeat('★', $record->rating).str_repeat('☆', 5 - $record->rating)
                        : '—')
                    ->tooltip(fn (Feedback $record) => self::ratingText($record->rating))
                    ->color(fn (Feedback $record) => self::ratingColor($record->rating))
                    ->sortable(),
                TextColumn::make('topic')
                    ->label('เรื่อง')
                    ->formatStateUsing(fn ($state) => Feedback::TOPIC_LABELS[$state] ?? $state)
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('visit_status')
                    ->label('ผู้ส่ง')
                    ->formatStateUsing(fn ($state) => Feedback::VISIT_LABELS[$state] ?? $state)
                    ->placeholder('—')
                    ->wrap()
                    ->visibleFrom('lg'),
            ])
            ->filters([
                SelectFilter::make('topic')->label('เรื่อง')->options(Feedback::TOPIC_LABELS),
                SelectFilter::make('rating')->label('คะแนน')->options(Feedback::RATING_LABELS),
                SelectFilter::make('visit_status')->label('ผู้ส่ง')->options(Feedback::VISIT_LABELS),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::markReadAction(),
                    self::markUnreadAction(),
                    DeleteAction::make()->label('ลบ'),
                ])->tooltip('คำสั่งเพิ่มเติม'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markReadMany')
                        ->label('ทำเครื่องหมายว่าอ่านแล้ว')
                        ->icon(Heroicon::OutlinedCheck)
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records->each->markRead()),
                    DeleteBulkAction::make()->label('ลบที่เลือก'),
                ])->label('เลือกหลายรายการ'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        // Filament passes the value by parameter name, so it must be called $state.
        $dateTime = fn ($state) => $state ? display_date($state, 'j M').' '.$state->format('H:i') : '—';

        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อความ')->schema([
                    TextEntry::make('message')
                        ->hiddenLabel()
                        ->size('lg')
                        ->formatStateUsing(fn ($state) => nl2br(e(trim($state)), false))
                        ->html()
                        ->extraAttributes(['style' => 'line-height:1.75']),
                ]),
                Section::make('รายละเอียด')->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextEntry::make('rating')
                            ->label('คะแนน')
                            ->badge()
                            ->getStateUsing(fn (Feedback $record) => self::ratingText($record->rating))
                            ->color(fn (Feedback $record) => self::ratingColor($record->rating)),
                        TextEntry::make('topic')
                            ->label('เรื่อง')
                            ->formatStateUsing(fn ($state) => Feedback::TOPIC_LABELS[$state] ?? $state)
                            ->placeholder('—'),
                        TextEntry::make('name')->label('ชื่อผู้ส่ง')->placeholder('ไม่ระบุชื่อ'),
                        TextEntry::make('visit_status')
                            ->label('ผู้ส่ง')
                            ->formatStateUsing(fn ($state) => Feedback::VISIT_LABELS[$state] ?? $state)
                            ->placeholder('—'),
                        TextEntry::make('created_at')->label('ส่งเมื่อ')->formatStateUsing($dateTime),
                        TextEntry::make('read_at')->label('เปิดอ่านครั้งแรก')->placeholder('—')->formatStateUsing($dateTime),
                    ]),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedback::route('/'),
            'view' => ViewFeedback::route('/{record}'),
        ];
    }
}
