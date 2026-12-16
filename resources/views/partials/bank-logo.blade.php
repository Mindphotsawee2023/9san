{{-- A listed bank's logo, or a plain bank icon for any other bank. $account, $size (px). --}}
@if ($account->bankLogo())
    <img class="bank-logo" src="{{ $account->bankLogo() }}" alt="" width="{{ $size }}" height="{{ $size }}" style="width: {{ $size }}px; height: {{ $size }}px" loading="lazy">
@else
    <span class="bank-logo bank-logo-plain" style="width: {{ $size }}px; height: {{ $size }}px" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18L12 4 3 10z"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/></svg>
    </span>
@endif
