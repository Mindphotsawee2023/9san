@extends('layouts.site', ['title' => __('การจองของฉัน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">MY BOOKINGS</span>
            <h1>{{ __('การจองของฉัน') }}</h1>
            <p>{{ __('ดูว่าการจองพื้นที่หรือการสมัครเรียนของคุณถึงขั้นไหนแล้ว') }}</p>
        </div>
    </section>

    <div class="container-site lookup-layout" data-lookup
         data-find-url="{{ route('lookup.find') }}"
         data-status-url="{{ route('lookup.status') }}"
         data-type-code="{{ __('รหัสจอง') }}" data-type-phone="{{ __('เบอร์โทร') }}" data-type-name="{{ __('ชื่อผู้จอง') }}"
         data-text-searching="{{ __('กำลังค้นหา...') }}"
         data-text-error="{{ __('ค้นหาไม่สำเร็จ กรุณาลองใหม่') }}"
         data-text-busy="{{ __('ค้นหาบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่') }}"
         data-text-remove="{{ __('ลบออกจากเครื่องนี้') }}"
         data-text-updated="{{ __('อัปเดตแล้ว :code ตอนนี้ :status') }}">

        <aside class="lookup-panel">
            <div>
                <h2>{{ __('ค้นหาการจอง') }}</h2>
                <p class="lookup-lead">{{ __('สถานะอัปเดตเองทุก 15 วินาทีขณะเปิดหน้านี้') }}</p>
            </div>

            <form class="lookup-form" method="get" action="{{ route('lookup') }}" role="search" data-lookup-form>
                <label class="field-label" for="lookup-q">{{ __('รหัสจอง เบอร์โทร หรือชื่อ') }}</label>
                <div class="lookup-box">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input id="lookup-q" name="q" type="search" value="{{ $query }}" maxlength="60" autocomplete="off" enterkeyhint="search"
                           placeholder="{{ __('พิมพ์อย่างน้อย 3 ตัวอักษร') }}" data-lookup-input>
                    <span class="lookup-type" data-lookup-type hidden></span>
                </div>
                <button class="btn btn-primary lookup-submit" type="submit">{{ __('ค้นหา') }}</button>
            </form>

            <dl class="lookup-tips">
                <div><dt>{{ __('รหัสจอง') }}</dt><dd>{{ __('พิมพ์ให้ครบ เช่น WS-261219-K7M3Q') }}</dd></div>
                <div><dt>{{ __('เบอร์โทร') }}</dt><dd>{{ __('เบอร์ที่กรอกตอนจอง ครบทุกหลัก') }}</dd></div>
                <div><dt>{{ __('ชื่อ') }}</dt><dd>{{ __('ชื่อที่กรอกตอนจอง (การจองภายใน 30 วันที่ผ่านมาเป็นต้นไป)') }}</dd></div>
            </dl>

            <div class="lookup-device" data-lookup-saved hidden>
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
                <span>{{ __('บันทึกไว้ในเครื่องนี้') }} <b data-lookup-saved-count>0</b> {{ __('รายการ') }}</span>
                <button type="button" class="lookup-device-btn" data-lookup-show-saved>{{ __('แสดง') }}</button>
            </div>
        </aside>

        {{-- Says which booking changed when a quiet refresh brings a new status. --}}
        <p class="sr-only" role="status" data-lookup-announce></p>
        <section class="lookup-results" aria-label="{{ __('ผลการค้นหา') }}" aria-live="polite" aria-busy="false" data-lookup-results>
            @if ($search)
                @include('partials.lookup-results', ['query' => $query, 'search' => $search])
            @else
                <div class="lookup-empty">
                    <svg viewBox="0 0 48 48" width="44" height="44" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="21" cy="21" r="13"/><path d="M41 41l-10.5-10.5M16 21h10"/></svg>
                    <h2>{{ __('เริ่มพิมพ์เพื่อค้นหา') }}</h2>
                    <p>{{ __('ผลจะขึ้นที่นี่ทันทีระหว่างพิมพ์') }}</p>
                </div>
            @endif
        </section>
    </div>
@endsection
