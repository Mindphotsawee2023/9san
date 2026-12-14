<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CourseRegistration;
use App\Support\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "My bookings": the on-device list (filled by the browser) and a lookup by
 * phone + date for people who lost their code. Both need the phone number,
 * so a code alone never reveals anything.
 */
class LookupController extends Controller
{
    public function index(): View
    {
        return view('pages.lookup', ['results' => null]);
    }

    public function search(Request $request): View
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:25', 'regex:/^[+\d\s()\-]{8,25}$/'],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'phone.*' => __('กรุณากรอกเบอร์โทรให้ถูกต้อง (อย่างน้อย 8 หลัก)'),
            'date.*' => __('กรุณาเลือกวันที่'),
        ]);

        $phone = phone_digits($data['phone']);

        $bookings = Booking::with(['area', 'timeSlot'])
            ->whereDate('date', $data['date'])
            ->get()
            ->filter(fn (Booking $b) => phone_digits($b->phone) === $phone)
            ->map(fn (Booking $b) => Ticket::fromBooking($b));

        $registrations = CourseRegistration::with(['course', 'session'])
            ->whereHas('session', fn ($q) => $q->whereDate('date', $data['date']))
            ->get()
            ->filter(fn (CourseRegistration $r) => phone_digits($r->phone) === $phone)
            ->map(fn (CourseRegistration $r) => Ticket::fromRegistration($r));

        return view('pages.lookup', [
            'results' => $bookings->concat($registrations)->values(),
            'searched' => $data,
        ]);
    }

    /** Current status of the codes saved on this device. */
    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:20'],
            'items.*.code' => ['required', 'string', 'max:40'],
            'items.*.phone' => ['required', 'string', 'max:25'],
        ]);

        $wanted = collect($data['items'])->mapWithKeys(fn ($i) => [$i['code'] => phone_digits($i['phone'])]);
        $codes = $wanted->keys()->all();

        $found = $this->matching(Booking::with(['area', 'timeSlot'])->whereIn('code', $codes)->get(), $wanted)
            ->map(fn (Booking $b) => Ticket::fromBooking($b))
            ->concat(
                $this->matching(CourseRegistration::with(['course', 'session'])->whereIn('code', $codes)->get(), $wanted)
                    ->map(fn (CourseRegistration $r) => Ticket::fromRegistration($r))
            );

        return response()->json(['items' => $found->keyBy('code')]);
    }

    /** Keep only records whose phone matches the one saved with their code. */
    private function matching(Collection $records, Collection $wanted): Collection
    {
        return $records->filter(fn ($record) => phone_digits($record->phone) === $wanted[$record->code]);
    }
}
