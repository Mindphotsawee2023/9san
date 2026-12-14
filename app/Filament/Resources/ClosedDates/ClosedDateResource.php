<?php

namespace App\Filament\Resources\ClosedDates;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\ClosedDates\Pages\ManageClosedDates;
use App\Models\Area;
use App\Models\ClosedDate;
use App\Models\TimeSlot;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ClosedDateResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = ClosedDate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'ตั้งค่าการจอง';

    protected static ?string $navigationLabel = 'วันปิดสวน';

    protected static ?string $modelLabel = 'วันปิด';

    protected static ?string $pluralModelLabel = 'วันปิดสวน';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                DatePicker::make('date')
                    ->label('วันที่ปิด')
                    ->native(false)
                    ->displayFormat('j M Y')
                    ->minDate(today())
                    ->default(today())
                    ->required(),
                Select::make('area_id')
                    ->label('พื้นที่')
                    ->placeholder('ทุกพื้นที่')
                    ->options(fn () => Area::whereNull('archived_at')->orderBy('sort_order')->get()->pluck('name', 'id')),
                Select::make('time_slot_id')
                    ->label('รอบเวลา')
                    ->placeholder('ทั้งวัน')
                    ->options(fn () => TimeSlot::orderBy('sort_order')->get()->pluck('label', 'id')),
                TextInput::make('reason')
                    ->label('เหตุผล (เห็นเฉพาะทีมงาน)')
                    ->placeholder('เช่น ฝนตกหนัก, ซ่อมศาลา')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['area', 'timeSlot', 'creator']))
            ->defaultSort('date')
            ->emptyStateHeading('ยังไม่มีวันปิด')
            ->emptyStateDescription('สวนเปิดตามวันปกติที่ตั้งไว้ในหน้าตั้งค่าการจอง')
            ->columns([
                TextColumn::make('date')
                    ->label('วันที่')
                    ->formatStateUsing(fn ($state) => display_date($state))
                    ->description(fn (ClosedDate $record) => $record->reason)
                    ->wrap(),
                TextColumn::make('area.name')->label('พื้นที่')->placeholder('ทุกพื้นที่'),
                TextColumn::make('timeSlot.label')->label('รอบ')->placeholder('ทั้งวัน'),
                TextColumn::make('creator.name')->label('ปิดโดย')->visibleFrom('lg'),
            ])
            ->filters([
                TernaryFilter::make('past')
                    ->label('ช่วงเวลา')
                    ->placeholder('ตั้งแต่วันนี้')
                    ->trueLabel('ที่ผ่านมาแล้ว')
                    ->falseLabel('ตั้งแต่วันนี้')
                    ->queries(
                        true: fn ($query) => $query->whereDate('date', '<', today())->reorder('date', 'desc'),
                        false: fn ($query) => $query->whereDate('date', '>=', today()),
                        blank: fn ($query) => $query->whereDate('date', '>=', today()),
                    ),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('เปิดอีกครั้ง')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->modalHeading('เปิดให้จองอีกครั้ง')
                    ->modalDescription('ลบการปิดนี้ ลูกค้าจะจองช่วงนี้ได้ตามปกติ')
                    ->modalSubmitActionLabel('เปิดอีกครั้ง')
                    ->successNotificationTitle('เปิดให้จองแล้ว'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageClosedDates::route('/'),
        ];
    }
}
