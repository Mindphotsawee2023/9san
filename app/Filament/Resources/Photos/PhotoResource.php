<?php

namespace App\Filament\Resources\Photos;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Photos\Pages\CreatePhoto;
use App\Filament\Resources\Photos\Pages\EditPhoto;
use App\Filament\Resources\Photos\Pages\ListPhotos;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Area;
use App\Models\Photo;
use App\Models\PhotoTopic;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PhotoResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Photo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'รูปแกลเลอรี';

    protected static ?string $modelLabel = 'รูป';

    protected static ?string $pluralModelLabel = 'รูปแกลเลอรี';

    protected static ?string $slug = 'photos';

    protected static ?int $navigationSort = 40;

    /** @return array<int, string> */
    public static function areaOptions(): array
    {
        return Area::orderBy('sort_order')->get()->mapWithKeys(fn (Area $area) => [$area->id => $area->name])->all();
    }

    /** @return array<int, string> */
    public static function topicOptions(): array
    {
        return PhotoTopic::orderBy('sort_order')->get()->mapWithKeys(fn (PhotoTopic $topic) => [$topic->id => $topic->name])->all();
    }

    /** Area and topic pickers, shared by the form and the "add many photos" action. */
    public static function placementFields(): Grid
    {
        return Grid::make(['default' => 1, 'md' => 2])->schema([
            Select::make('area_id')
                ->label('พื้นที่ในสวน')
                ->options(fn () => self::areaOptions())
                ->placeholder('ไม่ระบุพื้นที่')
                ->live(),
            Select::make('photo_topic_id')
                ->label('หมวดรูป')
                ->options(fn () => self::topicOptions())
                ->placeholder('ไม่ระบุหมวด')
                ->helperText('ใช้เมื่อรูปไม่ได้อยู่ในพื้นที่ใด ถ้าไม่เลือกเลย รูปจะอยู่ในกลุ่ม "บริเวณอื่น ๆ"')
                ->hidden(fn (Get $get) => filled($get('area_id'))),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                FileUpload::make('path')
                    ->label('รูป')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->required()
                    ->disk('public')
                    ->directory('gallery')
                    ->maxSize(6144)
                    ->imageEditor(),
                self::placementFields(),
                TranslatableFields::make('title', 'ชื่อรูป', required: false, maxLength: 150),
                TranslatableFields::make('caption', 'คำบรรยาย', textarea: true, required: false, maxLength: 500),
                Toggle::make('is_cover')
                    ->label('ใช้เป็นรูปปกแกลเลอรี')
                    ->helperText('รูปปกจะแสดงก่อนรูปอื่น'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['area', 'topic']))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->description('ลากเพื่อเรียงลำดับการแสดงในหน้าแกลเลอรี')
            ->columns([
                ImageColumn::make('path')
                    ->label('รูป')
                    ->getStateUsing(fn (Photo $record) => media_url($record->path))
                    ->imageHeight(64)
                    ->extraImgAttributes(['loading' => 'lazy', 'style' => 'border-radius:.5rem;object-fit:cover;aspect-ratio:4/3']),
                TextColumn::make('title')
                    ->label('ชื่อรูป')
                    ->placeholder('ไม่มีชื่อ')
                    ->wrap()
                    ->description(fn (Photo $record) => $record->area?->name ?? $record->topic?->name ?? 'บริเวณอื่น ๆ'),
                ToggleColumn::make('is_cover')->label('รูปปก'),
            ])
            ->filters([
                SelectFilter::make('area_id')->label('พื้นที่')->options(fn () => self::areaOptions()),
                SelectFilter::make('photo_topic_id')->label('หมวดรูป')->options(fn () => self::topicOptions()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    DeleteAction::make()->label('ลบ'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhotos::route('/'),
            'create' => CreatePhoto::route('/create'),
            'edit' => EditPhoto::route('/{record}/edit'),
        ];
    }
}
