<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'ระบบ';

    protected static ?string $navigationLabel = 'ผู้ใช้และสิทธิ์';

    protected static ?string $modelLabel = 'ผู้ใช้';

    protected static ?string $pluralModelLabel = 'ผู้ใช้และสิทธิ์';

    protected static ?int $navigationSort = 10;

    public static function passwordRule(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    /** New password + confirmation, shared by "create" and "set a new password". */
    public static function passwordFields(string $label = 'รหัสผ่าน'): Grid
    {
        return Grid::make(['default' => 1, 'md' => 2])->schema([
            TextInput::make('password')
                ->label($label)
                ->password()
                ->revealable()
                ->required()
                ->rule(self::passwordRule())
                ->notIn(User::WEAK_PASSWORDS)
                ->validationMessages(['not_in' => 'รหัสนี้เดาง่ายเกินไป'])
                ->helperText('อย่างน้อย 8 ตัว มีทั้งตัวอักษรและตัวเลข')
                ->autocomplete('new-password'),
            TextInput::make('password_confirmation')
                ->label('พิมพ์รหัสผ่านอีกครั้ง')
                ->password()
                ->revealable()
                ->required()
                ->same('password')
                ->validationMessages(['same' => 'รหัสผ่านทั้งสองช่องไม่ตรงกัน'])
                ->dehydrated(false)
                ->autocomplete('new-password'),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        $isSelf = fn (?User $record) => $record?->is(auth()->user()) ?? false;

        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลบัญชี')->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('name')->label('ชื่อที่แสดง')->required()->maxLength(100),
                        TextInput::make('username')
                            ->label('ชื่อผู้ใช้ (ใช้ล็อกอิน)')
                            ->required()
                            ->alphaDash()
                            ->minLength(3)
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'ชื่อผู้ใช้นี้มีคนใช้แล้ว', 'alpha_dash' => 'ใช้ได้เฉพาะตัวอักษรอังกฤษ ตัวเลข - และ _'])
                            ->autocomplete('off'),
                        TextInput::make('email')
                            ->label('อีเมล (ไม่บังคับ)')
                            ->email()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                    ]),
                    Toggle::make('is_active')
                        ->label('เปิดใช้งาน (ล็อกอินได้)')
                        ->helperText(fn (?User $record) => $isSelf($record)
                            ? 'ปิดบัญชีของตัวเองไม่ได้'
                            : 'ปิดแล้วจะเข้าหน้าแอดมินไม่ได้ทันที ข้อมูลที่เคยทำไว้ยังอยู่ครบ')
                        ->default(true)
                        ->disabled($isSelf),
                ]),
                Section::make('สิทธิ์')->schema([
                    Radio::make('role')
                        ->label('บทบาท')
                        ->options(User::ROLE_LABELS)
                        ->default(User::ROLE_STAFF)
                        ->required()
                        ->live()
                        ->disabled($isSelf)
                        ->helperText(fn (?User $record) => $isSelf($record) ? 'เปลี่ยนบทบาทของตัวเองไม่ได้' : null),
                    CheckboxList::make('abilities')
                        ->label('พนักงานคนนี้ทำอะไรได้บ้าง')
                        ->options(User::ABILITY_LABELS)
                        ->default(User::STAFF_ABILITIES)
                        ->helperText('ดูรายการจองได้ทุกคน ส่วนรายได้ การตั้งค่า และเนื้อหาเว็บ เป็นของเจ้าของสวนเท่านั้น')
                        ->visible(fn (Get $get) => $get('role') === User::ROLE_STAFF),
                ]),
                Section::make('รหัสผ่าน')
                    ->schema([self::passwordFields()])
                    ->visibleOn('create'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('ชื่อ')
                    ->searchable(['name', 'username'])
                    ->description(fn (User $record) => '@'.$record->username.($record->is(auth()->user()) ? ' · คุณ' : '')),
                TextColumn::make('role')
                    ->label('บทบาท')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === User::ROLE_OWNER ? 'เจ้าของสวน' : 'พนักงาน')
                    ->color(fn ($state) => $state === User::ROLE_OWNER ? 'primary' : 'gray'),
                TextColumn::make('abilities')
                    ->label('สิทธิ์')
                    ->getStateUsing(fn (User $record) => $record->isOwner()
                        ? ['ทำได้ทุกอย่าง']
                        : (array_map(fn ($a) => User::ABILITY_LABELS[$a], $record->staffAbilities()) ?: ['ดูรายการจองอย่างเดียว']))
                    ->listWithLineBreaks()
                    ->wrap()
                    ->visibleFrom('md'),
                ToggleColumn::make('is_active')
                    ->label('ใช้งาน')
                    ->disabled(fn (User $record) => $record->is(auth()->user()) || $record->isLastActiveOwner()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('แก้ไข'),
                    self::setPasswordAction(),
                    DeleteAction::make()
                        ->label('ลบ')
                        ->modalDescription('ถ้าแค่ไม่ให้ล็อกอินแล้ว ให้ปิดสวิตช์ "ใช้งาน" แทน ประวัติว่าใครยืนยันอะไรจะยังอยู่')
                        ->hidden(fn (User $record) => $record->is(auth()->user()) || $record->isLastActiveOwner()),
                ])->tooltip('คำสั่งเพิ่มเติม'),
            ]);
    }

    public static function setPasswordAction(): Action
    {
        return Action::make('setPassword')
            ->label('ตั้งรหัสผ่านใหม่')
            ->icon(Heroicon::OutlinedKey)
            ->modalHeading(fn (User $record) => 'ตั้งรหัสผ่านใหม่ให้ '.$record->name)
            ->modalDescription('แจ้งรหัสใหม่ให้เจ้าตัวทราบ และให้เขาเปลี่ยนเองอีกครั้งที่เมนู "เปลี่ยนรหัสผ่าน"')
            ->modalSubmitActionLabel('บันทึกรหัสใหม่')
            ->schema([self::passwordFields('รหัสผ่านใหม่')])
            ->hidden(fn (User $record) => $record->is(auth()->user()))
            ->action(function (User $record, array $data) {
                $record->forceFill(['password' => $data['password']])->save();
                Notification::make()->title('ตั้งรหัสผ่านใหม่แล้ว')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
