<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CourseRegistration;
use App\Support\BookingSearch;
use App\Support\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "Check my booking": one search box (code, phone or name, see BookingSearch) and the
 * bookings saved on this device. The page works without JavaScript (?q=); with it,
 * results arrive as rendered cards while the visitor types.
 */
class LookupController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->query($request);

        return view('pages.lookup', [
            'query' => $query,
            'search' => $query !== '' ? BookingSearch::find($query) : null,
        ]);
    }

    /** The cards for what has been typed so far, as HTML for the page to drop in. */
    public function find(Request $request): JsonResponse
    {
        $query = $this->query($request);
        $search = BookingSearch::find($query);

        return response()->json([
            'type' => $search['type'],
            'count' => $search['items']->count(),
            'html' => view('partials.lookup-results', ['query' => $query, 'search' => $search])->render(),
        ]);
    }

    /** Current status of the codes saved on this device: each needs the phone it was booked with. */
    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:20'],
            'items.*.code' => ['required', 'string', 'max:40'],
            'items.*.phone' => ['required', 'string', 'max:25'],
        ]);

        $wanted = collect($data['items'])->mapWithKeys(fn ($i) => [$i['code'] => phone_digits($i['phone'])]);
        $codes = $wanted->keys()->all();

        $records = $this->matching(Booking::with(['area', 'timeSlot'])->whereIn('code', $codes)->get(), $wanted)
            ->concat($this->matching(CourseRegistration::with(['course', 'session'])->whereIn('code', $codes)->get(), $wanted));

        $cards = $records->map(fn ($record) => Ticket::track($record))->sortByDesc('date')->values();

        return response()->json([
            'items' => $records->map(fn ($record) => $record instanceof Booking ? Ticket::fromBooking($record) : Ticket::fromRegistration($record))->keyBy('code'),
            'html' => view('partials.lookup-results', ['query' => '', 'search' => ['type' => null, 'hint' => null, 'items' => $cards], 'saved' => true])->render(),
        ]);
    }

    private function query(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 60);
    }

    /** Keep only records whose phone matches the one saved with their code. */
    private function matching(Collection $records, Collection $wanted): Collection
    {
        return $records->filter(fn ($record) => phone_digits($record->phone) === $wanted[$record->code]);
    }
}
