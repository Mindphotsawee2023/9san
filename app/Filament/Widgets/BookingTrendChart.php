<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesLive;
use App\Models\Booking;
use App\Models\PageVisit;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

/** New booking requests and website visitors per day. */
class BookingTrendChart extends ChartWidget
{
    use RefreshesLive;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'คำขอจองและผู้เข้าชมรายวัน';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['7' => '7 วัน', '30' => '30 วัน', '90' => '90 วัน'];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?: 30);
        $start = today()->subDays($days - 1);
        $dates = collect(range(0, $days - 1))->map(fn (int $i) => $start->copy()->addDays($i));

        $requests = Booking::where('created_at', '>=', $start)
            ->get(['created_at'])
            ->countBy(fn (Booking $b) => $b->created_at->toDateString());

        $visits = PageVisit::where('visited_on', '>=', $start)
            ->selectRaw('visited_on, count(*) as total')
            ->groupBy('visited_on')
            ->pluck('total', 'visited_on')
            ->mapWithKeys(fn ($total, $day) => [substr((string) $day, 0, 10) => (int) $total]);

        return [
            'datasets' => [
                $this->dataset('คำขอจองใหม่', $dates, $requests, '#2d5845'),
                $this->dataset('ผู้เข้าชม', $dates, $visits, '#c19b5c'),
            ],
            'labels' => $dates->map(fn ($d) => display_date($d, 'j M', false))->all(),
        ];
    }

    private function dataset(string $label, Collection $dates, Collection $counts, string $color): array
    {
        return [
            'label' => $label,
            'data' => $dates->map(fn ($d) => $counts[$d->toDateString()] ?? 0)->all(),
            'borderColor' => $color,
            'backgroundColor' => $color.'33',
            'fill' => true,
            'tension' => 0.35,
            'pointRadius' => 2,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
