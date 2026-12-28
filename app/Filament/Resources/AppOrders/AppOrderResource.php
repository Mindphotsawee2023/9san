<?php

namespace App\Filament\Resources\AppOrders;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\AppOrders\Pages\ListAppOrders;
use App\Filament\Resources\AppOrders\Pages\ViewAppOrder;
use App\Filament\Support\SlipCheckUi;
use App\Filament\Support\SlipPreview;
use App\Models\AppOrder;
use App\Models\ShowcaseApp;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AppOrderResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = AppOrder::class;

    protected static ?string $slug = 'app-orders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'คำสั่งซื้อแอป';

    protected static ?string $modelLabel = 'คำสั่งซื้อแอป';

    protected static ?string $pluralModelLabel = 'คำสั่งซื้อแอป';

    protected static ?int $navigationSort = 36;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['app', 'checker', 'latestSlipCheck']);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = AppOrder::pending()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'คำสั่งซื้อที่รอตรวจสลิป';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'customer_name', 'phone', 'email'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (AppOrder $record) => static::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('ยังไม่มีคำสั่งซื้อในหมวดนี้')
            ->columns([
                TextColumn::make('customer_name')
                    ->label('ผู้สั่งซื้อ')
                    ->searchable(['customer_name', 'phone', 'email', 'code', 'line_id'])
                    ->description(fn (AppOrder $record) => $record->code.' · '.$record->phone)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn ($state) => AppOrder::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => AppOrderActions::statusColor($state)),
                SlipCheckUi::column()->visibleFrom('md'),
                TextColumn::make('app_title')
                    ->label('แอป')
                    ->state(fn (AppOrder $record) => $record->app?->title ?? $record->app_title)
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('amount')
                    ->label('ยอด')
                    ->formatStateUsing(fn ($state) => number_format((float) $state).' บาท')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('created_at')
                    ->label('สั่งเมื่อ')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => display_date($state, 'j M', false).' '.$state->format('H:i'))
                    ->visibleFrom('lg'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options(AppOrder::STATUSES),
                SelectFilter::make('showcase_app_id')
                    ->label('แอป')
                    ->options(fn () => ShowcaseApp::orderBy('sort_order')->get()->pluck('title', 'id')),
                SlipCheckUi::filter(),
            ])
            ->recordActions([
                AppOrderActions::markPaid()->button()->size(Size::Small)->label('ชำระแล้ว'),
                ActionGroup::make(array_slice(AppOrderActions::all(), 1))->tooltip('คำสั่งเพิ่มเติม'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        // Filament passes the value by parameter name, so it must be called $state.
        $dateTime = fn ($state) => $state ? display_date($state, 'j M').' '.$state->format('H:i') : '—';

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('คำสั่งซื้อ')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('code')->label('รหัสคำสั่งซื้อ')->copyable()->copyMessage('คัดลอกรหัสแล้ว')->weight('bold'),
                        TextEntry::make('status')
                            ->label('สถานะ')
                            ->badge()
                            ->formatStateUsing(fn ($state) => AppOrder::STATUSES[$state] ?? $state)
                            ->color(fn ($state) => AppOrderActions::statusColor($state)),
                        TextEntry::make('app_title')
                            ->label('แอป')
                            ->state(fn (AppOrder $record) => $record->app?->title ?? $record->app_title.' (ลบแล้ว)'),
                        TextEntry::make('amount')->label('ยอดที่ต้องชำระ')->formatStateUsing(fn ($state) => number_format((float) $state).' บาท'),
                        TextEntry::make('payment_account_label')->label('โอนเข้าบัญชี')->placeholder('ไม่ได้ระบุ'),
                        TextEntry::make('cancel_reason')
                            ->label('เหตุผลที่ยกเลิก')
                            ->placeholder('—')
                            ->visible(fn (AppOrder $record) => $record->status === 'cancelled'),
                        SlipCheckUi::entry()->visible(fn (AppOrder $record) => filled($record->slip_path)),
                        TextEntry::make('slip_path')
                            ->label('สลิป')
                            ->placeholder('ไม่มีไฟล์')
                            ->columnSpanFull()
                            ->formatStateUsing(fn ($state, AppOrder $record) => SlipPreview::html(route('admin.slips.app-order', $record), $state)),
                    ]),

                Section::make('ผู้สั่งซื้อ')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('customer_name')->label('ชื่อ'),
                        TextEntry::make('phone')
                            ->label('โทรศัพท์')
                            ->url(fn (AppOrder $record) => 'tel:'.preg_replace('/[^\d+]/', '', $record->phone))
                            ->color('primary')
                            ->copyable(),
                        TextEntry::make('email')
                            ->label('อีเมล')
                            ->url(fn (AppOrder $record) => 'mailto:'.$record->email)
                            ->color('primary')
                            ->copyable(),
                        TextEntry::make('line_id')->label('LINE ID')->placeholder('—')->copyable(),
                        TextEntry::make('note')->label('หมายเหตุจากผู้สั่งซื้อ')->placeholder('—'),
                    ]),

                Section::make('ประวัติ')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('created_at')->label('สั่งซื้อ')->formatStateUsing($dateTime),
                        TextEntry::make('paid_at')
                            ->label('ยืนยันชำระโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, AppOrder $record) => SlipCheckUi::byWhom($record->checker, $state)),
                        TextEntry::make('cancelled_at')
                            ->label('ยกเลิกโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, AppOrder $record) => ($record->checker?->name ?? '—').' · '.$dateTime($state)),
                        TextEntry::make('consent_at')->label('ยินยอมให้ใช้ข้อมูล')->formatStateUsing($dateTime),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppOrders::route('/'),
            'view' => ViewAppOrder::route('/{record}'),
        ];
    }
}
