<?php

namespace App\Filament\Resources\ServicePurposes;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\ServicePurposes\Pages\CreateServicePurpose;
use App\Filament\Resources\ServicePurposes\Pages\EditServicePurpose;
use App\Filament\Resources\ServicePurposes\Pages\ListServicePurposes;
use App\Filament\Support\TranslatableFields;
use App\Models\ServicePurpose;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('title', 'หัวข้อ', maxLength: 150),
                TranslatableFields::make('description', 'คำอธิบาย', textarea: true, required: false, maxLength: 600),
                Toggle::make('is_active')->label('แสดงบนหน้าแรก')->default(true),
            ]);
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
