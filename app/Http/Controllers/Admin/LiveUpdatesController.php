<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\AppOrders\AppOrderResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\Feedback\FeedbackResource;
use App\Http\Controllers\Controller;
use App\Models\SlipCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Polled every 10 seconds by the admin pages (resources/views/filament/live-updates.blade.php).
 *
 *   sig    – changes whenever anything this person can see has changed: the page then
 *            refreshes its menu badges, tables and dashboard numbers
 *   toasts – bell notifications that arrived since the last poll, shown as pop-ups
 */
class LiveUpdatesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $state = [];
        foreach ([BookingResource::class, CourseRegistrationResource::class, AppOrderResource::class, FeedbackResource::class] as $resource) {
            if ($resource::canAccess()) {
                $query = $resource::getModel()::query();
                $state[class_basename($resource)] = [$query->count(), $query->max('updated_at')];
            }
        }
        $state['slips'] = SlipCheck::max('id');
        $state['unread'] = $user->unreadNotifications()->count();

        return response()->json([
            'sig' => md5(json_encode($state)),
            'now' => now()->toIso8601String(),
            'toasts' => $this->toasts($user, $request->query('since')),
        ]);
    }

    /** Unread notifications from the last poll on (the page skips ones it has shown). */
    private function toasts($user, mixed $since): array
    {
        if (! is_string($since) || $since === '') {
            return [];
        }
        try {
            $from = Carbon::parse($since)->subSecond();
        } catch (Throwable) {
            return [];
        }

        return $user->unreadNotifications()
            ->where('created_at', '>=', $from)
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'title' => (string) ($n->data['title'] ?? ''),
                'body' => (string) ($n->data['body'] ?? ''),
                'status' => (string) ($n->data['status'] ?? 'info'),
                'url' => $n->data['actions'][0]['url'] ?? null,
            ])
            ->values()
            ->all();
    }
}
