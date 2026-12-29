<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Support\TranslatableFields;
use App\Models\Setting;
use App\Support\ServiceContact;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ContactSettings extends Page
{
    use OwnerOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'ข้อมูลติดต่อ';

    protected static ?string $title = 'ข้อมูลติดต่อและการเดินทาง';

    protected static ?string $slug = 'contact-settings';

    protected static ?int $navigationSort = 50;

    public ?array $data = [];

    public function mount(): void
    {
        $contact = Setting::get('pages', 'contact', []);

        $this->form->fill([
            'phone' => $contact['phone'] ?? null,
            'line_id' => $contact['line_id'] ?? null,
            'line_url' => $contact['line_url'] ?? null,
            'map_url' => $contact['map_url'] ?? null,
            'route' => $contact['route'] ?? [],
            'services' => array_merge(array_fill_keys(ServiceContact::FIELDS, null), array_intersect_key((array) Setting::get('pages', ServiceContact::KEY, []), array_flip(ServiceContact::FIELDS))),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make('ช่องทางติดต่อ')
                    ->description('ช่องที่เว้นว่างจะไม่แสดงบนหน้าติดต่อ')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('phone')
                                ->label('เบอร์โทร')
                                ->tel()
                                ->maxLength(40)
                                ->placeholder('เช่น 081-234-5678'),
                            TextInput::make('line_id')
                                ->label('LINE ID')
                                ->maxLength(60)
                                ->placeholder('เช่น @momentsgarden'),
                        ]),
                        self::linkField('line_url', 'ลิงก์เพิ่มเพื่อน LINE', 'https://line.me/R/ti/p/...'),
                        self::linkField('map_url', 'ลิงก์แผนที่ (Google Maps)', 'https://maps.app.goo.gl/...'),
                    ]),
                TranslatableFields::make('route', 'วิธีเดินทางมาที่สวน', textarea: true, required: false, maxLength: 2000),
                Section::make('ช่องทางติดต่อสำหรับหน้าบริการของเรา')
                    ->description('แสดงในกล่อง "ติดต่อสอบถาม" ของหน้ารายละเอียดบริการทุกรายการ · เว้นว่างทั้ง 3 ช่อง = ใช้เบอร์โทรและ LINE ของหน้าติดต่อด้านบนแทน · ถ้ากรอกช่องใดช่องหนึ่ง จะแสดงเฉพาะช่องที่กรอกในส่วนนี้')
                    ->statePath('services')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('phone')
                                ->label('เบอร์โทร')
                                ->tel()
                                ->maxLength(40)
                                ->placeholder('เช่น 081-234-5678'),
                            TextInput::make('line_id')
                                ->label('LINE ID')
                                ->maxLength(60)
                                ->placeholder('เช่น @piworldwide'),
                        ]),
                        self::linkField('line_url', 'ลิงก์เพิ่มเพื่อน LINE', 'https://line.me/R/ti/p/...'),
                    ]),
            ]);
    }

    private static function linkField(string $name, string $label, string $example): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->url()
            ->startsWith(['http://', 'https://'])
            ->validationMessages([
                'url' => 'ลิงก์ไม่ถูกต้อง ให้คัดลอกลิงก์เต็มจากแอปมาวาง',
                'starts_with' => 'ลิงก์ต้องขึ้นต้นด้วย https://',
            ])
            ->maxLength(500)
            ->placeholder($example);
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
                        Action::make('view')
                            ->label('ดูหน้าติดต่อ')
                            ->color('gray')
                            ->url(route('contact'), shouldOpenInNewTab: true),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $contact = Setting::get('pages', 'contact', []);

        foreach (['phone', 'line_id', 'line_url', 'map_url'] as $key) {
            $contact[$key] = trim((string) ($data[$key] ?? ''));
        }
        $contact['route'] = TranslatableFields::clean($data['route'] ?? []);

        Setting::put('pages', 'contact', $contact);

        $services = [];
        foreach (ServiceContact::FIELDS as $key) {
            $services[$key] = trim((string) ($data['services'][$key] ?? ''));
        }
        Setting::put('pages', ServiceContact::KEY, $services);

        Notification::make()->title('บันทึกแล้ว')->success()->send();
    }
}
