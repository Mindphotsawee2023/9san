{{--
    Account picker. The customer picks a bank first, then the account they pay into; the server
    accepts only an account that the course / area / app offers.
    $accounts  Collection of App\Models\PaymentAccount
    $areaMap   (booking page only) account id => list of area ids that offer it; cards are
               shown for the chosen area by resources/js/reserve.js

    Without JavaScript every account shows, grouped under its bank's name. With it
    (initPayChoice in resources/js/pages.js) the bank buttons show and only the chosen
    bank's accounts are listed.
--}}
@php
    $areaMap ??= null;
    $selected = (int) old('payment_account_id');
    $only = $areaMap === null && $accounts->count() === 1;
    $groups = $accounts->groupBy(fn ($account) => $account->bankGroupKey());
@endphp
@if ($accounts->isNotEmpty())
    <fieldset class="pay-choice" data-pay-choice>
        <legend class="field-label">{{ __('เลือกบัญชีที่โอนเงิน') }}</legend>
        @if ($areaMap !== null)
            <p class="hint" data-pay-hint>{{ __('เลือกพื้นที่ก่อน แล้วระบบจะแสดงบัญชีสำหรับพื้นที่นั้น') }}</p>
        @elseif ($groups->count() > 1)
            <p class="hint">{{ __('เลือกธนาคาร แล้วเลือกบัญชีที่คุณโอนเงินเข้า เพื่อให้ตรวจยอดได้ถูกต้อง') }}</p>
        @elseif ($accounts->count() > 1)
            <p class="hint">{{ __('เลือกบัญชีที่คุณโอนเงินเข้า เพื่อให้ตรวจยอดได้ถูกต้อง') }}</p>
        @endif

        <div class="pay-banks" data-pay-banks role="group" aria-label="{{ __('ธนาคาร') }}" hidden>
            @foreach ($groups as $key => $group)
                @php $first = $group->first(); @endphp
                <button type="button" class="pay-bank" data-pay-bank="{{ $key }}" aria-pressed="false" aria-controls="pay-group-{{ $loop->index }}">
                    @include('partials.bank-logo', ['account' => $first, 'size' => 36])
                    <span class="pay-bank-text">
                        <strong>{{ $first->bankDisplayName() }}</strong>
                        <small>
                            @if ($first->bankAbbr()){{ $first->bankAbbr() }} · @endif<span data-pay-count data-template="{{ __(':count บัญชี') }}">{{ __(':count บัญชี', ['count' => $group->count()]) }}</span>
                        </small>
                    </span>
                </button>
            @endforeach
        </div>
        <p class="pay-error" data-pay-error role="alert" hidden>{{ __('กรุณาเลือกธนาคาร แล้วเลือกบัญชีที่คุณโอนเงินเข้า') }}</p>

        <div class="pay-list">
            @foreach ($groups as $key => $group)
                <div class="pay-group" id="pay-group-{{ $loop->index }}" data-pay-group="{{ $key }}" role="group" aria-label="{{ $group->first()->bankDisplayName() }}">
                    <p class="pay-group-title">{{ $group->first()->bankDisplayName() }}</p>
                    @foreach ($group as $account)
                        <label class="pay-card" @if ($areaMap !== null) data-areas="{{ implode(',', $areaMap[$account->id] ?? []) }}" hidden @endif>
                            <input type="radio" name="payment_account_id" value="{{ $account->id }}" required
                                   @checked($selected === $account->id || $only) @disabled($areaMap !== null)>
                            <span class="pay-card-body">
                                <span class="pay-card-head">
                                    @include('partials.bank-logo', ['account' => $account, 'size' => 40])
                                    <span class="pay-card-title">
                                        <strong>{{ $account->bankDisplayName() }}@if ($account->bankAbbr()) <span class="bank-abbr">{{ $account->bankAbbr() }}</span>@endif</strong>
                                        @if (filled($account->holder))
                                            <small>{{ $account->holder }}</small>
                                        @endif
                                    </span>
                                </span>
                                @include('partials.payment-numbers', ['account' => $account])
                            </span>
                            <span class="area-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
        @if ($areaMap !== null)
            <p class="hint" data-pay-none hidden>{{ __('พื้นที่นี้ยังไม่มีบัญชีรับเงิน ชำระตามที่เจ้าของสวนแจ้งหลังยืนยันการจอง') }}</p>
        @endif
    </fieldset>
    @include('partials.qr-dialog')
@endif
