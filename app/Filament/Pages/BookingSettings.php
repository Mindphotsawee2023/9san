<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Support\TranslatableFields;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BookingSettings extends Page
{
    use OwnerOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'ตั้งค่าการจอง';

    protected static ?string $navigationLabel = 'วันเปิดและเงื่อนไข';

    protected static ?string $title = 'วันเปิดและเงื่อนไขการจอง';

    protected static ?string $slug = 'booking-settings';

    protected static ?int $navigationSort = 40;

    /** Sunday first, matching Carbon's dayOfWeek (0 = Sunday). */
    public const DAY_LABELS = [
        0 => 'อาทิตย์',
        1 => 'จันทร์',
        2 => 'อังคาร',
        3 => 'พุธ',
        4 => 'พฤหัสบดี',
        5 => 'ศุกร์',
        6 => 'เสาร์',
    ];

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'open_days' => array_map('strval', Setting::get('booking', 'open_days', [])),
            'booking_window_days' => Setting::get('booking', 'booking_window_days', 90),
            'payment_note' => Setting::get('booking', 'payment_note', []),
            'cancellation_policy' => Setting::get('booking', 'cancellation_policy', []),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make('วันที่เปิดรับจอง')
                    ->description('วันปิดเฉพาะครั้ง เช่น ฝนตก ให้ตั้งที่เมนู "วันปิดสวน"')
                    ->schema([
                        CheckboxList::make('open_days')
                            ->label('เปิดทุกวัน')
                            ->options(array_map('strval', self::DAY_LABELS))
                            ->columns(['default' => 2, 'sm' => 4, 'lg' => 7])
                            ->required()
                            ->validationMessages(['required' => 'เลือกอย่างน้อย 1 วัน']),
                        TextInput::make('booking_window_days')
                            ->label('จองล่วงหน้าได้ไม่เกิน (วัน)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->suffix('วัน')
                            ->required()
                            ->maxWidth('xs'),
                    ]),
                TranslatableFields::make('payment_note', 'ข้อความเรื่องการชำระเงิน (แสดงหลังจองเสร็จ)', textarea: true, required: false, maxLength: 1000),
                TranslatableFields::make('cancellation_policy', 'เงื่อนไขการยกเลิก (ผู้จองต้องกดยอมรับ)', textarea: true, maxLength: 2000),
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
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $days = array_map('intval', $data['open_days']);
        sort($days);

        Setting::put('booking', 'open_days', $days);
        Setting::put('booking', 'booking_window_days', (int) $data['booking_window_days']);
        Setting::put('booking', 'payment_note', TranslatableFields::clean($data['payment_note'] ?? []));
        Setting::put('booking', 'cancellation_policy', TranslatableFields::clean($data['cancellation_policy'] ?? []));

        Notification::make()
            ->title('บันทึกแล้ว')
            ->body('การจองใหม่จะใช้ค่านี้ทันที การจองเดิมยังใช้เงื่อนไขที่ผู้จองยอมรับไว้')
            ->success()
            ->send();
    }
}
