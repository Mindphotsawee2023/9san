<?php

namespace App\Filament\Resources\Stories;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Stories\Pages\CreateStory;
use App\Filament\Resources\Stories\Pages\EditStory;
use App\Filament\Resources\Stories\Pages\ListStories;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Story;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StoryResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Story::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'เรื่องเล่า';

    protected static ?string $modelLabel = 'เรื่องเล่า';

    protected static ?string $pluralModelLabel = 'เรื่องเล่า';

    protected static ?int $navigationSort = 30;

    public const STATUS_LABELS = [
        'published' => 'แสดงอยู่',
        'scheduled' => 'รอวันเผยแพร่',
        'draft' => 'ฉบับร่าง',
    ];

    public const STATUS_COLORS = [
        'published' => 'success',
        'scheduled' => 'info',
        'draft' => 'gray',
    ];

    public static function status(Story $story): string
    {
        return match (true) {
            ! $story->is_published => 'draft',
            $story->publish_date?->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('title', 'ชื่อเรื่อง', maxLength: 200),
                TranslatableFields::make('intro', 'คำโปรย (แสดงในหน้ารวมเรื่อง)', textarea: true, required: false, maxLength: 500),
                TranslatableFields::make('body', 'เนื้อเรื่อง (เว้นบรรทัดว่างเพื่อขึ้นย่อหน้าใหม่)', textarea: true, required: false, maxLength: 20000),
                FileUpload::make('image_path')
                    ->label('รูปประกอบ')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->disk('public')
                    ->directory('stories')
                    ->maxSize(4096)
                    ->imageEditor(),
                Section::make('การเผยแพร่')->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        Toggle::make('is_published')
                            ->label('เผยแพร่บนหน้าเว็บ')
                            ->helperText('ปิดไว้ = เก็บเป็นฉบับร่าง ผู้เยี่ยมชมจะไม่เห็น'),
                        DatePicker::make('publish_date')
                            ->label('วันที่เผยแพร่')
                            ->native(false)
                            ->displayFormat('j M Y')
                            ->helperText('ถ้าเลือกวันในอนาคต เรื่องจะขึ้นเว็บเองเมื่อถึงวันนั้น')
                            ->default(today()),
                    ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('publish_date', 'desc')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('รูป')
                    ->getStateUsing(fn (Story $record) => media_url($record->image_path))
                    ->square()
                    ->visibleFrom('md'),
                TextColumn::make('title')
                    ->label('ชื่อเรื่อง')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Story $record) => str($record->excerpt())->limit(80)),
                TextColumn::make('publish_date')
                    ->label('วันที่')
                    ->formatStateUsing(fn ($state) => $state ? display_date($state, 'j M') : '—')
                    ->placeholder('ไม่ระบุ')
                    ->sortable()
                    ->visibleFrom('sm'),
                TextColumn::make('view_count')
                    ->label('ผู้อ่าน / ถูกใจ / แชร์')
                    ->formatStateUsing(fn (Story $record) => number_format($record->view_count).' / '.number_format($record->like_count).' / '.number_format($record->share_count))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->getStateUsing(fn (Story $record) => self::status($record))
                    ->formatStateUsing(fn (string $state) => self::STATUS_LABELS[$state])
                    ->color(fn (string $state) => self::STATUS_COLORS[$state]),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label('สถานะ')
                    ->options(self::STATUS_LABELS)
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'draft' => $query->where('is_published', false),
                        'scheduled' => $query->where('is_published', true)->whereDate('publish_date', '>', today()),
                        'published' => $query->where('is_published', true)
                            ->where(fn (Builder $query) => $query->whereNull('publish_date')->orWhereDate('publish_date', '<=', today())),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    Action::make('view')
                        ->label('ดูหน้าเว็บ')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Story $record) => route('stories.show', $record), shouldOpenInNewTab: true)
                        ->visible(fn (Story $record) => self::status($record) === 'published'),
                    DeleteAction::make()->label('ลบ'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStories::route('/'),
            'create' => CreateStory::route('/create'),
            'edit' => EditStory::route('/{record}/edit'),
        ];
    }
}
