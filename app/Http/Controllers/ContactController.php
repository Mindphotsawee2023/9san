<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TimeSlot;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __invoke(): View
    {
        $contact = Setting::get('pages', 'contact', []);

        $openDays = collect(Setting::get('booking', 'open_days', []))
            ->map(fn ($day) => (int) $day)
            ->sortBy(fn (int $day) => ($day + 6) % 7) // Monday first
            ->map(fn (int $day) => Carbon::now()->startOfWeek(Carbon::SUNDAY)->addDays($day)->translatedFormat('l'))
            ->values();

        $slots = TimeSlot::active()->get(['start_time', 'end_time']);

        return view('pages.contact', [
            'route' => localized($contact['route'] ?? null),
            'mapUrl' => safe_url($contact['map_url'] ?? null),
            'lineUrl' => safe_url($contact['line_url'] ?? null),
            'lineId' => trim((string) ($contact['line_id'] ?? '')),
            'phone' => trim((string) ($contact['phone'] ?? '')),
            'openDays' => $openDays,
            'opensAt' => $slots->isEmpty() ? null : substr($slots->min('start_time'), 0, 5),
            'closesAt' => $slots->isEmpty() ? null : substr($slots->max('end_time'), 0, 5),
        ]);
    }
}
