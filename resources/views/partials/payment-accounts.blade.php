{{--
    Account picker. The customer chooses the account they pay into; the server accepts
    only an account that the course / area / app offers.
    $accounts  Collection of App\Models\PaymentAccount
    $areaMap   (booking page only) account id => list of area ids that offer it; cards are
               shown for the chosen area by resources/js/reserve.js
--}}
@php
    $areaMap ??= null;
    $selected = (int) old('payment_account_id');
    $only = $areaMap === null && $accounts->count() === 1;
@endphp
@if ($accounts->isNotEmpty())
    <fieldset class="pay-choice" data-pay-choice>
        <legend class="field-label">{{ __('เลือกบัญชีที่โอนเงิน') }}</legend>
        @if ($areaMap !== null)
            <p class="hint" data-pay-hint>{{ __('เลือกพื้นที่ก่อน แล้วระบบจะแสดงบัญชีสำหรับพื้นที่นั้น') }}</p>
        @elseif ($accounts->count() > 1)
            <p class="hint">{{ __('เลือกบัญชีที่คุณโอนเงินเข้า เพื่อให้ตรวจยอดได้ถูกต้อง') }}</p>
        @endif
        <div class="pay-list">
            @foreach ($accounts as $account)
                <label class="pay-card" @if ($areaMap !== null) data-areas="{{ implode(',', $areaMap[$account->id] ?? []) }}" hidden @endif>
                    <input type="radio" name="payment_account_id" value="{{ $account->id }}" required
                           @checked($selected === $account->id || $only) @disabled($areaMap !== null)>
                    <span class="pay-card-body">
                        <span class="pay-card-head">
                            @if ($account->bankLogo())
                                <img class="bank-logo" src="{{ $account->bankLogo() }}" alt="" width="40" height="40" loading="lazy">
                            @endif
                            <span class="pay-card-title">
                                <strong>{{ $account->bankDisplayName() }}@if ($account->bankAbbr()) <span class="bank-abbr">{{ $account->bankAbbr() }}</span>@endif</strong>
                                @if (filled($account->holder))
                                    <small>{{ $account->holder }}</small>
                                @endif
                            </span>
                        </span>
                        @if (filled($account->account_number))
                            <span class="payment-number">
                                <span><small>{{ __('เลขที่บัญชี') }}</small> {{ $account->account_number }}</span>
                                <button type="button" class="keep-btn" data-copy="{{ preg_replace('/[^0-9]/', '', $account->account_number) }}" data-copied="{{ __('คัดลอกแล้ว') }}">{{ __('คัดลอก') }}</button>
                            </span>
                        @endif
                        @if (filled($account->promptpay))
                            <span class="payment-number">
                                <span><small>{{ __('พร้อมเพย์') }}</small> {{ $account->promptpay }}</span>
                                <button type="button" class="keep-btn" data-copy="{{ preg_replace('/[^0-9]/', '', $account->promptpay) }}" data-copied="{{ __('คัดลอกแล้ว') }}">{{ __('คัดลอก') }}</button>
                            </span>
                        @endif
                        @if (filled($account->qr_path))
                            <img class="payment-qr" src="{{ media_url($account->qr_path) }}" alt="{{ __('QR สำหรับชำระเงิน :bank', ['bank' => $account->bankDisplayName()]) }}" loading="lazy">
                        @endif
                    </span>
                    <span class="area-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </span>
                </label>
            @endforeach
        </div>
        @if ($areaMap !== null)
            <p class="hint" data-pay-none hidden>{{ __('พื้นที่นี้ยังไม่มีบัญชีรับเงิน ชำระตามที่เจ้าของสวนแจ้งหลังยืนยันการจอง') }}</p>
        @endif
    </fieldset>
@endif
