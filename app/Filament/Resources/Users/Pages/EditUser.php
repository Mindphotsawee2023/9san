<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** Staff set up before per-person abilities have none saved: show what they really have. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['abilities'] = $this->getRecord()->staffAbilities();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $role = $data['role'] ?? $this->getRecord()->role;
        $data['abilities'] = $role === User::ROLE_STAFF ? array_values($data['abilities'] ?? []) : null;
        if (array_key_exists('email', $data)) {
            $data['email'] = filled($data['email']) ? $data['email'] : null;
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $record = $this->getRecord();
        $data = $this->form->getState();
        $staysOwner = ($data['role'] ?? $record->role) === User::ROLE_OWNER && ($data['is_active'] ?? $record->is_active);

        // Someone must always be able to manage the garden.
        if ($record->isLastActiveOwner() && ! $staysOwner) {
            Notification::make()
                ->title('บันทึกไม่ได้')
                ->body('ต้องมีเจ้าของสวนที่ใช้งานได้อย่างน้อย 1 บัญชี')
                ->danger()
                ->send();
            $this->halt();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            UserResource::setPasswordAction(),
            DeleteAction::make()
                ->label('ลบ')
                ->hidden(fn (User $record) => $record->is(auth()->user()) || $record->isLastActiveOwner()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}