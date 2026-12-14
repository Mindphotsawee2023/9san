<?php

namespace App\Filament\Resources\TimeSlots;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\TimeSlots\Pages\CreateTimeSlot;
use App\Filament\Resources\TimeSlots\Pages\EditTimeSlot;
use App\Filament\Resources\TimeSlots\Pages\ListTimeSlots;
use App\Filament\Support\TranslatableFields;
use App\Models\TimeSlot;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use UnitEnum;

class TimeSlotResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = TimeSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'ตั้งค่าการจอง';

    protected static ?string $navigationLabel = 'รอบเวลาและราคา';

    protected static ?string $modelLabel = 'รอบเวลา';

    protected static ?string $pluralModelLabel = 'รอบเวลา';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('label', 'ชื่อรอบ', maxLength: 60),
                Section::make('เวลาและราคา')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->schema([
                        TextInput::make('code')
                            ->label('รหัสรอบ')
                            ->helperText('ภาษาอังกฤษ เช่น morning ใช้ภายในระบบ')
                            ->required()
                            ->alphaDash()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TimePicker::make('start_time')
                            ->label('เริ่ม')
                            ->seconds(false)
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, $get, $set) => static::fillHours($get, $set)),
                        TimePicker::make('end_time')
                            ->label('สิ้นสุด')
                            ->seconds(false)
                            ->required()
                            ->after('start_time')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, $get, $set) => static::fillHours($get, $set)),
                        TextInput::make('hours')
                            ->label('จำนวนชั่วโมง')
                            ->helperText('คำนวณให้อัตโนมัติ แก้ได้')
                            ->numeric()
                            ->step(0.5)
                            ->minValue(0.5)
                            ->maxValue(24)
                            ->required(),
                        TextInput::make('price')
                            ->label('ราคา (บาท)')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('เปิดให้จอง')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    /** Suggest the hours from the start and end time so the owner rarely types it. */
    protected static function fillHours($get, $set): void
    {
        $start = $get('start_time');
        $end = $get('end_time');

        if (! $start || ! $end) {
            return;
        }

        $minutes = Carbon::parse($start)->diffInMinutes(Carbon::parse($end), false);

        if ($minutes > 0) {
            $set('hours', round($minutes / 60, 1));
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('bookings'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')
                    ->label('รอบ')
                    ->wrap()
                    ->description(fn (TimeSlot $record) => (float) $record->hours.' ชั่วโมง'),
                TextColumn::make('price')
                    ->label('ราคา')
                    ->formatStateUsing(fn ($state) => number_format((float) $state).' ฿')
                    ->alignEnd(),
                ToggleColumn::make('is_active')
                    ->label('เปิดให้จอง')
                    ->afterStateUpdated(fn (TimeSlot $record, $state) => Notification::make()
                        ->title($record->label.($state ? ' เปิดให้จองแล้ว' : ' ปิดการจองแล้ว'))
                        ->success()->send()),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()
                    ->label('ลบ')
                    ->visible(fn (TimeSlot $record) => $record->bookings_count === 0)
                    ->modalDescription('ลบได้เฉพาะรอบที่ยังไม่เคยมีการจอง ถ้าแค่ไม่อยากให้จอง ให้ปิดสวิตช์แทน'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimeSlots::route('/'),
            'create' => CreateTimeSlot::route('/create'),
            'edit' => EditTimeSlot::route('/{record}/edit'),
        ];
    }
}
