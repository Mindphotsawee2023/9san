<?php

namespace App\Filament\Pages;

use App\Support\AdminDisplay;
use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Each person picks their own text size, mode, contrast and tone; saved on their account. */
class DisplaySettings extends Page
{
    protected static ?string $title = 'การแสดงผล';

    protected static ?string $slug = 'display';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(auth()->user()->displayPreferences());
    }

    public function form(Schema $schema): Schema
    {
        $choice = fn (string $name, string $label, array $options, ?string $help = null) => ToggleButtons::make($name)
            ->label($label)
            ->helperText($help)
            ->options($options)
            ->inline()
            ->required();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('ปรับให้อ่านสบายตา')
                    ->description('ค่านี้ใช้เฉพาะบัญชีของคุณ ทุกเครื่องที่เข้าระบบด้วยบัญชีนี้จะเห็นแบบเดียวกัน')
                    ->schema([
                        $choice('size', 'ขนาดตัวอักษร', AdminDisplay::SIZES, 'ขยายทั้งตัวอักษรและปุ่มให้ใหญ่ขึ้น'),
                        $choice('mode', 'โหมด', AdminDisplay::MODES, 'แนะนำโหมดสว่างสำหรับการใช้งานตอนกลางวัน'),
                        $choice('contrast', 'ความคมชัด', AdminDisplay::CONTRASTS, 'แบบสูง: ตัวอักษรเข้มขึ้น เส้นขอบชัดขึ้น'),
                        $choice('tone', 'โทนสี', AdminDisplay::TONES, 'ชุดเดียวกับหน้าเว็บของสวน'),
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
                        Action::make('save')->label('บันทึก')->submit('save'),
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')
                ->label('กลับเป็นค่าแนะนำ')
                ->color('gray')
                ->action(fn () => $this->store(AdminDisplay::DEFAULTS)),
        ];
    }

    public function save(): void
    {
        $this->store($this->form->getState());
    }

    protected function store(array $choices): void
    {
        $user = auth()->user();
        $user->ui_preferences = AdminDisplay::resolve($choices);
        $user->save();

        Notification::make()->title('บันทึกการแสดงผลแล้ว')->success()->send();

        // A full reload, because the look is printed in the page head.
        $this->redirect(static::getUrl());
    }
}
