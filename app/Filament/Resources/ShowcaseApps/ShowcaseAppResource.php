<?php

namespace App\Filament\Resources\ShowcaseApps;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\ShowcaseApps\Pages\CreateShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\ListShowcaseApps;
use App\Filament\Support\PaymentAccountFields;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\PaymentAccount;
use App\Models\ShowcaseApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ShowcaseAppResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = ShowcaseApp::class;

    protected static ?string $slug = 'showcase-apps';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'แอปของเรา';

    protected static ?string $modelLabel = 'แอป';

    protected static ?string $pluralModelLabel = 'แอปของเรา';

    protected static ?int $navigationSort = 35;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('title', 'ชื่อแอป', maxLength: 150),
                TranslatableFields::make('summary', 'คำอธิบายสั้น (แสดงในหน้ารวมแอป)', textarea: true, required: false, maxLength: 400),
                FileUpload::make('screenshots')
                    ->label('รูปผลลัพธ์โปรแกรม')
                    ->helperText('ใส่ได้หลายรูป ลากเพื่อเรียงลำดับ รูปแรกใช้เป็นรูปหน้าปก · เมื่อกดบันทึก ระบบจะใส่ลายน้ำ "© PI_Worldwide" ให้เอง (ต้นฉบับเก็บไว้แบบส่วนตัว)')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(12)
                    ->maxSize(4096)
                    ->disk('public')
                    ->directory('apps')
                    ->panelLayout('grid'),
                TranslatableFields::make('scope', 'ขอบเขตของแอป (พิมพ์บรรทัดละ 1 ข้อ)', textarea: true, required: false, maxLength: 5000),
                TranslatableFields::make('manual', 'คู่มือ / คำอธิบายการใช้งาน (เว้นบรรทัดว่างเพื่อขึ้นย่อหน้าใหม่)', textarea: true, required: false, maxLength: 20000),
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    // Stored privately; served by ShowcaseAppController for published apps only.
                    FileUpload::make('manual_pdf_path')
                        ->label('ไฟล์คู่มือ PDF (ถ้ามี)')
                        ->helperText('แสดงบนหน้าเว็บ และมีปุ่มดาวน์โหลด (ชื่อไฟล์ = ชื่อแอปภาษาอังกฤษ)')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->disk('local')
                        ->visibility('private')
                        ->directory(ShowcaseApp::MANUALS_DIR),
                    TextInput::make('link_url')
                        ->label('ลิงก์ทดลองใช้ / ดาวน์โหลด (ถ้ามี)')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://'),
                ]),
                Section::make('ราคาขายและบัญชีรับเงิน')
                    ->description(fn () => PaymentAccount::anyUsable()
                        ? 'ราคาแสดงบนหน้าเว็บ · ถ้ามากกว่า 0 จะมีปุ่ม "สั่งซื้อ" ให้ลูกค้าเลือกบัญชี โอนเงิน และแนบสลิป'
                        : 'ราคาแสดงบนหน้าเว็บ · ปุ่ม "สั่งซื้อ" จะขึ้นเมื่อมีบัญชีที่เปิดใช้งาน (เพิ่มที่ ระบบ → บัญชีรับชำระเงิน หรือกด + ในช่องบัญชีด้านล่าง)')
                    ->schema([
                        TextInput::make('price')
                            ->label('ราคา')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999)
                            ->step(1)
                            ->default(0)
                            ->required()
                            ->suffix('บาท')
                            ->helperText('0 = ฟรี'),
                        PaymentAccountFields::picker(fn () => false),
                    ]),
                Section::make('ประวัติเวอร์ชัน')
                    ->description('เพิ่ม 1 รายการทุกครั้งที่ออกเวอร์ชันใหม่ · หน้าเว็บจะแสดงจำนวนครั้งที่อัปเดต และเวอร์ชันล่าสุดพร้อมวันที่')
                    ->schema([
                        Repeater::make('versions')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('version')
                                    ->label('เวอร์ชัน')
                                    ->placeholder('เช่น 1.2')
                                    ->required()
                                    ->maxLength(30),
                                DatePicker::make('date')
                                    ->label('วันที่อัปเวอร์ชัน')
                                    ->required()
                                    ->native(false)
                                    ->displayFormat('j M Y')
                                    ->default(now()),
                                TextInput::make('note')
                                    ->label('สิ่งที่เปลี่ยน (ถ้ามี)')
                                    ->maxLength(200),
                            ])
                            ->columns(['default' => 1, 'md' => 3])
                            ->addActionLabel('เพิ่มเวอร์ชัน')
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(fn (array $state) => filled($state['version'] ?? null) ? 'v'.ltrim((string) $state['version'], 'vV').' · '.($state['date'] ?? '') : null)
                            ->defaultItems(0),
                    ]),
                Section::make('การแสดงผล')->schema([
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        Toggle::make('is_published')
                            ->label('แสดงบนหน้าเว็บ')
                            ->helperText('ปิดไว้ = ผู้เยี่ยมชมจะไม่เห็น'),
                        TextInput::make('sort_order')
                            ->label('ลำดับ')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('เลขน้อยขึ้นก่อน'),
                        TextInput::make('slug')
                            ->label('ชื่อในลิงก์ (ภาษาอังกฤษ)')
                            ->helperText('เช่น garden-booking เว้นว่างได้ ระบบตั้งให้')
                            ->alphaDash()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                    ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount(['orders', 'orders as paid_orders_count' => fn (Builder $q) => $q->where('status', 'paid')])
                ->withSum(['orders as paid_revenue' => fn (Builder $q) => $q->where('status', 'paid')], 'amount'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('cover')
                    ->label('รูป')
                    ->getStateUsing(fn (ShowcaseApp $record) => media_url($record->cover()))
                    ->square()
                    ->visibleFrom('md'),
                TextColumn::make('title')
                    ->label('ชื่อแอป')
                    ->searchable()
                    ->wrap()
                    ->description(fn (ShowcaseApp $record) => str((string) $record->summary)->limit(80)),
                TextColumn::make('updated_at')
                    ->label('ปรับปรุงล่าสุด')
                    ->formatStateUsing(fn ($state) => display_date($state, 'j M'))
                    ->sortable()
                    ->visibleFrom('sm'),
                TextColumn::make('view_count')
                    ->label('เข้าชม / ดาวน์โหลด')
                    ->formatStateUsing(fn (ShowcaseApp $record) => number_format($record->view_count).' / '.number_format($record->download_count))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('price')
                    ->label('ราคา')
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? number_format((float) $state).' บาท' : 'ฟรี')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('orders_count')
                    ->label('คำสั่งซื้อ (ชำระแล้ว)')
                    ->formatStateUsing(fn (ShowcaseApp $record) => number_format($record->orders_count).' ('.number_format($record->paid_orders_count).')')
                    ->description(fn (ShowcaseApp $record) => $record->paid_orders_count ? 'รายได้ '.number_format((float) $record->paid_revenue).' บาท' : null)
                    ->sortable()
                    ->visibleFrom('lg'),
                TextColumn::make('is_published')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'แสดงอยู่' : 'ซ่อนไว้')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    Action::make('view')
                        ->label('ดูหน้าเว็บ')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (ShowcaseApp $record) => route('apps.show', $record), shouldOpenInNewTab: true)
                        ->visible(fn (ShowcaseApp $record) => $record->is_published),
                    DeleteAction::make()->label('ลบ'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShowcaseApps::route('/'),
            'create' => CreateShowcaseApp::route('/create'),
            'edit' => EditShowcaseApp::route('/{record}/edit'),
        ];
    }
}
