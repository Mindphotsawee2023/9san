{{-- One account to pay into (the one the customer chose): $account is an App\Models\PaymentAccount or null. --}}
@if ($account && $account->isUsable())
    <div class="payment-account">
        <dl class="done-list">
            <div><dt>{{ __('ธนาคาร') }}</dt><dd class="bank-name">@if ($account->bankLogo())<img class="bank-logo" src="{{ $account->bankLogo() }}" alt="" width="28" height="28" loading="lazy">@endif<span>{{ $account->bankDisplayName() }}@if ($account->bankAbbr()) <span class="bank-abbr">{{ $account->bankAbbr() }}</span>@endif</span></dd></div>
            @if (filled($account->holder))
                <div><dt>{{ __('ชื่อบัญชี') }}</dt><dd>{{ $account->holder }}</dd></div>
            @endif
            @if (filled($account->account_number))
                <div>
                    <dt>{{ __('เลขที่บัญชี') }}</dt>
                    <dd class="payment-number">
                        <span>{{ $account->account_number }}</span>
                        <button type="button" class="keep-btn" data-copy="{{ preg_replace('/[^0-9]/', '', $account->account_number) }}" data-copied="{{ __('คัดลอกแล้ว') }}">{{ __('คัดลอก') }}</button>
                    </dd>
                </div>
            @endif
            @if (filled($account->promptpay))
                <div>
                    <dt>{{ __('พร้อมเพย์') }}</dt>
                    <dd class="payment-number">
                        <span>{{ $account->promptpay }}</span>
                        <button type="button" class="keep-btn" data-copy="{{ preg_replace('/[^0-9]/', '', $account->promptpay) }}" data-copied="{{ __('คัดลอกแล้ว') }}">{{ __('คัดลอก') }}</button>
                    </dd>
                </div>
            @endif
        </dl>
        @if (filled($account->qr_path))
            <img class="payment-qr" src="{{ media_url($account->qr_path) }}" alt="{{ __('QR สำหรับชำระเงิน') }}" loading="lazy">
        @endif
    </div>
@endif
