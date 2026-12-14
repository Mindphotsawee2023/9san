<?php

namespace App\Filament\Resources\PhotoTopics;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\PhotoTopics\Pages\CreatePhotoTopic;
use App\Filament\Resources\PhotoTopics\Pages\EditPhotoTopic;
use App\Filament\Resources\PhotoTopics\Pages\ListPhotoTopics;
use App\Filament\Support\TranslatableFields;
use App\Models\PhotoTopic;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PhotoTopicResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = PhotoTopic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'หมวดรูป';

    protected static ?string $modelLabel = 'หมวดรูป';

    protected static ?string $pluralModelLabel = 'หมวดรูป';

    protected static ?string $slug = 'photo-topics';

    protected static ?int $navigationSort = 41;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('name', 'ชื่อหมวด (แสดงเป็นปุ่มกรองในหน้าแกลเลอรี)', maxLength: 100),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('photos'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->description('รูปที่ระบุพื้นที่ในสวนจะจัดกลุ่มตามพื้นที่ก่อน หมวดนี้ใช้กับรูปที่ไม่ได้อยู่ในพื้นที่ใด')
            ->columns([
                TextColumn::make('name')->label('ชื่อหมวด')->wrap(),
                TextColumn::make('photos_count')->label('จำนวนรูป')->alignCenter(),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()
                    ->label('ลบ')
                    ->modalDescription(fn (PhotoTopic $record) => $record->photos_count
                        ? 'รูป '.$record->photos_count.' รูปในหมวดนี้จะไม่ถูกลบ แต่จะย้ายไปอยู่ "บริเวณอื่น ๆ ของสวน"'
                        : 'ลบหมวดนี้'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhotoTopics::route('/'),
            'create' => CreatePhotoTopic::route('/create'),
            'edit' => EditPhotoTopic::route('/{record}/edit'),
        ];
    }
}
