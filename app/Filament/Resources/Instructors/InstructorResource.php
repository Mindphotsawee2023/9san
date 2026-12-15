<?php

namespace App\Filament\Resources\Instructors;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Instructors\Pages\CreateInstructor;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Instructors\Pages\ListInstructors;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Instructor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class InstructorResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Instructor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'ผู้สอน';

    protected static ?string $modelLabel = 'ผู้สอน';

    protected static ?string $pluralModelLabel = 'ผู้สอน';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('name', 'ชื่อผู้สอน', maxLength: 150),
                TranslatableFields::make('position', 'ตำแหน่งหรือความเชี่ยวชาญ', required: false, maxLength: 150),
                TranslatableFields::make('background', 'ประวัติโดยย่อ', textarea: true, required: false, maxLength: 1500),
                TranslatableFields::make('skills', 'ทักษะ (บรรทัดละ 1 ข้อ)', textarea: true, required: false, maxLength: 1500),
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    FileUpload::make('portrait_path')
                        ->label('รูปผู้สอน')
                        ->image()
                        ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                        ->avatar()
                        ->disk('public')
                        ->directory('instructors')
                        ->maxSize(2048)
                        ->imageEditor(),
                    FileUpload::make('certificate_path')
                        ->label('ใบรับรอง (รูปหรือ PDF)')
                        ->disk('public')
                        ->directory('instructors/certificates')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                        ->maxSize(5120),
                ]),
                Toggle::make('is_active')->label('แสดงบนหน้าเว็บ')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('courses'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('portrait_path')->label('รูป')->disk('public')->circular()->visibleFrom('sm'),
                TextColumn::make('name')
                    ->label('ชื่อ')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Instructor $record) => $record->position),
                TextColumn::make('courses_count')->label('สอนกี่คอร์ส')->alignCenter()->visibleFrom('md'),
                ToggleColumn::make('is_active')->label('แสดงบนเว็บ'),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()
                    ->label('ลบ')
                    ->modalDescription(fn (Instructor $record) => $record->courses_count
                        ? 'ผู้สอนคนนี้อยู่ใน '.$record->courses_count.' คอร์ส ชื่อจะหายจากคอร์สเหล่านั้นด้วย ถ้าแค่ไม่อยากแสดง ให้ปิดสวิตช์แทน'
                        : 'ลบผู้สอนคนนี้'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstructors::route('/'),
            'create' => CreateInstructor::route('/create'),
            'edit' => EditInstructor::route('/{record}/edit'),
        ];
    }
}
