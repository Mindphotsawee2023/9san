<?php

namespace App\Filament\Support;

use App\Models\PaymentAccount;
use App\Support\Banks;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;

/** The account form (accounts page and "add account" from a course, area or app) and the account picker. */
class PaymentAccountFields
{
    public static function form(): array
    {
        return [
            Grid::make(['default' => 1, 'md' => 2])->schema([
                Select::make('bank_code')
                    ->label('ธนาคาร')
                    ->options(Banks::options())
                    ->allowHtml()
                    ->native(false)
                    ->required()
                    ->live()
                    // Saved accounts with no listed bank show as "อื่น ๆ".
                    ->afterStateHydrated(function (Select $component, $state, $record) {
                        if ($record && ! Banks::has($state)) {
                            $component->state(Banks::OTHER);
                        }
                    })
                    ->in(array_keys(Banks::options()))
                    ->validationMessages(['required' => 'กรุณาเลือกธนาคาร', 'in' => 'กรุณาเลือกธนาคารจากรายการ'])
                    ->dehydrateStateUsing(fn (?string $state) => Banks::has($state) ? $state : null),
                TextInput::make('bank_name')
                    ->label('ชื่อธนาคาร / ช่องทาง')
                    ->visible(fn (Get $get) => $get('bank_code') === Banks::OTHER)
                    ->required()
                    ->maxLength(100)
                    ->validationMessages(['required' => 'กรุณาพิมพ์ชื่อธนาคารหรือช่องทาง'])
                    ->placeholder('เช่น กรุงศรีอยุธยา หรือ พร้อมเพย์'),
                TextInput::make('holder')
                    ->label('ชื่อบัญชี')
                    ->maxLength(150),
                TextInput::make('account_number')
                    ->label('เลขที่บัญชี')
                    ->maxLength(50)
                    ->regex('/^[0-9\s\-]+$/')
                    ->validationMessages(['regex' => 'ใช้ได้เฉพาะตัวเลข ช่องว่าง และขีด (-)'])
                    ->placeholder('เช่น 123-4-56789-0')
                    ->requiredWithoutAll(['promptpay', 'qr_path'])
                    ->validationAttribute('เลขที่บัญชี พร้อมเพย์ หรือ QR'),
                TextInput::make('promptpay')
                    ->label('พร้อมเพย์ (ถ้ามี)')
                    ->maxLength(50)
                    ->regex('/^[0-9\s\-]+$/')
                    ->validationMessages(['regex' => 'ใช้ได้เฉพาะตัวเลข ช่องว่าง และขีด (-)'])
                    ->placeholder('เบอร์โทรหรือเลขประจำตัวผู้เสียภาษี'),
            ]),
            FileUpload::make('qr_path')
                ->label('QR Code รับเงิน (ถ้ามี)')
                ->helperText('รูป QR จากแอปธนาคาร · JPEG / PNG / WebP ไม่เกิน 2 MB')
                ->image()
                ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                ->maxSize(2048)
                ->disk('public')
                ->directory(PaymentAccount::QR_DIR),
            Grid::make(['default' => 1, 'md' => 2])->schema([
                Toggle::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->helperText('ปิดไว้ = ไม่แสดงให้ลูกค้าเลือก (ประวัติเดิมยังอยู่)')
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('ลำดับการแสดง')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(9999)
                    ->default(0)
                    ->helperText('เลขน้อยแสดงก่อน'),
            ]),
        ];
    }

    /**
     * "Accounts that take payment" on a course, area or app.
     *
     * @param  ?\Closure  $requiredWhen  extra condition; the field is required only when it holds
     *                                   and no active account exists at all (nothing to fall back to)
     */
    public static function picker(?\Closure $requiredWhen = null): Select
    {
        return Select::make('paymentAccounts')
            ->label('บัญชีที่รับชำระ')
            ->helperText('เลือกได้หลายบัญชี ลูกค้าจะเลือกบัญชีที่โอนเอง · ไม่เลือก = ใช้ทุกบัญชีที่เปิดใช้งาน · ถ้าบัญชีที่เลือกถูกปิดหมด จะใช้ทุกบัญชีที่เปิดใช้งานแทน')
            ->multiple()
            ->relationship('paymentAccounts', 'bank_name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order')->orderBy('payment_accounts.id'))
            ->getOptionLabelFromRecordUsing(fn (PaymentAccount $record) => $record->label().($record->is_active ? '' : ' (ปิดใช้งาน)'))
            ->preload()
            ->searchable()
            ->createOptionForm(self::form())
            ->createOptionModalHeading('เพิ่มบัญชีใหม่')
            ->required(fn (Get $get) => ($requiredWhen === null || $requiredWhen($get)) && ! PaymentAccount::anyUsable())
            ->validationMessages(['required' => 'ยังไม่มีบัญชีที่เปิดใช้งาน กรุณาเพิ่มบัญชีรับเงิน (กดปุ่ม + ในช่องนี้)']);
    }
}
