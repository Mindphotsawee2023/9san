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
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
                    ->description('สูงสุด '.AreaImage::MAX_PER_AREA.' รูป · กดรูปเพื่อตั้งค่า ลากเพื่อเรียงลำดับ · รูปหลักคือรูปที่แสดงในหน้าจอง')
                    ->schema([
                        // Thumbnails of every photo: pick the one to edit below, add, reorder.
                        ViewField::make('gallery')
                            ->hiddenLabel()
                            ->view('filament.area-image-gallery')
                            ->viewData(fn (Get $get) => [
                                'photos' => self::galleryPhotos($get('images')),
                                'max' => AreaImage::MAX_PER_AREA,
                            ])
                            ->dehydrated(false),
                        // Only the photo picked above is shown (area-image-gallery hides the rest).
                        Repeater::make('images')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->maxItems(AreaImage::MAX_PER_AREA)
                            ->defaultItems(0)
                            ->addActionLabel('เพิ่มรูป')
                            // Live, so adding / removing / reordering re-renders the thumbnails too.
                            ->live()
                            ->extraAttributes(fn (Repeater $component) => ['data-area-images' => $component->getKey()])
                            ->itemLabel(function (string $uuid, Repeater $component) {
                                $position = array_search($uuid, array_keys($component->getRawState() ?? []), true);

                                return $position === 0 ? 'ภาพหลัก (แสดงในหน้าจอง)' : 'รูปที่ '.($position + 1);
                            })
                            ->extraItemActions([
                                Action::make('makeMain')
                                    ->label('ตั้งเป็นรูปหลัก')
                                    ->icon(Heroicon::OutlinedStar)
                                    ->color('gray')
                                    ->button()
                                    ->size(Size::Small)
                                    ->visible(fn (array $arguments, Repeater $component) => array_key_first($component->getRawState() ?? []) !== $arguments['item'])
                                    ->action(function (array $arguments, Repeater $component): void {
                                        $items = $component->getRawState() ?? [];
                                        if (! array_key_exists($arguments['item'], $items)) {
                                            return;
                                        }
                                        // The first photo is the main one: move this one to the front.
                                        $component->rawState([$arguments['item'] => $items[$arguments['item']]] + $items);
                                        $component->callAfterStateUpdated();
                                    }),
                            ])
                            ->schema([
                                Grid::make(['default' => 1, 'lg' => 2])->schema([
                                    Group::make([
                                        FileUpload::make('path')
                                            ->label('รูป')
                                            ->image()
                                            ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                                            ->disk('public')
                                            ->directory('areas')
                                            ->maxSize(4096)
                                            ->imageEditor()
                                            ->live()
                                            ->required(),
                                        ToggleButtons::make('fit')
                                            ->label('การแสดง')
                                            ->options(AreaImage::FITS)
                                            ->default('cover')
                                            ->dehydrateStateUsing(fn ($state) => $state ?: 'cover')
                                            ->inline()
                                            ->live(),
                                        ToggleButtons::make('focus')
                                            ->label('จุดที่ให้เห็น')
                                            ->helperText('ส่วนของรูปที่จะไม่ถูกตัดออก')
                                            ->options(AreaImage::FOCUSES)
                                            ->default('c')
                                            ->dehydrateStateUsing(fn ($state) => $state ?: 'c')
                                            ->columns(['default' => 3])
                                            ->gridDirection('row') // rows of top / middle / bottom, as on the photo
                                            ->live()
                                            ->visible(fn (Get $get) => $get('fit') !== 'contain'),
                                    ]),
                                    ViewField::make('preview')
                                        ->label('ตัวอย่างในหน้าจอง')
                                        ->view('filament.area-image-preview')
                                        ->viewData(fn (Get $get) => [
                                            'url' => self::previewUrl($get('path')),
                                            'whole' => $get('fit') === 'contain',
                                            'position' => AreaImage::positionOf($get('focus')),
                                        ])
                                        ->dehydrated(false),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * The repeater's photos for the thumbnail row, in their order (the first is the main one).
     *
     * @return list<array{key: string, url: ?string, whole: bool, position: string}>
     */
    public static function galleryPhotos(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $photos = [];
        foreach ($items as $key => $item) {
            $photos[] = [
                'key' => (string) $key,
                'url' => self::previewUrl($item['path'] ?? null),
                'whole' => ($item['fit'] ?? null) === 'contain',
                'position' => AreaImage::positionOf($item['focus'] ?? null),
            ];
        }

        return $photos;
    }

    /** A URL for the photo in the form: a saved path, or a fresh upload not saved yet. */
    public static function previewUrl(mixed $state): ?string
    {
        $file = is_array($state) ? (array_values($state)[0] ?? null) : $state;

        if ($file instanceof TemporaryUploadedFile) {
            try {
                return $file->temporaryUrl();
            } catch (\Throwable) {
                return null; // not an image Livewire can preview
            }
        }

        return is_string($file) && $file !== '' ? media_url($file) : null;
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
