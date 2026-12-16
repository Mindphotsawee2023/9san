{{-- One account to pay into (the one the customer chose): $account is an App\Models\PaymentAccount or null. --}}
@if ($account && $account->isUsable())
    <div class="payment-account">
        <dl class="done-list">
            <div><dt>{{ __('ธนาคาร') }}</dt><dd class="bank-name">@include('partials.bank-logo', ['account' => $account, 'size' => 28])<span>{{ $account->bankDisplayName() }}@if ($account->bankAbbr()) <span class="bank-abbr">{{ $account->bankAbbr() }}</span>@endif</span></dd></div>
            @if (filled($account->holder))
                <div><dt>{{ __('ชื่อบัญชี') }}</dt><dd>{{ $account->holder }}</dd></div>
            @endif
        </dl>
        <div class="payment-rows">
            @include('partials.payment-numbers', ['account' => $account])
        </div>
    </div>
    @include('partials.qr-dialog')
@endif
