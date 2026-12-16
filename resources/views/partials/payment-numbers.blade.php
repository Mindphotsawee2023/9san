{{--
    Account number, PromptPay and QR rows of one account ($account), shared by the account
    picker and the booking confirmation. Numbers show in their usual written form; the copy
    buttons copy digits only. The QR opens in partials/qr-dialog (or as an image without JS).
--}}
@if (filled($account->account_number))
    <span class="payment-number">
        <span><small>{{ __('เลขที่บัญชี') }}</small> <span data-copy-text>{{ $account->accountNumberDisplay() }}</span></span>
        @include('partials.copy-button', ['value' => preg_replace('/[^0-9]/', '', $account->account_number)])
    </span>
@endif
@if (filled($account->promptpay))
    <span class="payment-number">
        <span><small>{{ __('พร้อมเพย์') }}</small> <span data-copy-text>{{ $account->promptPayDisplay() }}</span></span>
        @include('partials.copy-button', ['value' => preg_replace('/[^0-9]/', '', $account->promptpay)])
    </span>
@endif
@if (filled($account->qr_path))
    <span class="payment-number">
        <span><small>QR Code</small> {{ __('สแกนจ่ายผ่านแอปธนาคาร') }}</span>
        <a class="keep-btn" href="{{ media_url($account->qr_path) }}" target="_blank" rel="noopener"
           data-qr-open data-qr-bank="{{ $account->bankDisplayName() }}" data-qr-holder="{{ $account->holder }}"
           aria-haspopup="dialog">{{ __('แสดง QR') }}</a>
    </span>
@endif
