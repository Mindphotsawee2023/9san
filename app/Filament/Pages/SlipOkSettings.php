<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\OwnerOnly;
use App\Models\Setting;
use App\Models\SlipCheck;
use App\Services\SlipOk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;
use UnitEnum;

/**
 * SlipOK connection (owner only). The API key is stored encrypted and never
 * shown again; leaving the field empty keeps the saved key.
 */
class SlipOkSettings extends Page
{
    use OwnerOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'ระบบ';

    protected static ?string $navigationLabel = 'ตรวจสลิปอัตโนมัติ';

    protected static ?string $title = 'ตรวจสลิปอัตโนมัติ (SlipOK)';

    protected static ?string $slug = 'slipok-settings';

    protected static ?int $navigationSort = 3;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'enabled' => SlipOk::enabled(),
            'branch_id' => SlipOk::branchId(),
            'api_key' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make('การเชื่อมต่อ')
                    ->description('ดู Branch ID และ API Key ได้ที่ slipok.com เมนู API · สลิปที่ผ่านจะบันทึกว่าชำระแล้วและยืนยันให้ทันที สลิปที่ไม่ผ่านจะรอแอดมินตัดสิน ลูกค้าส่งคำขอได้ตามปกติทุกกรณี')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('เปิดตรวจสลิปอัตโนมัติ')
                            ->live(),
                        TextInput::make('branch_id')
                            ->label('Branch ID')
                            ->maxLength(30)
                            ->rule('regex:/^[A-Za-z0-9_-]+$/')
                            ->validationMessages(['regex' => 'Branch ID ใช้ได้เฉพาะตัวอักษรอังกฤษและตัวเลข'])
                            ->required(fn (Get $get) => (bool) $get('enabled'))
                            ->maxWidth('xs'),
                        TextInput::make('api_key')
                            ->label('API Key')
                            ->password()
                            ->revealable()
                            ->autocomplete('off')
                            ->maxLength(200)
                            ->placeholder(fn () => SlipOk::apiKeyHint() ? 'บันทึกไว้แล้ว ลงท้ายด้วย ••••'.SlipOk::apiKeyHint() : 'วาง API Key จาก SlipOK')
                            ->helperText(fn () => SlipOk::apiKeyHint() ? 'เว้นว่างไว้ = ใช้คีย์เดิม · กรอกใหม่เมื่อต้องการเปลี่ยนคีย์' : 'คีย์จะถูกเข้ารหัสก่อนบันทึก และจะไม่แสดงอีก')
                            ->required(fn (Get $get) => (bool) $get('enabled') && SlipOk::apiKey() === null)
                            ->maxWidth('md'),
                    ]),
                Section::make('สถานะ')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('quota_left')
                            ->label('โควตาคงเหลือ')
                            ->state(fn () => $this->quotaText())
                            ->color(fn () => $this->quotaIsLow() ? 'danger' : null)
                            ->weight('bold'),
                        TextEntry::make('quota_end')
                            ->label('แพ็กเกจหมดอายุ')
                            ->state(fn () => $this->endDateText()),
                        TextEntry::make('month_stats')
                            ->label('เดือนนี้')
                            ->state(fn () => $this->monthText()),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('บันทึก')->submit('save')->keyBindings(['mod+s']),
                        Action::make('testConnection')
                            ->label('ทดสอบการเชื่อมต่อ')
                            ->color('gray')
                            ->icon(Heroicon::OutlinedSignal)
                            ->action(fn () => $this->testConnection()),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::put('slipok', 'enabled', (bool) ($data['enabled'] ?? false));
        Setting::put('slipok', 'branch_id', trim((string) ($data['branch_id'] ?? '')));
        if (filled($data['api_key'] ?? null)) {
            SlipOk::saveApiKey($data['api_key']);
        }
        Cache::forget(SlipOk::QUOTA_CACHE_KEY);

        $this->data['api_key'] = null;

        Notification::make()
            ->title('บันทึกแล้ว')
            ->body(SlipOk::ready() ? 'สลิปที่ส่งเข้ามาใหม่จะถูกตรวจอัตโนมัติ' : 'ปิดการตรวจอัตโนมัติอยู่ แอดมินตรวจสลิปเองตามเดิม')
            ->success()
            ->send();
    }

    /** Uses what is typed on the page, or the saved values when a field is empty. */
    public function testConnection(): void
    {
        $branch = trim((string) ($this->data['branch_id'] ?? '')) ?: SlipOk::branchId();
        $key = trim((string) ($this->data['api_key'] ?? '')) ?: SlipOk::apiKey();

        if (blank($branch) || blank($key)) {
            Notification::make()->title('กรอก Branch ID และ API Key ก่อน')->warning()->send();

            return;
        }

        try {
            $response = app(SlipOk::class)->quota($branch, $key);
        } catch (Throwable $e) {
            Notification::make()->title('เชื่อมต่อ SlipOK ไม่ได้')->body('ตรวจอินเทอร์เน็ตของเซิร์ฟเวอร์ แล้วลองใหม่')->danger()->send();

            return;
        }

        if ($response->successful() && $response->json('success')) {
            $quota = (array) $response->json('data');
            Notification::make()
                ->title('เชื่อมต่อได้')
                ->body('โควตาคงเหลือ '.$this->formatQuota($quota).' · หมดอายุ '.$this->formatDate($quota['endDate'] ?? null))
                ->success()
                ->send();
            Cache::forget(SlipOk::QUOTA_CACHE_KEY);

            return;
        }

        $code = (int) $response->json('code');
        Notification::make()
            ->title('เชื่อมต่อไม่สำเร็จ')
            ->body(match ($code) {
                1001 => 'ไม่พบ Branch ID นี้',
                1002 => 'API Key ไม่ถูกต้อง',
                1003 => 'แพ็กเกจหมดอายุแล้ว',
                1004 => 'โควตาหมดแล้ว',
                1015 => 'ยังไม่มีแพ็กเกจ',
                default => 'SlipOK ตอบกลับ: '.($response->json('message') ?? 'HTTP '.$response->status()),
            }.($code ? ' (รหัส '.$code.')' : ''))
            ->danger()
            ->send();
    }

    private function quota(): ?array
    {
        return app(SlipOk::class)->cachedQuota();
    }

    private function quotaText(): string
    {
        if (! SlipOk::ready()) {
            return 'ยังไม่ได้เปิดใช้';
        }
        $quota = $this->quota();

        return $quota === null ? 'อ่านโควตาไม่ได้' : $this->formatQuota($quota).($this->quotaIsLow() ? ' (ใกล้หมด)' : '');
    }

    private function quotaIsLow(): bool
    {
        $quota = SlipOk::ready() ? $this->quota() : null;

        return $quota !== null && ((int) ($quota['quota'] ?? 0) + (int) ($quota['specialQuota'] ?? 0)) < SlipOk::LOW_QUOTA;
    }

    private function endDateText(): string
    {
        $quota = SlipOk::ready() ? $this->quota() : null;

        return $quota === null ? '—' : $this->formatDate($quota['endDate'] ?? null);
    }

    private function monthText(): string
    {
        $counts = SlipCheck::where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return 'ผ่าน '.(int) ($counts['passed'] ?? 0)
            .' · ไม่ผ่าน '.(int) ($counts['failed'] ?? 0)
            .' · ตรวจไม่ได้ '.((int) ($counts['error'] ?? 0) + (int) ($counts['skipped'] ?? 0));
    }

    private function formatQuota(array $quota): string
    {
        $text = number_format((int) ($quota['quota'] ?? 0)).' ครั้ง';
        if ((int) ($quota['specialQuota'] ?? 0) > 0) {
            $text .= ' + พิเศษ '.number_format((int) $quota['specialQuota']);
        }

        return $text;
    }

    private function formatDate(mixed $value): string
    {
        if (blank($value)) {
            return '—';
        }
        try {
            return display_date(Carbon::parse($value)->setTimezone(config('app.timezone')));
        } catch (Throwable) {
            return (string) $value;
        }
    }
}
