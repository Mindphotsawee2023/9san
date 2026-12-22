@extends('layouts.site', ['title' => __('จองพื้นที่นั่งทำงาน')])

@php
    $selectedArea = old('area_id') ? (int) old('area_id') : null;
    $selectedSlot = old('time_slot_id') ? (int) old('time_slot_id') : null;
    $dateValue = old('date', $date->toDateString());
    $maxCapacity = max(1, (int) $areas->max('capacity'));
    $slotGroups = $slots->groupBy(fn ($slot) => $slot->hours >= 6 ? 'full' : ($slot->hours >= 3 ? 'half' : 'hour'));
    $groupLabels = ['hour' => __('รายชั่วโมง'), 'half' => __('ครึ่งวัน'), 'full' => __('เต็มวัน')];
    $jsLocale = ['th' => 'th-TH', 'en' => 'en-GB', 'zh' => 'zh-CN'][app()->getLocale()];
@endphp

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">PRIVATE GARDEN WORKSPACE</span>
            <h1>{{ __('จองพื้นที่นั่งทำงาน') }}</h1>
            <p>{{ __('Work in Nature · Rest Your Mind — เลือกพื้นที่ส่วนตัวและช่วงเวลาที่เหมาะกับคุณ') }}</p>
            <ul class="hero-facts">
                <li>{{ __('เจ้าของสวนยืนยันก่อนเข้ารับบริการ') }}</li>
                <li>{{ __('เปิดเฉพาะกลางวัน ไม่ใช่การจองค้างคืน') }}</li>
                <li>{{ __('จองล่วงหน้าได้ :days วัน', ['days' => $lastDate->diffInDays($firstDate, true)]) }}</li>
            </ul>
            <a class="hero-link" href="{{ route('lookup') }}">{{ __('จองไว้แล้ว? ดูการจองของฉัน / ลืมรหัส') }} →</a>
        </div>
    </section>

    <div class="container-site reserve-layout">
        <form id="reserve-form" class="reserve-main" method="post" action="{{ route('reserve.store') }}" enctype="multipart/form-data"
              data-availability-url="{{ route('reserve.availability') }}" data-locale="{{ $jsLocale }}"
              data-text-full="{{ __('เต็มแล้ว') }}" data-text-open="{{ __('ว่าง :count ช่วง') }}"
              data-text-pick-area="{{ __('เลือกพื้นที่ก่อน แล้วระบบจะแสดงช่วงเวลาที่ว่าง') }}"
              data-text-slot-open="{{ __('ช่วงที่เลือกได้คือช่วงที่ยังว่าง') }}"
              data-text-no-slot="{{ __('วันนี้ไม่มีช่วงว่างในพื้นที่นี้ ลองเลือกวันอื่น') }}"
              data-text-loading="{{ __('กำลังตรวจสอบช่วงเวลาว่าง...') }}"
              data-text-error="{{ __('ตรวจสอบช่วงเวลาไม่สำเร็จ กรุณาลองใหม่') }}"
              data-text-person="{{ __('คน') }}" data-text-baht="{{ __('บาท') }}"
              data-text-seats="{{ __('เหลือ :count ที่') }}">
            @csrf
            <input type="hidden" name="policy_hash" value="{{ $policyHash }}">

            @if ($errors->any())
                <div class="form-alert" role="alert" tabindex="-1" id="form-errors">
                    <strong>{{ __('กรุณาตรวจสอบข้อมูลอีกครั้ง') }}</strong>
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. Area --}}
            <section class="step-card" aria-labelledby="step-area">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">1</span>
                    <div>
                        <h2 id="step-area">{{ __('เลือกพื้นที่') }}</h2>
                        <p>{{ __('สถานะว่างอ้างอิงวันที่') }} <strong data-status-date>{{ $date->translatedFormat('l j F') }}</strong> {{ __('(เปลี่ยนได้ในขั้นที่ 2)') }}</p>
                    </div>
                </header>
                <div @class(['area-grid', 'is-scroll' => $areas->count() > 4]) role="radiogroup" aria-labelledby="step-area" data-area-grid>
                    @foreach ($areas as $area)
                        @php
                            $info = $availability[$area->id] ?? ['reason' => null, 'slots' => []];
                            $openCount = count(array_filter($info['slots']));
                        @endphp
                        @php
                            $photo = $area->images->first();
                            $photoCount = $area->images->count();
                        @endphp
                        {{-- The whole card picks the area through the label stretched over it (.area-hit);
                             the photo button sits above that label, so pressing it never picks the area. --}}
                        <div class="area-card" data-area-card="{{ $area->id }}">
                            <input type="radio" id="area-{{ $area->id }}" name="area_id" value="{{ $area->id }}" data-capacity="{{ $area->capacity }}" data-shared="{{ $area->exclusive || $area->capacity < 2 ? '0' : '1' }}"
                                   data-name="{{ $area->name }}" @checked($selectedArea === $area->id) required
                                   aria-labelledby="area-{{ $area->id }}-name" aria-describedby="area-{{ $area->id }}-info">
                            <label class="area-hit" for="area-{{ $area->id }}" aria-hidden="true"></label>
                            <span @class(['area-media', 'is-whole' => $photo?->isWhole()]) data-variant="{{ $loop->index % 4 }}">
                                @if ($photo)
                                    {{-- Whole photo: a blurred copy of it fills the frame around it. --}}
                                    @if ($photo->isWhole())
                                        <img class="area-media-backdrop" src="{{ media_url($photo->path) }}" alt="" loading="lazy">
                                    @endif
                                    <img class="area-media-photo" src="{{ media_url($photo->path) }}" alt="" loading="lazy"
                                         @unless ($photo->isWhole()) style="object-position: {{ $photo->objectPosition() }}" @endunless>
                                @else
                                    <span aria-hidden="true">{{ mb_substr($area->name, 0, 1) }}</span>
                                @endif
                            </span>
                            <span class="area-body">
                                <span class="area-name" id="area-{{ $area->id }}-name">{{ $area->name }}</span>
                                <span id="area-{{ $area->id }}-info" class="area-info">
                                    @if (filled($area->description))
                                        <span class="area-desc" title="{{ $area->description }}">{{ $area->description }}</span>
                                    @endif
                                    <span class="area-meta">
                                        <span class="area-capacity">{{ $area->exclusive ? __('เหมาทั้งพื้นที่ · สูงสุด :count คน', ['count' => $area->capacity]) : __('รับได้ :count คน', ['count' => $area->capacity]) }}</span>
                                        @if ($photoCount > 1)
                                            <button type="button" class="area-photos-btn" data-area-photos
                                                    data-title="{{ $area->name }}"
                                                    data-photos="{{ json_encode($area->images->map(fn ($image) => media_url($image->path))->values()) }}"
                                                    aria-label="{{ __('ดูรูป :name ทั้งหมด :count รูป', ['name' => $area->name, 'count' => $photoCount]) }}">
                                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/></svg>
                                                {{ __(':count รูป', ['count' => $photoCount]) }}
                                            </button>
                                        @endif
                                        <span class="status-chip" data-area-status="{{ $area->id }}" data-state="{{ $info['reason'] ? 'closed' : ($openCount ? 'open' : 'full') }}">
                                            {{ $info['reason'] ?? ($openCount ? __('ว่าง :count ช่วง', ['count' => $openCount]) : __('เต็มแล้ว')) }}
                                        </span>
                                    </span>
                                </span>
                            </span>
                            <span class="area-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            </span>
                        </div>
                    @endforeach
                </div>
                @if ($areas->contains(fn ($area) => $area->images->count() > 1))
                    @include('partials.area-photos')
                @endif
            </section>

            @if ($services->isNotEmpty())
                <section class="step-card step-card-soft" aria-labelledby="services-title">
                    <h2 id="services-title" class="step-subtitle">{{ __('สิ่งที่ให้บริการ') }}</h2>
                    <p class="muted">{{ __('บริการเพิ่มเติมจากเจ้าของสวน ราคาไม่รวมในค่าจองพื้นที่') }}</p>
                    <ul class="service-list">
                        @foreach ($services as $service)
                            <li>
                                <span>{{ $service->name }}</span>
                                <span class="muted">{{ $service->type === 'free' ? __('ฟรี') : number_format($service->price).' '.__('บาท').($service->unit ? ' / '.$service->unit : '') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- 2. Date and time --}}
            <section class="step-card" aria-labelledby="step-time">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">2</span>
                    <div>
                        <h2 id="step-time">{{ __('เลือกวันและเวลา') }}</h2>
                        <p>{{ __('ค่าบริการคิดตามช่วงเวลา × จำนวนผู้ใช้บริการ') }}</p>
                    </div>
                </header>

                <div class="field">
                    <label class="field-label" for="date">{{ __('วันที่') }}</label>
                    <div class="date-row">
                        <input class="input" type="date" id="date" name="date" value="{{ $dateValue }}"
                               min="{{ $firstDate->toDateString() }}" max="{{ $lastDate->toDateString() }}" required>
                        <div class="quick-dates" aria-label="{{ __('วันที่เปิดถัดไป') }}">
                            @foreach ($quickDates as $quick)
                                <button type="button" class="quick-date" data-date="{{ $quick->toDateString() }}"
                                        aria-pressed="{{ $quick->toDateString() === $dateValue ? 'true' : 'false' }}">
                                    <small>{{ $quick->translatedFormat('D') }}</small>
                                    <strong>{{ $quick->format('j') }}</strong>
                                    <small>{{ $quick->translatedFormat('M') }}</small>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <p class="day-status" data-day-status role="status" aria-live="polite">{{ __('เลือกพื้นที่ก่อน แล้วระบบจะแสดงช่วงเวลาที่ว่าง') }}</p>

                <fieldset class="field">
                    <legend class="field-label">{{ __('ช่วงเวลา') }}</legend>
                    @foreach ($slotGroups as $group => $groupSlots)
                        <div class="slot-group">
                            <div class="slot-group-label">{{ $groupLabels[$group] }}</div>
                            <div class="slot-grid">
                                @foreach ($groupSlots as $slot)
                                    @php $open = $selectedArea === null || ($availability[$selectedArea]['slots'][$slot->id] ?? false); @endphp
                                    <label class="slot-chip">
                                        <input type="radio" name="time_slot_id" value="{{ $slot->id }}" data-price="{{ (float) $slot->price }}"
                                               data-label="{{ $slot->label }}" @checked($selectedSlot === $slot->id && $open) @disabled(! $open) required>
                                        <span class="slot-time">{{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}</span>
                                        <span class="slot-price">{{ number_format($slot->price) }} {{ __('บาท/คน') }}</span>
                                        <span class="slot-seats" data-slot-seats hidden></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </fieldset>

                <div class="field-grid">
                    <div class="field">
                        <label class="field-label" for="guests">{{ __('จำนวนผู้ใช้บริการ') }}</label>
                        <select class="input" id="guests" name="guests" required data-max="{{ $maxCapacity }}">
                            @for ($i = 1; $i <= $maxCapacity; $i++)
                                <option value="{{ $i }}" @selected((int) old('guests', 1) === $i)>{{ $i }} {{ __('คน') }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <fieldset class="pet-box">
                    <legend>{{ __('สัตว์เลี้ยงที่มาด้วย') }}</legend>
                    <div class="segmented" role="radiogroup" aria-label="{{ __('คุณมีสัตว์เลี้ยงมาด้วยหรือไม่?') }}">
                        <label><input type="radio" name="has_pets" value="no" @checked(old('has_pets') === 'no') required> {{ __('ไม่มี') }}</label>
                        <label><input type="radio" name="has_pets" value="yes" @checked(old('has_pets') === 'yes')> {{ __('มีสัตว์เลี้ยงมาด้วย') }}</label>
                    </div>
                    <div class="field-grid" data-pet-fields @if (old('has_pets') !== 'yes') hidden @endif>
                        <div class="field">
                            <label class="field-label" for="pet_count">{{ __('จำนวนสัตว์เลี้ยง (ตัว)') }}</label>
                            <input class="input" type="number" id="pet_count" name="pet_count" min="1" max="20" step="1" inputmode="numeric" value="{{ old('pet_count') ?: 1 }}">
                        </div>
                        <div class="field">
                            <label class="field-label" for="pet_type">{{ __('ประเภทสัตว์เลี้ยง (ไม่บังคับ)') }}</label>
                            <select class="input" id="pet_type" name="pet_type">
                                <option value="">{{ __('ไม่ระบุ') }}</option>
                                @foreach (['dog' => 'สุนัข', 'cat' => 'แมว', 'mixed' => 'หลายประเภท', 'other' => 'อื่น ๆ'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('pet_type') === $value)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="hint">{{ __('กรุณาดูแลสัตว์เลี้ยงตลอดเวลาที่ใช้บริการ เพื่อความปลอดภัยของทุกคนและสัตว์ในสวน') }}</p>
                </fieldset>
            </section>

            {{-- 3. Contact --}}
            <section class="step-card" aria-labelledby="step-contact">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">3</span>
                    <div>
                        <h2 id="step-contact">{{ __('ข้อมูลติดต่อและหลักฐานการชำระเงิน') }}</h2>
                        <p>{{ __('เจ้าของสวนจะติดต่อกลับเพื่อยืนยันการจอง') }}</p>
                    </div>
                </header>
                <div class="field-grid">
                    <div class="field">
                        <label class="field-label" for="customer_name">{{ __('ชื่อผู้จอง') }}</label>
                        <input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required minlength="2" maxlength="80" autocomplete="name">
                    </div>
                    <div class="field">
                        <label class="field-label" for="phone">{{ __('โทรศัพท์') }}</label>
                        <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="25" autocomplete="tel" inputmode="tel" placeholder="08x-xxx-xxxx">
                    </div>
                </div>
                <div class="field">
                    <label class="field-label" for="note">{{ __('หมายเหตุ (ไม่บังคับ)') }}</label>
                    <textarea class="input" id="note" name="note" rows="3" maxlength="400">{{ old('note') }}</textarea>
                </div>
                @if (filled($paymentNote))
                    <p class="info-note">{{ $paymentNote }}</p>
                @endif
                @include('partials.payment-accounts', ['accounts' => $accounts, 'areaMap' => $areaMap])
                <div class="field">
                    <label class="field-label" for="slip">{{ __('แนบหลักฐานการชำระเงิน (ไม่บังคับ)') }}</label>
                    <input class="input input-file" id="slip" name="slip" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="hint">{{ __('ภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 4 MB · เห็นได้เฉพาะเจ้าของสวนและพนักงาน') }}</p>
                </div>
            </section>

            {{-- 4. Policy --}}
            <section class="step-card" aria-labelledby="step-policy">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">4</span>
                    <div>
                        <h2 id="step-policy">{{ __('เงื่อนไขการยกเลิกและการคืนเงิน') }}</h2>
                    </div>
                </header>
                <div class="policy-text">{{ $policy }}</div>
                <label class="check">
                    <input type="checkbox" name="cancellation_accepted" value="1" @checked(old('cancellation_accepted')) required>
                    <span>{{ __('ข้าพเจ้าได้อ่านและยอมรับเงื่อนไขการยกเลิกและการคืนเงินข้างต้น') }}</span>
                </label>
                <label class="check">
                    <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                    <span>{{ __('ยินยอมให้ใช้ข้อมูลและหลักฐานเพื่อจัดการการจองและติดต่อกลับ') }}</span>
                </label>
            </section>
        </form>

        <aside class="reserve-summary" aria-labelledby="summary-title">
            <div class="summary-card">
                <h2 id="summary-title">{{ __('สรุปการจอง') }}</h2>
                <dl>
                    <div><dt>{{ __('พื้นที่') }}</dt><dd data-sum="area">—</dd></div>
                    <div><dt>{{ __('วันที่') }}</dt><dd data-sum="date">—</dd></div>
                    <div><dt>{{ __('ช่วงเวลา') }}</dt><dd data-sum="slot">—</dd></div>
                    <div><dt>{{ __('จำนวน') }}</dt><dd data-sum="guests">—</dd></div>
                </dl>
                <div class="summary-total">
                    <span>{{ __('ค่าบริการรวม') }}</span>
                    <strong data-sum="total">—</strong>
                </div>
                <p class="hint">{{ __('ราคานี้เป็นราคาเบื้องต้น ไม่ใช่ใบแจ้งหนี้') }}</p>
                <button class="btn btn-cta summary-submit" type="submit" form="reserve-form">{{ __('ส่งคำขอจอง') }}</button>
                <p class="hint">{{ __('การส่งคำขอจะพักสิทธิ์ช่วงเวลาที่เลือกไว้ จนกว่าเจ้าของสวนจะยืนยันหรือยกเลิก') }}</p>
            </div>
        </aside>
    </div>

    <div class="mobile-bar" data-mobile-bar>
        <div>
            <small>{{ __('ค่าบริการรวม') }}</small>
            <strong data-sum="total">—</strong>
        </div>
        <button class="btn btn-cta" type="submit" form="reserve-form">{{ __('ส่งคำขอจอง') }}</button>
    </div>
@endsection
