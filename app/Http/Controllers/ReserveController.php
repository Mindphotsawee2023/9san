<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TimeSlot;
use App\Services\BookingAvailability;
use App\Services\SlipVerifier;
use App\Support\AdminAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReserveController extends Controller
{
    public function __construct(private BookingAvailability $availability) {}

    public function index(Request $request): View
    {
        $areas = Area::bookable()->with('images')->get();
        $quickDates = $this->availability->nextOpenDates(7);
        $date = $this->parseDate($request->query('date')) ?? $quickDates[0] ?? today();

        // Every account any area offers, and which areas offer each one (the page shows the chosen area's).
        $accounts = collect();
        $areaMap = [];
        foreach ($areas as $area) {
            foreach ($area->offeredPaymentAccounts() as $account) {
                $accounts->put($account->id, $account);
                $areaMap[$account->id][] = $area->id;
            }
        }

        return view('pages.reserve', [
            'areas' => $areas,
            'accounts' => $accounts->sortBy(fn ($a) => [$a->sort_order, $a->id])->values(),
            'areaMap' => $areaMap,
            'slots' => TimeSlot::active()->get(),
            'services' => Service::where('is_active', true)->orderBy('sort_order')->get(),
            'quickDates' => $quickDates,
            'date' => $date,
            'availability' => $this->availability->forDate($date, $areas),
            'firstDate' => $this->availability->firstDate(),
            'lastDate' => $this->availability->lastDate(),
            'policy' => $this->policyText(),
            'policyHash' => $this->policyHash(),
            'paymentNote' => localized(Setting::get('booking', 'payment_note')),
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $date = $this->parseDate($request->query('date'));
        if (! $date) {
            return response()->json(['message' => __('กรุณาเลือกวันที่')], 422);
        }

        return response()->json([
            'date' => $date->toDateString(),
            'reason' => $this->availability->dayClosedReason($date),
            'areas' => $this->availability->forDate($date, Area::bookable()->get()),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! hash_equals($this->policyHash(), $data['policy_hash'])) {
            throw ValidationException::withMessages([
                'cancellation_accepted' => __('เงื่อนไขการยกเลิกมีการเปลี่ยนแปลง กรุณาอ่านและยอมรับใหม่'),
            ]);
        }

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $slot = TimeSlot::active()->find($data['time_slot_id'])
            ?? throw ValidationException::withMessages(['time_slot_id' => __('รอบนี้ไม่ว่างหรือปิดบริการแล้ว กรุณาเลือกช่วงเวลาใหม่')]);
        $slipPath = $request->file('slip')?->store('slips/bookings', 'local');

        try {
            $booking = DB::transaction(function () use ($data, $date, $slot, $slipPath) {
                // Lock the area row so two people cannot take the same slot at once.
                $area = Area::bookable()->whereKey($data['area_id'])->lockForUpdate()->first();

                if (! $area) {
                    throw ValidationException::withMessages(['area_id' => __('พื้นที่นี้ไม่เปิดให้บริการ')]);
                }
                if ($data['guests'] > $area->capacity) {
                    throw ValidationException::withMessages(['guests' => __('พื้นที่นี้รับได้สูงสุด :count คน', ['count' => $area->capacity])]);
                }
                // Counted under the area lock, so two people cannot fill the last seats together.
                $left = $this->availability->seatsLeftFor($area, $date, $slot);
                if ($left === 0) {
                    throw ValidationException::withMessages(['time_slot_id' => __('รอบนี้ไม่ว่างหรือปิดบริการแล้ว กรุณาเลือกช่วงเวลาใหม่')]);
                }
                if ($data['guests'] > $left) {
                    throw ValidationException::withMessages(['guests' => __('รอบนี้เหลือที่ว่าง :count ที่ กรุณาลดจำนวนคนหรือเลือกช่วงเวลาอื่น', ['count' => $left])]);
                }

                $hasPets = $data['has_pets'] === 'yes';
                $amount = $slot->price * $data['guests'];

                // When there is something to pay and the area has accounts, the customer must
                // pick one of that area's accounts; nothing else is accepted.
                $account = null;
                if ($amount > 0 && $area->acceptsPayment()) {
                    $account = $area->findOfferedPaymentAccount($data['payment_account_id'] ?? null)
                        ?? throw ValidationException::withMessages(['payment_account_id' => __('กรุณาเลือกบัญชีที่โอนเงิน')]);
                }

                return Booking::create([
                    ...Booking::paymentAccountColumns($account),
                    'code' => $this->newCode($date),
                    'area_id' => $area->id,
                    'time_slot_id' => $slot->id,
                    'date' => $date,
                    'guests' => $data['guests'],
                    'customer_name' => trim($data['customer_name']),
                    'phone' => trim($data['phone']),
                    'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
                    'pet_count' => $hasPets ? (int) $data['pet_count'] : 0,
                    'pet_type' => $hasPets ? ($data['pet_type'] ?? null) : null,
                    'amount' => $amount,
                    'slip_path' => $slipPath,
                    'cancellation_policy_snapshot' => $this->policyText(),
                    'cancellation_accepted_at' => now(),
                    'consent_at' => now(),
                    'source' => 'workspace',
                ]);
            });
        } catch (\Throwable $e) {
            if ($slipPath) {
                Storage::disk('local')->delete($slipPath);
            }
            throw $e;
        }

        // SlipOK: a slip that passes marks the booking paid and confirmed. Never blocks.
        app(SlipVerifier::class)->verify($booking);
        AdminAlerts::newBooking($booking);

        return redirect()->route('reserve.done')->with('booking_id', $booking->id);
    }

    public function done(Request $request): View|RedirectResponse
    {
        $booking = Booking::with(['area', 'timeSlot', 'paymentAccount'])->find($request->session()->get('booking_id'));
        if (! $booking) {
            return redirect()->route('reserve');
        }
        // Keep the summary visible if the visitor refreshes once.
        $request->session()->keep('booking_id');

        return view('pages.reserve-done', [
            'booking' => $booking,
            'paymentNote' => localized(Setting::get('booking', 'payment_note')),
        ]);
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = Carbon::createFromFormat('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date->startOfDay() : null;
    }

    private function policyText(): string
    {
        return localized(Setting::get('booking', 'cancellation_policy'));
    }

    /** Ties the visitor's acceptance to the exact policy text they were shown. */
    private function policyHash(): string
    {
        return hash('sha256', $this->policyText());
    }

    private function newCode(Carbon $date): string
    {
        do {
            // No 0/O or 1/I so the code is easy to read out over the phone.
            $suffix = collect(range(1, 5))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
            $code = 'WS-'.$date->format('ymd').'-'.$suffix;
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
