@php
    $tones = [
        'a' => ['สวนอบอุ่น', '#3a2419', '#2d5845'],
        'b' => ['เรียบร่วมสมัย', '#1c1c1a', '#a8744a'],
        'c' => ['สดชื่น', '#1f8a7e', '#f2a541'],
    ];
@endphp
<div class="fab" data-fab data-open="false">
    <div class="fab-panel" id="theme-panel" data-fab-panel role="group" aria-labelledby="theme-panel-title">
        <div class="fab-title" id="theme-panel-title">{{ __('ตั้งค่าการแสดงผล') }}</div>

        <div>
            <div class="fab-label">{{ __('โหมด') }}</div>
            <div class="fab-segment">
                <button type="button" data-set-mode="light" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    {{ __('สว่าง') }}
                </button>
                <button type="button" data-set-mode="dark" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                    {{ __('มืด') }}
                </button>
            </div>
        </div>

        <div>
            <div class="fab-label">{{ __('โทนสี') }}</div>
            <div class="fab-tones">
                @foreach ($tones as $code => [$name, $from, $to])
                    <button type="button" data-set-tone="{{ $code }}" aria-pressed="false">
                        <span class="tone-dot" style="background: linear-gradient(135deg, {{ $from }} 50%, {{ $to }} 50%)" aria-hidden="true"></span>
                        {{ __($name) }}
                    </button>
                @endforeach
            </div>
        </div>

        <div>
            <div class="fab-label-row">
                <label class="fab-label" for="text-size">{{ __('ขนาดตัวอักษร') }}</label>
                <span class="fab-size-actions">
                    <button type="button" class="fab-reset" data-size-reset hidden>{{ __('คืนค่าเดิม') }}</button>
                    <output class="fab-size-value" for="text-size" data-size-value>100%</output>
                </span>
            </div>
            @php $glyph = app()->getLocale() === 'th' ? 'ก' : 'A'; @endphp
            <div class="fab-size">
                <span class="fab-size-small" aria-hidden="true">{{ $glyph }}</span>
                <input type="range" id="text-size" min="90" max="130" step="5" value="100" data-set-size aria-valuetext="100%">
                <span class="fab-size-large" aria-hidden="true">{{ $glyph }}</span>
            </div>
        </div>
    </div>

    <button class="fab-trigger" type="button" data-fab-trigger aria-controls="theme-panel" aria-expanded="false"
            aria-label="{{ __('ตั้งค่าการแสดงผล') }}"
            data-label-open="{{ __('ตั้งค่าการแสดงผล') }}" data-label-close="{{ __('ปิดการตั้งค่า') }}">
        <svg class="icon-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22a10 10 0 1 1 10-10c0 2.2-1.8 3.5-4 3.5h-2a2 2 0 0 0-1.5 3.3c.6.8.1 3.2-2.5 3.2z"/><circle cx="7.5" cy="10.5" r="1.2" fill="currentColor"/><circle cx="12" cy="7" r="1.2" fill="currentColor"/><circle cx="16.5" cy="10.5" r="1.2" fill="currentColor"/></svg>
        <svg class="icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</div>
