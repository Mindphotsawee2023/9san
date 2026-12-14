@extends('layouts.site', ['title' => __('การจองของฉัน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">MY BOOKINGS</span>
            <h1>{{ __('การจองของฉัน') }}</h1>
            <p>{{ __('ดูรหัสและสถานะการจองพื้นที่และการสมัครเรียนของคุณ') }}</p>
        </div>
    </section>

    <div class="container-site lookup-layout">
        <section class="step-card" aria-labelledby="device-title">
            <header class="step-head">
                <span class="step-no" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
                </span>
                <div>
                    <h2 id="device-title">{{ __('การจองที่บันทึกไว้ในเครื่องนี้') }}</h2>
                    <p>{{ __('เว็บจำไว้ให้อัตโนมัติเมื่อจองหรือสมัครจากเครื่องนี้') }}</p>
                </div>
            </header>

            <div data-my-bookings
                 data-status-url="{{ route('lookup.status') }}"
                 data-text-checking="{{ __('กำลังตรวจสอบสถานะ...') }}"
                 data-text-unknown="{{ __('ไม่พบในระบบ (อาจถูกลบแล้ว)') }}"
                 data-text-remove="{{ __('ลบออกจากเครื่องนี้') }}"
                 data-text-offline="{{ __('ตรวจสอบสถานะไม่สำเร็จ แสดงข้อมูลที่บันทึกไว้') }}">
                <ul class="ticket-list" data-list></ul>
                <p class="empty-card" data-empty hidden>{{ __('ยังไม่มีการจองที่บันทึกไว้ในเครื่องนี้') }}</p>
            </div>
            <p class="hint">{{ __('ถ้าใช้เครื่องร่วมกับผู้อื่น กด “ลบออกจากเครื่องนี้” หลังใช้งาน') }}</p>
        </section>

        <section class="step-card" id="find" aria-labelledby="find-title">
            <header class="step-head">
                <span class="step-no" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </span>
                <div>
                    <h2 id="find-title">{{ __('ลืมรหัส? ค้นหาด้วยเบอร์โทร') }}</h2>
                    <p>{{ __('ใช้เบอร์โทรที่กรอกตอนจอง และวันที่ที่จองไว้ (วันที่มาใช้บริการหรือวันเรียน)') }}</p>
                </div>
            </header>

            @if ($errors->any())
                <div class="form-alert" role="alert" tabindex="-1" id="form-errors">
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('lookup.search') }}#find" class="field-grid lookup-form">
                @csrf
                <div class="field">
                    <label class="field-label" for="lookup-phone">{{ __('โทรศัพท์') }}</label>
                    <input class="input" id="lookup-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required maxlength="25"
                           value="{{ old('phone', $searched['phone'] ?? '') }}" placeholder="08x-xxx-xxxx">
                </div>
                <div class="field">
                    <label class="field-label" for="lookup-date">{{ __('วันที่จองไว้') }}</label>
                    <input class="input" id="lookup-date" name="date" type="date" required value="{{ old('date', $searched['date'] ?? '') }}">
                </div>
                <button class="btn btn-primary" type="submit">{{ __('ค้นหา') }}</button>
            </form>

            @if ($results !== null)
                <div class="lookup-results" role="status">
                    @if ($results->isEmpty())
                        <p class="empty-card">{{ __('ไม่พบการจองที่ตรงกับเบอร์โทรและวันที่นี้ กรุณาตรวจสอบอีกครั้ง หรือติดต่อเจ้าของสวน') }}</p>
                    @else
                        <p class="hint">{{ __('พบ :count รายการ', ['count' => $results->count()]) }}</p>
                        <ul class="ticket-list">
                            @foreach ($results as $ticket)
                                @include('partials.ticket-card', ['ticket' => $ticket])
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
