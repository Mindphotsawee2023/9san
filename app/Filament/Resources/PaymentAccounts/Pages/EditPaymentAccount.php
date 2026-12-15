<?php

namespace App\Filament\Resources\PaymentAccounts\Pages;

use App\Filament\Resources\PaymentAccounts\PaymentAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentAccount extends EditRecord
{
    protected static string $resource = PaymentAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('ลบ')
                ->modalDescription('การจองและคำสั่งซื้อเดิมยังเก็บชื่อบัญชีไว้ตามเดิม · ถ้าแค่ไม่อยากให้ลูกค้าเห็น ให้ปิด "เปิดใช้งาน" แทน'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
