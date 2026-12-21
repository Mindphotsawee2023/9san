<?php

namespace App\Filament\Resources\CourseMenuItems;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\CourseMenuItems\Pages\CreateCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\EditCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\ListCourseMenuItems;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\CourseMenuGroup;
use App\Models\CourseMenuItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Amenities (equipment, drinks, anything else) listed on the course pages. */
class CourseMenuItemResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = CourseMenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'สิ่งอำนวยความสะดวก';

    protected static ?string $modelLabel = 'รายการ';

    protected static ?string $pluralModelLabel = 'สิ่งอำนวยความสะดวก';

    protected static ?string $slug = 'course-menu';

    protected static ?int $navigationSort = 4;

    /** The old heading rows are not amenities: their titles moved to the groups. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->listed();
    }

    public static function priceLabel(CourseMenuItem $record): string
    {
        if ($record->is_free) {
            return 'ไม่มีค่าใช้จ่าย';
        }

        return (float) $record->price > 0 ? number_format((float) $record->price).' ฿' : 'ราคาทั่วไป';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    Select::make('group_id')
                        ->label('กลุ่ม')
                        ->options(fn () => CourseMenuGroup::options())
                        ->default(fn () => array_key_first(CourseMenuGroup::options()))
                        ->helperText('เพิ่มกลุ่มใหม่ได้ที่เมนู "กลุ่มสิ่งอำนวยความสะดวก"')
                        ->selectablePlaceholder(false)
                        ->required(),
                    Toggle::make('is_active')->label('แสดงบนหน้าเว็บ')->default(true)->inline(false),
                ]),
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    // Words, not a boolean: false would fail "required" and Filament's own "in" rule.
                    ToggleButtons::make('is_free')
                        ->label('ประเภท')
                        ->options(['free' => 'ไม่มีค่าใช้จ่าย', 'paid' => 'มีค่าใช้จ่าย'])
                        ->colors(['free' => 'success', 'paid' => 'warning'])
                        ->grouped()
                        ->default('paid')
                        ->formatStateUsing(fn ($state) => match (true) {
                            $state === null => 'paid',
                            in_array($state, ['free', 'paid'], true) => $state,
                            default => $state ? 'free' : 'paid',
                        })
                        ->dehydrateStateUsing(fn ($state) => $state === 'free')
                        ->live()
                        ->required(),
                    TextInput::make('price')
                        ->label('ราคา (บาท)')
                        ->helperText('เว้นว่างหรือ 0 = แสดงว่า "ราคาทั่วไป"')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? 0 : $state)
                        ->visible(fn (Get $get) => $get('is_free') !== 'free'),
                ]),
                TranslatableFields::make('title', 'ชื่อรายการ', maxLength: 150),
                TranslatableFields::make('description', 'รายละเอียด', textarea: true, required: false, maxLength: 500),
                FileUpload::make('image_path')
                    ->label('รูป (ถ้ามี)')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->disk('public')
                    ->directory('course-menu')
                    ->maxSize(2048),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query) => $query->with('menuGroup'))
            ->defaultGroup(
                Group::make('group_id')
                    ->label('กลุ่ม')
                    ->getTitleFromRecordUsing(fn (CourseMenuItem $record) => $record->menuGroup?->getTranslation('title', 'th') ?? 'ไม่มีกลุ่ม')
                    // Groups in the order set on the groups page.
                    ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderBy(
                        CourseMenuGroup::select('sort_order')->whereColumn('course_menu_groups.id', 'course_menu_items.group_id'),
                        $direction,
                    ))
            )
            ->columns([
                TextColumn::make('title')
                    ->label('รายการ')
                    ->wrap()
                    ->description(fn (CourseMenuItem $record) => $record->description),
                TextColumn::make('is_free')
                    ->label('ประเภท')
                    ->badge()
                    ->formatStateUsing(fn (CourseMenuItem $record) => self::priceLabel($record))
                    ->color(fn (CourseMenuItem $record) => $record->is_free ? 'success' : 'warning'),
                ToggleColumn::make('is_active')->label('แสดง'),
            ])
            ->filters([
                SelectFilter::make('group_id')->label('กลุ่ม')->options(fn () => CourseMenuGroup::options()),
                TernaryFilter::make('is_free')->label('ประเภท')->trueLabel('ไม่มีค่าใช้จ่าย')->falseLabel('มีค่าใช้จ่าย'),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()->label('ลบ'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseMenuItems::route('/'),
            'create' => CreateCourseMenuItem::route('/create'),
            'edit' => EditCourseMenuItem::route('/{record}/edit'),
        ];
    }
}
