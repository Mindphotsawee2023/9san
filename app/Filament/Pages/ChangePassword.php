<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Users\UserResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Every account changes its own password here (reached from the user menu). */
class ChangePassword extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $title = 'เปลี่ยนรหัสผ่าน';

    protected static ?string $slug = 'password';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make()
                    ->description('หลังเปลี่ยนแล้ว ใช้รหัสใหม่ในการล็อกอินครั้งต่อไป อุปกรณ์อื่นที่ล็อกอินค้างไว้จะถูกออกจากระบบ')
                    ->schema([
                        TextInput::make('current_password')
                            ->label('รหัสผ่านปัจจุบัน')
                            ->password()
                            ->revealable()
                            ->required()
                            ->currentPassword()
                            ->validationMessages(['current_password' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง'])
                            ->autocomplete('current-password')
                            ->maxWidth('md'),
                        UserResource::passwordFields('รหัสผ่านใหม่'),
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
                        Action::make('save')->label('เปลี่ยนรหัสผ่าน')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();

        $user->forceFill(['password' => $data['password']])->save();

        // Keep this session signed in; AuthenticateSession compares this hash on every request.
        session()->put('password_hash_'.Filament::getAuthGuard(), $user->getAuthPassword());
        session()->forget('weak_password');
        auth()->logoutOtherDevices($data['password']);
        session()->put('password_hash_'.Filament::getAuthGuard(), auth()->user()->getAuthPassword());

        $this->form->fill();

        Notification::make()->title('เปลี่ยนรหัสผ่านแล้ว')->success()->send();
    }
}
