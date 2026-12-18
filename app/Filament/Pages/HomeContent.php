<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Setting;
use App\Support\LegacyMedia;
use App\Support\SiteStats;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class HomeContent extends Page
{
    use OwnerOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'เนื้อหาหน้าเว็บ';

    protected static ?string $navigationLabel = 'ข้อความหน้าแรก';

    protected static ?string $title = 'ข้อความหน้าแรก';

    protected static ?string $slug = 'home-content';

    protected static ?int $navigationSort = 10;

    /** Translated keys of the owner's welcome block, in form order. */
    private const WELCOME_TEXTS = ['heading', 'body', 'caption', 'role', 'invite_title', 'invite_body', 'reserve_label', 'gallery_label'];

    private const PURPOSE_TEXTS = ['heading', 'intro', 'closing'];

    /** The owner sets the letter's length limit within these bounds. */
    public const WELCOME_LIMIT_DEFAULT = 10000;

    public const WELCOME_LIMIT_MIN = 1000;

    public const WELCOME_LIMIT_MAX = 50000;

    public ?array $data = [];

    public function mount(): void
    {
        $welcome = Setting::get('pages', 'owner_welcome', []);
        $purpose = Setting::get('pages', 'purpose', []);

        LegacyMedia::ensureOnPublicDisk($welcome['image'] ?? null);

        $state = [
            'image' => $welcome['image'] ?? null,
            'signature' => $welcome['signature'] ?? null,
        ];
        foreach (self::WELCOME_TEXTS as $key) {
            $state['welcome_'.$key] = $welcome[$key] ?? [];
        }
        foreach (self::PURPOSE_TEXTS as $key) {
            $state['purpose_'.$key] = $purpose[$key] ?? [];
        }

        $state['welcome_max_chars'] = self::validLimit($welcome['max_chars'] ?? null);

        $stats = SiteStats::settings();
        $state['stats_enabled'] = $stats['enabled'];
        $state['stats_min_visitors'] = $stats['min_visitors'];

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Tabs::make('home')->tabs([
                    Tab::make('สารจากเจ้าของสวน')->schema([
                        TranslatableFields::make('welcome_heading', 'หัวข้อ', maxLength: 200),
                        // Long letters are shortened to 10 lines on the home page and read in full in a reading view.
                        TranslatableFields::make('welcome_body', 'ข้อความ (กด Enter เพื่อขึ้นย่อหน้าใหม่ · ถ้ายาวเกิน 13 บรรทัด หน้าแรกจะแสดง 10 บรรทัดพร้อมปุ่ม "อ่านสารฉบับเต็ม")', textarea: true, maxLength: fn (): int => $this->welcomeLimit(), counter: true),
                        TextInput::make('welcome_max_chars')
                            ->label('จำนวนตัวอักษรสูงสุดของข้อความ')
                            ->helperText('ปรับได้ '.number_format(self::WELCOME_LIMIT_MIN).'–'.number_format(self::WELCOME_LIMIT_MAX).' ตัวอักษร (ค่าเริ่มต้น '.number_format(self::WELCOME_LIMIT_DEFAULT).') ใช้กับทุกภาษา')
                            ->numeric()
                            ->integer()
                            ->minValue(self::WELCOME_LIMIT_MIN)
                            ->maxValue(self::WELCOME_LIMIT_MAX)
                            ->suffix('ตัวอักษร')
                            ->required()
                            ->live(onBlur: true)
                            ->maxWidth('xs'),
                        FileUpload::make('image')
                            ->label('รูปประกอบ')
                            ->helperText('รูปแนวนอนจะสวยที่สุด ขนาดไม่เกิน 4 MB')
                            ->image()
                            ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                            ->disk('public')
                            ->directory('home')
                            ->maxSize(4096)
                            ->imageEditor(),
                        TranslatableFields::make('welcome_caption', 'คำบรรยายใต้รูป', required: false, maxLength: 200),
                        TextInput::make('signature')
                            ->label('ลายเซ็น (ชื่อที่แสดงท้ายข้อความ)')
                            ->maxLength(100),
                        TranslatableFields::make('welcome_role', 'ตำแหน่งใต้ลายเซ็น', required: false, maxLength: 150),
                    ]),
                    Tab::make('จุดประสงค์ของสวน')->schema([
                        TranslatableFields::make('purpose_heading', 'หัวข้อ', maxLength: 200),
                        TranslatableFields::make('purpose_intro', 'ข้อความนำ', textarea: true, required: false, maxLength: 1000),
                        TranslatableFields::make('purpose_closing', 'ข้อความปิดท้าย', textarea: true, required: false, maxLength: 1000),
                        Text::make('หัวข้อย่อยแต่ละข้อ แก้ได้ที่เมนู "จุดประสงค์ของสวน"'),
                    ]),
                    Tab::make('ชวนมาจอง')->schema([
                        TranslatableFields::make('welcome_invite_title', 'หัวข้อชวนจอง (ท้ายหน้า)', maxLength: 200),
                        TranslatableFields::make('welcome_invite_body', 'ข้อความชวนจอง', textarea: true, required: false, maxLength: 1000),
                        TranslatableFields::make('welcome_reserve_label', 'ข้อความบนปุ่มจอง', maxLength: 60),
                        TranslatableFields::make('welcome_gallery_label', 'ข้อความบนปุ่มดูรูป', maxLength: 60),
                    ]),
                    Tab::make('ตัวเลขบนหน้าแรก')->schema([
                        Text::make(fn () => self::statsSummary()),
                        Toggle::make('stats_enabled')
                            ->label('แสดงจำนวนผู้เข้าชม ผู้จอง และผู้เรียนบนภาพหลัก')
                            ->helperText('นับเฉพาะการจองและที่นั่งเรียนที่ยังไม่ถูกยกเลิก ตัวเลขอัปเดตทุก 10 นาที'),
                        TextInput::make('stats_min_visitors')
                            ->label('เริ่มแสดงเมื่อมีผู้เข้าชมครบ')
                            ->helperText('0 = แสดงทันที ถ้าอยากรอให้ตัวเลขดูเยอะก่อน ให้ใส่จำนวนที่ต้องการ')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1000000)
                            ->suffix('คน')
                            ->required()
                            ->maxWidth('xs'),
                    ]),
                ]),
            ]);
    }

    /** The limit typed on the form, or the default while it is empty or out of bounds. */
    private function welcomeLimit(): int
    {
        return self::validLimit($this->data['welcome_max_chars'] ?? null);
    }

    private static function validLimit(mixed $value): int
    {
        $limit = is_numeric($value) ? (int) $value : 0;

        return $limit >= self::WELCOME_LIMIT_MIN && $limit <= self::WELCOME_LIMIT_MAX ? $limit : self::WELCOME_LIMIT_DEFAULT;
    }

    private static function statsSummary(): string
    {
        $counts = SiteStats::count();
        $settings = SiteStats::settings();
        $shown = $settings['enabled'] && $counts['visitors'] >= $settings['min_visitors'];

        return 'ตอนนี้: ผู้เข้าชม '.number_format($counts['visitors']).' · ผู้จองพื้นที่ '.number_format($counts['bookings'])
            .' · ผู้เรียนคอร์ส '.number_format($counts['learners'])
            .' · วันนี้ '.number_format($counts['today']).' คน — '
            .($shown ? 'กำลังแสดงบนหน้าแรก' : 'ยังไม่แสดงบนหน้าแรก');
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
                            ->label('ดูหน้าแรก')
                            ->color('gray')
                            ->url(route('home'), shouldOpenInNewTab: true),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        // Merge so keys this page does not edit survive.
        $welcome = Setting::get('pages', 'owner_welcome', []);
        $purpose = Setting::get('pages', 'purpose', []);

        foreach (self::WELCOME_TEXTS as $key) {
            $welcome[$key] = TranslatableFields::clean($data['welcome_'.$key] ?? []);
        }
        foreach (self::PURPOSE_TEXTS as $key) {
            $purpose[$key] = TranslatableFields::clean($data['purpose_'.$key] ?? []);
        }
        $welcome['image'] = $data['image'] ?: null;
        $welcome['signature'] = trim((string) ($data['signature'] ?? ''));
        $welcome['max_chars'] = (int) $data['welcome_max_chars'];

        Setting::put('pages', 'owner_welcome', $welcome);
        Setting::put('pages', 'purpose', $purpose);
        Setting::put('pages', 'home_stats', [
            'enabled' => (bool) $data['stats_enabled'],
            'min_visitors' => (int) $data['stats_min_visitors'],
        ]);

        Notification::make()->title('บันทึกแล้ว')->body('หน้าแรกแสดงข้อความใหม่แล้ว')->success()->send();
    }
}
