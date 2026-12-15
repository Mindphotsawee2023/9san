<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Support\Uploads;
use App\Models\Setting;
use App\Support\SiteProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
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
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/** Site name, tagline, logo and the languages offered to visitors. */
class SiteProfileSettings extends Page
{
    use OwnerOnly;

    public const LOGO_DIR = 'site';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'ระบบ';

    protected static ?string $navigationLabel = 'โปรไฟล์เว็บไซต์';

    protected static ?string $title = 'โปรไฟล์เว็บไซต์';

    protected static ?string $slug = 'site-profile';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $stored = SiteProfile::data();

        $this->form->fill([
            'name' => SiteProfile::name(),
            'tagline' => SiteProfile::tagline(),
            'logo' => $stored['logo'] ?? null,
            'locales' => array_values(array_diff(array_keys(SiteProfile::locales()), ['th'])),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make('ชื่อและโลโก้')
                    ->description('แสดงที่ส่วนหัวและท้ายของทุกหน้า แท็บเบราว์เซอร์ และหน้า admin')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('name')
                                ->label('ชื่อเว็บไซต์ (Title)')
                                ->required()
                                ->maxLength(80)
                                ->placeholder(SiteProfile::DEFAULT_NAME),
                            TextInput::make('tagline')
                                ->label('คำรองใต้ชื่อ')
                                ->helperText('เว้นว่างได้ ถ้าไม่ต้องการแสดง')
                                ->maxLength(60)
                                ->placeholder(SiteProfile::DEFAULT_TAGLINE),
                        ]),
                        FileUpload::make('logo')
                            ->label('รูปโลโก้')
                            ->helperText('แนะนำรูปสี่เหลี่ยมจัตุรัส อย่างน้อย 256×256 px · ไม่ใส่ = ใช้โลโก้เดิม')
                            ->image()
                            ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                            ->imageEditor()
                            ->maxSize(2048)
                            ->disk('public')
                            ->directory(self::LOGO_DIR)
                            ->avatar(),
                    ]),
                Section::make('ภาษาบนหน้าเว็บ')
                    ->description('ภาษาไทยเปิดเสมอ · ภาษาที่ปิดจะไม่อยู่ในรายการเลือกภาษา และช่องกรอกภาษานั้นในหน้า admin จะซ่อนไว้ (ข้อความที่เคยกรอกยังเก็บอยู่ เปิดกลับมาจะเห็นเหมือนเดิม)')
                    ->schema([
                        CheckboxList::make('locales')
                            ->label('ภาษาที่เปิดใช้ (นอกจากภาษาไทย)')
                            ->options(['en' => 'English', 'zh' => '中文'])
                            ->columns(2),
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
                        Action::make('view')
                            ->label('ดูหน้าเว็บ')
                            ->color('gray')
                            ->url(route('home'), shouldOpenInNewTab: true),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $previous = SiteProfile::data();

        $logo = $data['logo'] ?? null;
        $oldLogo = $previous['logo'] ?? null;
        if (filled($oldLogo) && $oldLogo !== $logo && str_starts_with($oldLogo, self::LOGO_DIR.'/') && ! str_contains($oldLogo, '..')) {
            Storage::disk('public')->delete($oldLogo);
        }

        $on = array_intersect(['en', 'zh'], (array) ($data['locales'] ?? []));

        Setting::put('site', 'profile', [
            'name' => trim((string) $data['name']),
            'tagline' => trim((string) ($data['tagline'] ?? '')),
            'logo' => filled($logo) ? $logo : null,
            'disabled_locales' => array_values(array_diff(['en', 'zh'], $on)),
        ]);
        SiteProfile::forget();

        Notification::make()->title('บันทึกโปรไฟล์เว็บไซต์แล้ว')->success()->send();

        // Reload so the admin header shows the new name and logo.
        $this->redirect(static::getUrl());
    }
}
