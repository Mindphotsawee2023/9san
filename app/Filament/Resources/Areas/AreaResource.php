<?php

namespace App\Filament\Resources\Areas;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Areas\Pages\EditArea;
use App\Filament\Resources\Areas\Pages\ListAreas;
use App\Filament\Support\PaymentAccountFields;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Area;
use App\Models\AreaImage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AreaResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Area::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'ตั้งค่าการจอง';

    protected static ?string $navigationLabel = 'พื้นที่';

    protected static ?string $modelLabel = 'พื้นที่';

    protected static ?string $pluralModelLabel = 'พื้นที่';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลพื้นที่')
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                    ->schema([
                        TextInput::make('code')
                            ->label('รหัสพื้นที่')
                            ->helperText('ภาษาอังกฤษหรือตัวเลข เช่น w5 ใช้ภายในระบบ')
                            ->required()
                            ->alphaDash()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('capacity')
                            ->label('รับได้สูงสุด (คนต่อรอบ)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(50)
                            ->default(1)
                            ->required(),
                        Toggle::make('exclusive')
                            ->label('เหมาทั้งพื้นที่')
                            ->helperText('ปิด = แบ่งที่นั่ง: รอบเดียวกันรับได้หลายการจองจนครบจำนวนคน · เปิด = การจอง 1 รายการได้ทั้งพื้นที่ในรอบนั้น')
                            ->default(false)
                            ->inline(false),
                        Toggle::make('is_active')
                            ->label('เปิดให้จอง')
                            ->default(true)
                            ->inline(false),
                    ]),
                TranslatableFields::make('name', 'ชื่อพื้นที่', maxLength: 100),
                TranslatableFields::make('description', 'คำอธิบาย', textarea: true, required: false, maxLength: 500),
                Section::make('บัญชีรับเงิน')
                    ->description('ผู้จองเลือกบัญชีที่โอนเองในหน้าจอง')
                    ->schema([PaymentAccountFields::picker(fn () => false)]),
                Section::make('รูปภาพ')
                    ->description('สูงสุด '.AreaImage::MAX_PER_AREA.' รูป รูปแรกใช้เป็นภาพหลักในหน้าจอง ลากเพื่อเรียงลำดับได้')
                    ->schema([
                        Repeater::make('images')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->maxItems(AreaImage::MAX_PER_AREA)
                            ->defaultItems(0)
                            ->addActionLabel('เพิ่มรูป')
                            ->grid(['default' => 1, 'sm' => 2, 'lg' => 4])
                            ->simple(
                                FileUpload::make('path')
                                    ->label('รูป')
                                    ->image()
                                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                                    ->disk('public')
                                    ->directory('areas')
                                    ->maxSize(4096)
                                    ->imageEditor()
                                    ->required(),
                            ),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('images')->withCount([
                'bookings as upcoming_bookings_count' => fn (Builder $q) => $q->holding()->whereDate('date', '>=', today()),
            ]))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('images.path')
                    ->label('รูป')
                    ->disk('public')
                    ->limit(1)
                    ->square()
                    ->visibleFrom('md'),
                TextColumn::make('name')
                    ->label('ชื่อพื้นที่')
                    ->description(fn (Area $record) => $record->description)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('capacity')->label('คน/รอบ')->alignCenter()->visibleFrom('md')
                    ->description(fn (Area $record) => $record->exclusive ? 'เหมาทั้งพื้นที่' : 'แบ่งที่นั่ง'),
                TextColumn::make('upcoming_bookings_count')->label('จองล่วงหน้า')->alignCenter()->visibleFrom('md'),
                ToggleColumn::make('is_active')
                    ->label('เปิดให้จอง')
                    ->disabled(fn (Area $record) => $record->archived_at !== null)
                    ->afterStateUpdated(fn (Area $record, $state) => Notification::make()
                        ->title($record->name.($state ? ' เปิดให้จองแล้ว' : ' ปิดการจองแล้ว'))
                        ->success()->send()),
            ])
            ->filters([
                TernaryFilter::make('archived')
                    ->label('พื้นที่ที่เก็บถาวร')
                    ->placeholder('ไม่แสดง')
                    ->trueLabel('แสดงเฉพาะที่เก็บถาวร')
                    ->falseLabel('ไม่แสดง')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('archived_at'),
                        false: fn (Builder $query) => $query->whereNull('archived_at'),
                        blank: fn (Builder $query) => $query->whereNull('archived_at'),
                    ),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    Action::make('archive')
                        ->label('เก็บถาวร')
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->color('gray')
                        ->visible(fn (Area $record) => $record->archived_at === null)
                        ->requiresConfirmation()
                        ->modalHeading(fn (Area $record) => 'เก็บพื้นที่ '.$record->name.' ถาวร')
                        ->modalDescription('พื้นที่จะหายจากหน้าจอง แต่ประวัติการจองยังอยู่ครบ นำกลับมาใช้ได้ภายหลัง')
                        ->action(function (Area $record) {
                            $record->update(['archived_at' => now(), 'is_active' => false]);
                            Notification::make()->title('เก็บถาวรแล้ว')->success()->send();
                        }),
                    Action::make('restore')
                        ->label('นำกลับมาใช้')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->visible(fn (Area $record) => $record->archived_at !== null)
                        ->action(function (Area $record) {
                            $record->update(['archived_at' => null]);
                            Notification::make()->title('นำกลับมาแล้ว (ยังปิดการจองอยู่ เปิดได้จากสวิตช์)')->success()->send();
                        }),
                ])->tooltip('คำสั่งเพิ่มเติม'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAreas::route('/'),
            'create' => CreateArea::route('/create'),
            'edit' => EditArea::route('/{record}/edit'),
        ];
    }
}
