{{-- Copy button (initCopyButtons in resources/js/pages.js). $value is what gets copied; put
     data-copy-text on the shown text in the same row so it can be selected if copying fails.
     $icon = true: an icon-only button for tight rows ($label names it for screen readers); the result
     shows as a tick and a small tip, and is read out by the status line after it. --}}
@if (! empty($icon))
    <button type="button" class="keep-btn is-icon{{ isset($class) ? ' '.$class : '' }}" data-copy="{{ $value }}"
            aria-label="{{ $label ?? __('คัดลอก') }}" title="{{ __('คัดลอก') }}"
            data-copied="{{ __('คัดลอกแล้ว') }}" data-copy-keys="{{ __('กด Ctrl+C') }}" data-copy-touch="{{ __('กดค้างที่ตัวเลข') }}">
        <svg class="copy-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
        <svg class="copy-ico-done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6L9 17l-5-5"/></svg>
    </button>
    <span class="sr-only" role="status" data-copy-status></span>
@else
    <button type="button" class="keep-btn{{ isset($class) ? ' '.$class : '' }}" data-copy="{{ $value }}"
            data-copied="{{ __('คัดลอกแล้ว') }}" data-copy-keys="{{ __('กด Ctrl+C') }}" data-copy-touch="{{ __('กดค้างที่ตัวเลข') }}">{{ __('คัดลอก') }}</button>
@endif
