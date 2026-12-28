<?php

namespace App\Filament\Resources\CourseRegistrations\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\CourseRegistrations\RegistrationActions;
use Filament\Resources\Pages\ViewRecord;

class ViewCourseRegistration extends ViewRecord
{
    use RefreshesLive;

    protected static string $resource = CourseRegistrationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Opening a sign-up counts as reading it ("read requests" for staff).
        $this->getRecord()->markRead();
    }

    public function getTitle(): string
    {
        return 'คำขอสมัคร '.$this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return RegistrationActions::all();
    }
}
