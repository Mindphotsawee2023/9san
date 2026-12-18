{{-- Results on "check my booking": the cards for a search (BookingSearch::find), or the ones saved on this device ($saved).
     When the cards are taller (desktop) or wider (phone) than the screen, initLookup turns the list into a slider. --}}
@php
    $saved ??= false;
    $items = $search['items'];
@endphp

@if ($search['hint'])
    <div class="lookup-note" role="status">{{ $search['hint'] }}</div>
@elseif ($items->isEmpty())
    <div class="lookup-empty" role="status">
        <svg viewBox="0 0 48 48" width="44" height="44" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="21" cy="21" r="13"/><path d="M41 41l-10.5-10.5M16 21h10"/></svg>
        <h2>{{ $saved ? __('ยังไม่มีการจองที่บันทึกไว้ในเครื่องนี้') : __('ไม่พบการจอง') }}</h2>
        <p>{{ $saved ? __('เว็บจำไว้ให้อัตโนมัติเมื่อจองหรือสมัครจากเครื่องนี้') : __('ลองค้นด้วยเบอร์โทรที่ใช้ตอนจอง หรือติดต่อเจ้าของสวนทาง LINE') }}</p>
    </div>
@else
    <div class="track-results" data-track-results>
        <div class="track-results-head">
            <p class="track-live">
                {{ $saved ? __('บันทึกไว้ในเครื่องนี้ :count รายการ', ['count' => $items->count()]) : __('พบ :count รายการ', ['count' => $items->count()]) }}
                · {{ __('อัปเดตอัตโนมัติ') }}
            </p>
            <div class="track-nav" data-track-nav hidden>
                <button type="button" class="track-nav-btn" data-track-prev aria-label="{{ __('รายการก่อนหน้า') }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                </button>
                <span class="track-count" data-track-count aria-live="polite">1 / {{ $items->count() }}</span>
                <button type="button" class="track-nav-btn" data-track-next aria-label="{{ __('รายการถัดไป') }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </button>
            </div>
        </div>
        <ul class="track-list" data-track-list tabindex="0" aria-label="{{ __('ผลการค้นหา') }}">
            @foreach ($items as $card)
                @include('partials.track-card', ['card' => $card])
            @endforeach
        </ul>
        <p class="track-privacy">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            {{ __('ซ่อนชื่อและเบอร์บางส่วนเพื่อความเป็นส่วนตัว') }}
        </p>
    </div>
@endif
