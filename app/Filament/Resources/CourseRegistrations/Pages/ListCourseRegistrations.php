<?php

namespace App\Filament\Resources\CourseRegistrations\Pages;

use App\Filament\Concerns\RefreshesLive;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\CourseRegistration;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCourseRegistrations extends ListRecords
{
    use RefreshesLive;

    protected static string $resource = CourseRegistrationResource::class;

    public function getTabs(): array
    {
        $count = fn (callable $scope) => ($n = $scope(CourseRegistration::query())->count()) ? $n : null;

        $todo = fn (Builder $query) => $query->where(fn (Builder $q) => $q
            ->where('status', 'pending')
            ->orWhere(fn (Builder $q) => $q->awaitingSlipCheck())
            ->orWhereNull('read_at'))
            ->where('status', '!=', 'cancelled');
        $pending = fn (Builder $query) => $query->where('status', 'pending');
        $slips = fn (Builder $query) => $query->awaitingSlipCheck();
        $waitlist = fn (Builder $query) => $query->where('status', 'waitlist');
        $upcoming = fn (Builder $query) => $query->where('status', 'confirmed')
            ->whereHas('session', fn (Builder $q) => $q->whereDate('date', '>=', today()));

        return [
            'todo' => Tab::make('ต้องจัดการ')->modifyQueryUsing($todo)->badge($count($todo))->badgeColor('warning'),
            'pending' => Tab::make('รอยืนยัน')->modifyQueryUsing($pending)->badge($count($pending)),
            'slips' => Tab::make('สลิปรอตรวจ')->modifyQueryUsing($slips)->badge($count($slips)),
            'waitlist' => Tab::make('แจ้งความสนใจ')->modifyQueryUsing($waitlist)->badge($count($waitlist)),
            'upcoming' => Tab::make('ยืนยันแล้ว')->modifyQueryUsing($upcoming),
            'cancelled' => Tab::make('ยกเลิก')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled')),
            'all' => Tab::make('ทั้งหมด'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'todo';
    }
}
