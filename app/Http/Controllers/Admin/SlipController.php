<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppOrder;
use App\Models\Booking;
use App\Models\CourseRegistration;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Payment slips live on the private disk; only signed-in staff who may check
 * slips can open them, and nobody can guess a public URL.
 */
class SlipController extends Controller
{
    public function booking(Booking $booking): BinaryFileResponse
    {
        return $this->serve($booking->slip_path);
    }

    public function registration(CourseRegistration $registration): BinaryFileResponse
    {
        return $this->serve($registration->slip_path);
    }

    /** App orders are handled by the owner only, like the apps themselves. */
    public function appOrder(AppOrder $order): BinaryFileResponse
    {
        abort_unless(auth()->user()?->is_active && auth()->user()->isOwner(), 403);

        return $this->serve($order->slip_path);
    }

    private function serve(?string $path): BinaryFileResponse
    {
        abort_unless(auth()->user()?->is_active && auth()->user()->hasAbility('slips.verify'), 403);
        abort_if(blank($path) || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
