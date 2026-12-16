<?php

namespace App\Filament\Resources\PaymentAccounts;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\PaymentAccounts\Pages\CreatePaymentAccount;
use App\Filament\Resources\PaymentAccounts\Pages\EditPaymentAccount;
use App\Filament\Resources\PaymentAccounts\Pages\ListPaymentAccounts;
use App\Filament\Support\PaymentAccountFields;
use App\Models\PaymentAccount;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Accounts for receiving money; courses, areas and apps pick from these. */
class PaymentAccountResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = PaymentAccount::class;

    protected static ?string $slug = 'payment-accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'ระบบ';

    protected static ?string $navigationLabel = 'บัญชีรับชำระเงิน';

    protected static ?string $modelLabel = 'บัญชีรับชำระเงิน';

    protected static ?string $pluralModelLabel = 'บัญชีรับชำระเงิน';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลบัญชี')
                    ->description('ต้องมีเลขบัญชี พร้อมเพย์ หรือ QR อย่างน้อย 1 อย่าง · เลือกใช้บัญชีนี้ได้ที่หน้าแก้ไขคอร์สเรียน พื้นที่ และแอป')
                    ->schema(PaymentAccountFields::form()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['courses', 'areas', 'showcaseApps']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->emptyStateHeading('ยังไม่มีบัญชีรับชำระเงิน')
            ->emptyStateDescription('เพิ่มบัญชีเพื่อให้ลูกค้าโอนเงินค่าจอง ค่าเรียน และค่าแอปได้')
            ->columns([
                ImageColumn::make('bank_logo')
                    ->label('')
                    ->state(fn (PaymentAccount $record) => $record->bankLogo())
                    ->imageSize(36)
                    ->circular(),
                ImageColumn::make('qr_path')->label('QR')->disk('public')->square()->visibleFrom('md'),
                TextColumn::make('bank_name')
                    ->label('บัญชี')
                    ->formatStateUsing(fn (PaymentAccount $record) => $record->bank_name.($record->bankAbbr() ? ' ('.$record->bankAbbr().')' : ''))
                    ->searchable(['bank_name', 'holder', 'account_number', 'promptpay'])
                    ->description(fn (PaymentAccount $record) => collect([
                        $record->accountNumberDisplay(),
                        $record->promptpay ? 'พร้อมเพย์ '.$record->promptPayDisplay() : null,
                        $record->holder,
                    ])->filter()->implode(' · '))
                    ->wrap(),
                TextColumn::make('used_by')
                    ->label('ใช้กับ')
                    ->state(fn (PaymentAccount $record) => self::usage($record))
                    ->color('gray')
                    ->wrap()
                    ->visibleFrom('md'),
                ToggleColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->afterStateUpdated(function (PaymentAccount $record, $state) {
                        $notice = Notification::make()->title($record->bank_name.($state ? ' เปิดใช้งานแล้ว' : ' ปิดใช้งานแล้ว'));
                        if (! $state && ! PaymentAccount::anyUsable()) {
                            $notice->body('ตอนนี้ไม่มีบัญชีที่เปิดใช้งาน ลูกค้าจะชำระค่าเรียนและค่าแอปไม่ได้')->warning();
                        } else {
                            $notice->success();
                        }
                        $notice->send();
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    DeleteAction::make()
                        ->label('ลบ')
                        ->modalDescription('การจองและคำสั่งซื้อเดิมยังเก็บชื่อบัญชีไว้ตามเดิม · ถ้าแค่ไม่อยากให้ลูกค้าเห็น ให้ปิดสวิตช์ "เปิดใช้งาน" แทน'),
                ])->tooltip('คำสั่งเพิ่มเติม'),
            ]);
    }

    /** "คอร์ส 1 · พื้นที่ 2" or "ทุกรายการที่ไม่ได้เลือกบัญชี". */
    private static function usage(PaymentAccount $record): string
    {
        $parts = array_filter([
            $record->courses_count ? 'คอร์ส '.$record->courses_count : null,
            $record->areas_count ? 'พื้นที่ '.$record->areas_count : null,
            $record->showcase_apps_count ? 'แอป '.$record->showcase_apps_count : null,
        ]);

        return $parts ? implode(' · ', $parts) : 'รายการที่ไม่ได้เลือกบัญชี';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentAccounts::route('/'),
            'create' => CreatePaymentAccount::route('/create'),
            'edit' => EditPaymentAccount::route('/{record}/edit'),
        ];
    }
}
