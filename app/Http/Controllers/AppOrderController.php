<?php

namespace App\Http\Controllers;

use App\Models\AppOrder;
use App\Models\ShowcaseApp;
use App\Services\SlipVerifier;
use App\Support\AdminAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Ordering one of "Our Apps": pay by transfer, attach the slip, the owner checks it in admin. */
class AppOrderController extends Controller
{
    public function create(ShowcaseApp $showcaseApp): View
    {
        abort_unless($showcaseApp->canBeOrdered(), 404);

        return view('pages.apps.order', [
            'app' => $showcaseApp,
            'accounts' => $showcaseApp->offeredPaymentAccounts(),
        ]);
    }

    public function store(Request $request, ShowcaseApp $showcaseApp): RedirectResponse
    {
        abort_unless($showcaseApp->canBeOrdered(), 404);

        // Bots fill every field; people never see this one.
        if (filled($request->input('website'))) {
            return redirect()->route('apps.show', $showcaseApp);
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[+\d\s()\-]{8,25}$/'],
            // Length first (bail): a very long address never reaches the slower email check.
            'email' => ['bail', 'required', 'string', 'max:150', 'email'],
            'line_id' => ['nullable', 'string', 'max:60', 'regex:/^[@\w.\-]+$/u'],
            'note' => ['nullable', 'string', 'max:400'],
            'payment_account_id' => ['required', 'integer'],
            'slip' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'consent' => ['accepted'],
        ], [
            'payment_account_id.*' => __('กรุณาเลือกบัญชีที่โอนเงิน'),
        ], [
            'customer_name' => __('ชื่อ-นามสกุล'),
            'phone' => __('เบอร์โทรศัพท์'),
            'email' => __('อีเมล'),
            'line_id' => __('LINE ID'),
            'note' => __('หมายเหตุ'),
            'slip' => __('สลิปการโอนเงิน'),
            'consent' => __('การยินยอม'),
        ]);

        // Only an account this app offers right now; checked before the slip is stored.
        $account = $showcaseApp->findOfferedPaymentAccount($data['payment_account_id'])
            ?? throw ValidationException::withMessages(['payment_account_id' => __('บัญชีที่เลือกใช้ไม่ได้แล้ว กรุณาเลือกบัญชีใหม่')]);

        $slipPath = $request->file('slip')->store(AppOrder::SLIP_DIR, 'local');

        try {
            $order = AppOrder::create([
                ...AppOrder::paymentAccountColumns($account),
                'code' => AppOrder::newCode(),
                'showcase_app_id' => $showcaseApp->id,
                'app_title' => $showcaseApp->getTranslation('title', 'th'),
                'amount' => $showcaseApp->price,
                'customer_name' => trim($data['customer_name']),
                'phone' => trim($data['phone']),
                'email' => trim($data['email']),
                'line_id' => filled($data['line_id'] ?? null) ? trim($data['line_id']) : null,
                'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
                'slip_path' => $slipPath,
                'status' => 'pending',
                'consent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($slipPath);
            throw $e;
        }

        // SlipOK: a slip that passes marks the order paid. Never blocks.
        app(SlipVerifier::class)->verify($order);
        AdminAlerts::newAppOrder($order);

        return redirect()->route('apps.order.done', $showcaseApp)->with('app_order_id', $order->id);
    }

    public function done(Request $request, ShowcaseApp $showcaseApp): View|RedirectResponse
    {
        $order = AppOrder::whereKey($request->session()->get('app_order_id'))->where('showcase_app_id', $showcaseApp->id)->first();
        if (! $order) {
            return redirect()->route('apps.show', $showcaseApp);
        }
        // Keep the summary visible if the visitor refreshes once.
        $request->session()->keep('app_order_id');

        return view('pages.apps.order-done', ['app' => $showcaseApp, 'order' => $order]);
    }
}
