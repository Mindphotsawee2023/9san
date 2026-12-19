<?php

namespace App\Filament\Resources\ServicePurposes;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\ServicePurposes\Pages\CreateServicePurpose;
use App\Filament\Resources\ServicePurposes\Pages\EditServicePurpose;
use App\Filament\Resources\ServicePurposes\Pages\ListServicePurposes;
use App\Filament\Support\TranslatableFields;
use App\Models\ServicePurpose;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ServicePurposeResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = ServicePurpose::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'จุดประสงค์ของสวน';

    protected static ?string $modelLabel = 'หัวข้อจุดประสงค์';

    protected static ?string $pluralModelLabel = 'จุดประสงค์ของสวน';

    protected static ?string $slug = 'purposes';

    protected static ?int $navigationSort = 20;

    /** Description length limit, shared by every topic and language; set on the edit form. */
    public const LIMIT_DEFAULT = 10000;

    public const LIMIT_MIN = 1000;

    public const LIMIT_MAX = 50000;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('title', 'หัวข้อ', maxLength: 150),
                // Checked on save with a live count, so pasted text is never cut off silently.
                TranslatableFields::make('description', 'คำอธิบาย (กด Enter เพื่อขึ้นย่อหน้าใหม่ · ถ้ายาวเกิน 5 บรรทัด หน้าแรกจะแสดง 5 บรรทัดพร้อมปุ่ม "อ่านต่อ")', textarea: true, required: false,
                    maxLength: fn (): int => self::validLimit($schema->getLivewire()->data['description_max_chars'] ?? null), counter: true),
                TextInput::make('description_max_chars')
                    ->label('จำนวนตัวอักษรสูงสุดของคำอธิบาย')
                    ->helperText('ปรับได้ '.number_format(self::LIMIT_MIN).'–'.number_format(self::LIMIT_MAX).' ตัวอักษร (ค่าเริ่มต้น '.number_format(self::LIMIT_DEFAULT).') ใช้กับทุกหัวข้อและทุกภาษา')
                    ->numeric()
                    ->integer()
                    ->minValue(self::LIMIT_MIN)
                    ->maxValue(self::LIMIT_MAX)
                    ->suffix('ตัวอักษร')
                    ->required()
                    ->live(onBlur: true)
                    ->maxWidth('xs')
                    ->afterStateHydrated(fn (TextInput $component) => $component->state(self::descriptionLimit()))
                    // A site setting, not a column of the topic: kept out of the record and stored after it saves.
                    ->dehydrated(false)
                    ->saveRelationshipsUsing(fn ($state) => self::saveDescriptionLimit((int) $state)),
                Toggle::make('is_active')->label('แสดงบนหน้าแรก')->default(true),
            ]);
    }

    /** The saved limit, or the default when none is saved or it is out of bounds. */
    public static function descriptionLimit(): int
    {
        return self::validLimit(Setting::get('pages', 'purpose', [])['max_chars'] ?? null);
    }

    private static function saveDescriptionLimit(int $limit): void
    {
        // Merge so the heading and texts edited on the home page settings survive.
        $purpose = Setting::get('pages', 'purpose', []);
        $purpose['max_chars'] = self::validLimit($limit);
        Setting::put('pages', 'purpose', $purpose);
    }

    private static function validLimit(mixed $value): int
    {
        $limit = is_numeric($value) ? (int) $value : 0;

        return $limit >= self::LIMIT_MIN && $limit <= self::LIMIT_MAX ? $limit : self::LIMIT_DEFAULT;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->description('ลากเพื่อเรียงลำดับ หน้าแรกจะแสดงเลข 01, 02, ... ตามลำดับนี้')
            ->columns([
                TextColumn::make('title')
                    ->label('หัวข้อ')
                    ->wrap()
                    ->description(fn (ServicePurpose $record) => str($record->description)->limit(90)),
                ToggleColumn::make('is_active')->label('แสดง'),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()->label('ลบ'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServicePurposes::route('/'),
            'create' => CreateServicePurpose::route('/create'),
            'edit' => EditServicePurpose::route('/{record}/edit'),
        ];
    }
}
