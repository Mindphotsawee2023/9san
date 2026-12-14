<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Models\CourseSession;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Dates of a course. A session with sign-ups can be switched off but not deleted. */
class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'รอบเรียน';

    protected static ?string $modelLabel = 'รอบเรียน';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                DatePicker::make('date')
                    ->label('วันที่เรียน')
                    ->native(false)
                    ->displayFormat('j M Y')
                    ->minDate(fn (?CourseSession $record) => $record ? null : today())
                    ->required(),
                TextInput::make('capacity')
                    ->label('จำนวนที่นั่ง')
                    ->numeric()
                    ->integer()
                    ->minValue(fn (?CourseSession $record) => max(1, $record?->registrations()->whereIn('status', ['pending', 'confirmed', 'completed'])->count() ?? 1))
                    ->maxValue(500)
                    ->default(fn () => $this->getOwnerRecord()->capacity ?: 10)
                    ->required(),
                TimePicker::make('start_time')->label('เริ่ม')->seconds(false),
                TimePicker::make('end_time')->label('สิ้นสุด')->seconds(false)->after('start_time'),
                Toggle::make('is_active')->label('เปิดรับสมัคร')->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withTakenSeats()->withCount('registrations'))
            ->defaultSort('date')
            ->emptyStateHeading('ยังไม่มีรอบเรียน')
            ->emptyStateDescription('เพิ่มรอบเรียนเพื่อเปิดรับสมัคร')
            ->columns([
                TextColumn::make('date')
                    ->label('วันที่')
                    ->formatStateUsing(fn ($state) => display_date($state, 'D j M'))
                    ->description(fn (CourseSession $record) => $record->timeRange() ?: null),
                TextColumn::make('taken_seats')
                    ->label('ที่นั่ง')
                    ->formatStateUsing(fn ($state, CourseSession $record) => $state.' / '.$record->capacity)
                    ->badge()
                    ->color(fn (CourseSession $record) => $record->seatsLeft() === 0 ? 'danger' : 'gray'),
                ToggleColumn::make('is_active')
                    ->label('เปิดรับสมัคร')
                    ->afterStateUpdated(fn ($state) => Notification::make()->title($state ? 'เปิดรับสมัครรอบนี้แล้ว' : 'ปิดรับสมัครรอบนี้แล้ว')->success()->send()),
            ])
            ->filters([
                TernaryFilter::make('past')
                    ->label('ช่วงเวลา')
                    ->placeholder('ตั้งแต่วันนี้')
                    ->trueLabel('ที่ผ่านมาแล้ว')
                    ->falseLabel('ตั้งแต่วันนี้')
                    ->queries(
                        true: fn (Builder $query) => $query->whereDate('date', '<', today())->reorder('date', 'desc'),
                        false: fn (Builder $query) => $query->whereDate('date', '>=', today()),
                        blank: fn (Builder $query) => $query->whereDate('date', '>=', today()),
                    ),
            ])
            ->headerActions([
                CreateAction::make()->label('เพิ่มรอบเรียน')->createAnother(false),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()
                    ->label('ลบ')
                    ->visible(fn (CourseSession $record) => $record->registrations_count === 0)
                    ->modalDescription('ลบได้เฉพาะรอบที่ยังไม่มีผู้สมัคร'),
            ]);
    }
}
