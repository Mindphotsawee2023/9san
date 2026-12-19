<?php

namespace App\Filament\Resources\Stories\Pages;

use App\Filament\Resources\Stories\StoryResource;
use App\Support\StoryDisplay;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListStories extends ListRecords
{
    protected static string $resource = StoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('display')
                ->label('ตั้งค่าการแสดงผล')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('gray')
                ->modalHeading('การแสดงผลหน้าเรื่องเล่าจากสวน')
                ->modalSubmitActionLabel('บันทึก')
                ->modalWidth('md')
                ->fillForm(fn (): array => StoryDisplay::settings())
                ->schema([
                    Select::make('per_row')
                        ->label('จำนวนบล็อกต่อแถว')
                        ->helperText('ใช้กับจอคอมพิวเตอร์ แท็บเล็ตแสดงแถวละ 2 และมือถือแถวละ 1 (ค่าเริ่มต้น '.StoryDisplay::PER_ROW_DEFAULT.')')
                        ->options(array_combine(StoryDisplay::PER_ROW_OPTIONS, array_map(fn (int $n) => $n.' บล็อก', StoryDisplay::PER_ROW_OPTIONS)))
                        ->selectablePlaceholder(false)
                        ->required(),
                    TextInput::make('per_page')
                        ->label('จำนวนเรื่องต่อหน้า')
                        ->helperText('ถ้ามีเรื่องมากกว่านี้ จะแบ่งเป็นหน้า ๆ (ค่าเริ่มต้น '.StoryDisplay::PER_PAGE_DEFAULT.') ใส่เป็นจำนวนเท่าของบล็อกต่อแถว เช่น 9 หรือ 12 แถวสุดท้ายจะเต็มพอดี')
                        ->numeric()
                        ->integer()
                        ->minValue(StoryDisplay::PER_PAGE_MIN)
                        ->maxValue(StoryDisplay::PER_PAGE_MAX)
                        ->suffix('เรื่อง')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    StoryDisplay::save($data['per_row'], $data['per_page']);
                    Notification::make()->title('บันทึกแล้ว')->body('หน้าเรื่องเล่าจากสวนแสดงตามค่าใหม่แล้ว')->success()->send();
                }),
            CreateAction::make()->label('เขียนเรื่องใหม่'),
        ];
    }
}
