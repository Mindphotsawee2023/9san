{{-- Copy button (initCopyButtons in resources/js/pages.js). $value is what gets copied; put
     data-copy-text on the shown text in the same row so it can be selected if copying fails. --}}
<button type="button" class="keep-btn{{ isset($class) ? ' '.$class : '' }}" data-copy="{{ $value }}"
        data-copied="{{ __('คัดลอกแล้ว') }}" data-copy-keys="{{ __('กด Ctrl+C') }}" data-copy-touch="{{ __('กดค้างที่ตัวเลข') }}">{{ __('คัดลอก') }}</button>
