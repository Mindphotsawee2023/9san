<?php

namespace App\Filament\Resources\CourseMenuItems;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\CourseMenuItems\Pages\CreateCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\EditCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\ListCourseMenuItems;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\CourseMenuItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use UnitEnum;

/** Equipment and refreshments listed on the course pages. */
class CourseMenuItemResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = CourseMenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'อุปกรณ์และเครื่องดื่ม';

    protected static ?string $modelLabel = 'รายการ';

    protected static ?string $pluralModelLabel = 'อุปกรณ์และเครื่องดื่ม';

    protected static ?string $slug = 'course-menu';

    protected static ?int $navigationSort = 4;

    public const GROUPS = ['equipment' => 'อุปกรณ์การเรียน', 'refreshment' => 'เครื่องดื่มและอาหารว่าง'];

    /** Rows whose title is the heading of their group on the course pages. */
    public const HEADING_KEYS = ['courseEquipment', 'courseRefreshments'];

    public static function isHeading(?CourseMenuItem $record): bool
    {
        return $record && in_array($record->key, self::HEADING_KEYS, true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'sm' => 3])->schema([
                    Select::make('group')
                        ->label('กลุ่ม')
                        ->options(self::GROUPS)
                        ->default('equipment')
                        ->selectablePlaceholder(false)
                        ->disabled(fn (?CourseMenuItem $record) => self::isHeading($record))
                        ->required(),
                    TextInput::make('price')->label('ราคา (บาท)')->helperText('0 = รวมในค่าเรียน')->numeric()->minValue(0)->default(0),
                    Toggle::make('is_active')->label('แสดงบนหน้าเว็บ')->default(true)->inline(false)
                        ->hidden(fn (?CourseMenuItem $record) => self::isHeading($record)),
                ]),
                TranslatableFields::make('title', 'ชื่อรายการ', maxLength: 150),
                TranslatableFields::make('description', 'รายละเอียด', textarea: true, required: false, maxLength: 500)
                    ->hidden(fn (?CourseMenuItem $record) => self::isHeading($record)),
                FileUpload::make('image_path')
                    ->label('รูป (ถ้ามี)')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->disk('public')
                    ->directory('course-menu')
                    ->maxSize(2048)
                    ->hidden(fn (?CourseMenuItem $record) => self::isHeading($record)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->defaultGroup(Group::make('group')->label('กลุ่ม')->getTitleFromRecordUsing(fn (CourseMenuItem $record) => self::GROUPS[$record->group] ?? $record->group))
            ->columns([
                TextColumn::make('title')
                    ->label('รายการ')
                    ->wrap()
                    ->description(fn (CourseMenuItem $record) => self::isHeading($record) ? 'หัวข้อของกลุ่มนี้บนหน้าเว็บ' : $record->description),
                TextColumn::make('price')
                    ->label('ราคา')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state, CourseMenuItem $record) => self::isHeading($record) ? '' : ((float) $state > 0 ? number_format((float) $state).' ฿' : 'รวมแล้ว')),
                ToggleColumn::make('is_active')
                    ->label('แสดง')
                    ->disabled(fn (CourseMenuItem $record) => self::isHeading($record)),
            ])
            ->filters([
                SelectFilter::make('group')->label('กลุ่ม')->options(self::GROUPS),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()->label('ลบ')->hidden(fn (CourseMenuItem $record) => self::isHeading($record)),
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
