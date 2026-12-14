@extends('layouts.site', ['title' => __('ที่ตั้งสวนและการติดต่อ')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">FIND THE GARDEN</span>
            <h1>{{ __('ที่ตั้งสวนและการติดต่อ') }}</h1>
            <p>{{ __('วางแผนการเดินทางและติดต่อเจ้าของสวน') }}</p>
        </div>
    </section>

    @php $hasChannels = $mapUrl || $lineUrl || $lineId !== '' || $phone !== ''; @endphp

    <div class="container-site contact-layout">
        <section class="step-card" aria-labelledby="route-title">
            <header class="step-head">
                <span class="step-no" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </span>
                <div>
                    <h2 id="route-title">{{ __('การเดินทาง') }}</h2>
                    <p>{{ __('เส้นทางและจุดสังเกตจากเจ้าของสวน') }}</p>
                </div>
            </header>

            @if ($route !== '')
                <div class="route-text">
                    @foreach (preg_split('/\R\s*\R/u', $route) as $paragraph)
                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                    @endforeach
                </div>
            @else
                <p class="empty-card">{{ __('เจ้าของสวนยังไม่ได้ระบุเส้นทาง') }}</p>
            @endif

            @if ($mapUrl)
                <a class="btn btn-primary contact-map-btn" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg>
                    {{ __('เปิดแผนที่') }}
                </a>
            @endif
        </section>

        <section class="step-card" aria-labelledby="channels-title">
            <header class="step-head">
                <span class="step-no" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z"/></svg>
                </span>
                <div>
                    <h2 id="channels-title">{{ __('ช่องทางติดต่อ') }}</h2>
                    <p>{{ __('สอบถามเส้นทางและการเดินทางได้ตามช่องทางที่เจ้าของสวนระบุ') }}</p>
                </div>
            </header>

            @if ($hasChannels)
                <ul class="contact-list">
                    @if ($phone !== '')
                        <li>
                            <a class="contact-item" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">
                                <span class="contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/></svg></span>
                                <span><small>{{ __('โทรศัพท์') }}</small><strong>{{ $phone }}</strong></span>
                            </a>
                        </li>
                    @endif
                    @if ($lineUrl)
                        <li>
                            <a class="contact-item" href="{{ $lineUrl }}" target="_blank" rel="noopener noreferrer">
                                <span class="contact-icon is-line" aria-hidden="true" lang="en">LINE</span>
                                <span><small>LINE</small><strong>{{ __('ติดต่อทาง LINE') }}</strong></span>
                            </a>
                        </li>
                    @endif
                    @if ($lineId !== '')
                        <li>
                            <div class="contact-item">
                                <span class="contact-icon is-line" aria-hidden="true" lang="en">ID</span>
                                <span><small>LINE ID</small><strong>{{ $lineId }}</strong></span>
                                <button type="button" class="keep-btn contact-copy" data-copy="{{ $lineId }}"
                                        data-copied="{{ __('คัดลอกแล้ว') }}">{{ __('คัดลอก') }}</button>
                            </div>
                        </li>
                    @endif
                </ul>
            @else
                <p class="empty-card">{{ __('ยังไม่ได้ระบุข้อมูลติดต่อสาธารณะ') }}</p>
            @endif
        </section>

        <section class="step-card step-card-soft contact-hours" aria-labelledby="hours-title">
            <h2 id="hours-title" class="step-subtitle">{{ __('วันและเวลาเปิดให้จอง') }}</h2>
            @if ($openDays->isNotEmpty())
                <ul class="day-chips">
                    @foreach ($openDays as $day)
                        <li class="chip">{{ $day }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($opensAt && $closesAt)
                <p>{{ __('เวลา :from–:to น.', ['from' => $opensAt, 'to' => $closesAt]) }}</p>
            @endif
            <p class="hint">{{ __('สวนเปิดรับเฉพาะผู้ที่จองล่วงหน้า เพื่อรักษาความสงบและความเป็นส่วนตัว') }}</p>
            <div class="invite-actions contact-actions">
                <a class="btn btn-cta" href="{{ route('reserve') }}">{{ __('จองพื้นที่นั่งทำงาน') }}</a>
                <a class="btn btn-outline" href="{{ route('courses') }}">{{ __('คอร์สเรียนในสวน') }}</a>
            </div>
        </section>
    </div>
@endsection
