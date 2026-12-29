<?php

namespace App\Filament\Resources\ServiceCategories;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\ServiceCategories\Pages\CreateServiceCategory;
use App\Filament\Resources\ServiceCategories\Pages\EditServiceCategory;
use App\Filament\Resources\ServiceCategories\Pages\ListServiceCategories;
use App\Filament\Support\TranslatableFields;
use App\Models\ServiceCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ServiceCategoryResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = ServiceCategory::class;

    protected static ?string $slug = 'service-categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'หมวดหมู่บริการ';

    protected static ?string $modelLabel = 'หมวดหมู่บริการ';

    protected static ?string $pluralModelLabel = 'หมวดหมู่บริการ';

    protected static ?int $navigationSort = 36;

    /** Fields shared with the "add category" pop-up on the service form. */
    public static function fields(): array
    {
        return [
            TranslatableFields::make('name', 'ชื่อหมวดหมู่', maxLength: 60),
            TranslatableFields::make('scope_title', 'หัวข้อขอบเขต (ไม่บังคับ)', required: false, maxLength: 60),
            Text::make('หัวข้อของรายการขอบเขตในหน้ารายละเอียดบริการ เช่น Web Application → "ขอบเขตเว็บ", Application → "ขอบเขตแอป" · บริการที่อยู่หลายหมวดใช้หัวข้อของหมวดแรก · เว้นว่าง = "ขอบเขตของงาน"'),
            TextInput::make('slug')
                ->label('ชื่อในลิงก์ (ภาษาอังกฤษ)')
                ->helperText('ใช้ในลิงก์กรอง เช่น /apps?category=web-templates · เว้นว่างได้ ระบบตั้งให้')
                ->alphaDash()
                ->maxLength(80)
                ->unique(ServiceCategory::class, 'slug', ignoreRecord: true),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components(self::fields());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('apps'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->description('ลากเพื่อเรียงลำดับ หน้า "บริการของเรา" จะแสดงปุ่มกรองตามลำดับนี้ (เฉพาะหมวดที่มีรายการแสดงอยู่)')
            ->columns([
                TextColumn::make('name')->label('ชื่อหมวดหมู่')->wrap(),
                TextColumn::make('scope_title')->label('หัวข้อขอบเขต')->placeholder('ขอบเขตของงาน')->visibleFrom('md'),
                TextColumn::make('slug')->label('ชื่อในลิงก์')->visibleFrom('md'),
                TextColumn::make('apps_count')->label('จำนวนรายการ')->numeric(),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()->label('ลบ')
                    ->modalDescription('รายการในหมวดนี้จะไม่ถูกลบ แค่ไม่อยู่ในหมวดนี้แล้ว'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceCategories::route('/'),
            'create' => CreateServiceCategory::route('/create'),
            'edit' => EditServiceCategory::route('/{record}/edit'),
        ];
    }
}
