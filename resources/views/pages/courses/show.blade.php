@extends('layouts.site', ['title' => $course->title, 'description' => \Illuminate\Support\Str::limit($course->description, 150)])

@php
    $paid = ! $course->isFree();
    $minSeats = $course->minSeats();
    $firstOpenId = $openSessions->first()?->id;
    // The amount the form opens with: the pricing picked before (after an error), else the default.
    $startOffer = $course->offer($course->offersChoice() ? (old('pricing') === 'group' ? 'group' : 'single') : $course->defaultPricing());
    $preselect = (int) old('course_session_id', request('session'));
    $outline = array_filter(array_map('trim', preg_split('/\R/', (string) $course->outline)));
    $hoursText = rtrim(rtrim(number_format((float) $course->hours, 1), '0'), '.');
@endphp

@section('content')
    <section class="course-hero">
        <div class="container-site course-hero-grid">
            <div class="course-hero-copy">
                <a class="back-link" href="{{ route('courses') }}">← {{ __('คอร์สเรียนทั้งหมด') }}</a>
                <div class="course-hero-badges">
                    @include('partials.course-badge', ['course' => $course])
                </div>
                <h1>{{ $course->title }}</h1>
                @if (filled($course->description))
                    <p class="lead">{{ $course->description }}</p>
                @endif
                <ul class="hero-facts">
                    <li>{{ __(':hours ชั่วโมง', ['hours' => $hoursText]) }}</li>
                    @if ($course->capacity)
                        <li>{{ __('รับ :count ท่าน/รอบ', ['count' => $course->capacity]) }}</li>
                    @endif
                    @unless ($paid)
                        <li>{{ __('เรียนฟรี') }}</li>
                    @endunless
                    @if (filled($course->venue))
                        <li>{{ $course->venue }}</li>
                    @endif
                </ul>
                @if ($paid)
                    @include('pages.courses.partials.price', ['course' => $course, 'hero' => true])
                @endif
                <a class="btn btn-gold" href="#register">{{ $openSessions->isNotEmpty() ? __('เลือกรอบและสมัครเรียน') : __('แจ้งความสนใจเรียน') }}</a>
            </div>
            @if ($course->image_path)
                <figure @class(['course-hero-media', 'is-whole' => $course->isImageWhole()])>
                    @include('pages.courses.partials.cover', ['course' => $course, 'alt' => $course->title, 'priority' => true])
                </figure>
            @endif
        </div>
    </section>

    <div class="container-site course-layout">
        <div class="course-main">
            @if (filled($course->audience))
                <section class="step-card">
                    <h2 class="step-subtitle">{{ __('เหมาะสำหรับ') }}</h2>
                    <p>{{ $course->audience }}</p>
                </section>
            @endif

            @if ($outline)
                <section class="step-card" aria-labelledby="outline-title">
                    <h2 id="outline-title" class="step-subtitle">{{ __('คุณจะได้อะไรจากหลักสูตรนี้') }}</h2>
                    <ul class="check-list">
                        @foreach ($outline as $line)
                            <li>{{ ltrim($line, "•-* \t") }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($course->agendaItems->isNotEmpty())
                <section class="step-card" aria-labelledby="agenda-title">
                    <h2 id="agenda-title" class="step-subtitle">{{ __('กำหนดการ') }}</h2>
                    <ol class="timeline">
                        @foreach ($course->agendaItems as $item)
                            <li>
                                <span class="timeline-time">
                                    @if ($item->start_time)
                                        {{ substr($item->start_time, 0, 5) }}@if ($item->end_time)–{{ substr($item->end_time, 0, 5) }}@endif
                                    @endif
                                </span>
                                <span>{{ $item->activity }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($documents->isNotEmpty())
                <section class="step-card" aria-labelledby="documents-title">
                    <h2 id="documents-title" class="step-subtitle">{{ __('เอกสารรายละเอียดคอร์ส') }}</h2>
                    @include('pages.courses.partials.file-list', ['files' => $documents, 'rows' => 3, 'label' => __('เอกสารรายละเอียดคอร์ส'), 'withOwner' => false, 'counted' => $course])
                </section>
            @endif

            @if ($course->instructors->isNotEmpty())
                <section class="step-card" aria-labelledby="instructor-title">
                    <h2 id="instructor-title" class="step-subtitle">{{ __('ผู้สอน') }}</h2>
                    <div class="instructor-list">
                        @foreach ($course->instructors as $instructor)
                            <div class="instructor">
                                @if ($instructor->portrait_path)
                                    <img src="{{ media_url($instructor->portrait_path) }}" alt="" loading="lazy">
                                @else
                                    <span class="instructor-initial" aria-hidden="true">{{ mb_substr($instructor->name, 0, 1) }}</span>
                                @endif
                                <div>
                                    <strong>{{ $instructor->name }}</strong>
                                    @if (filled($instructor->position))<small>{{ $instructor->position }}</small>@endif
                                    @if (filled($instructor->background))<p>{{ $instructor->background }}</p>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($certificates->isNotEmpty())
                <section class="step-card" aria-labelledby="certificates-title">
                    <h2 id="certificates-title" class="step-subtitle">{{ __('ใบรับรองและเกียรติบัตรของผู้สอน') }}</h2>
                    @include('pages.courses.partials.file-list', ['files' => $certificates, 'rows' => 5, 'label' => __('ใบรับรองและเกียรติบัตรของผู้สอน'), 'withOwner' => $course->instructors->count() > 1])
                </section>
            @endif

            @if ($course->samples->isNotEmpty())
                <section class="step-card" aria-labelledby="samples-title">
                    <h2 id="samples-title" class="step-subtitle">{{ __('ตัวอย่างผลงานและสื่อการสอน') }}</h2>
                    <ul class="sample-list">
                        @foreach ($course->samples as $sample)
                            @php
                                $sampleUrl = $sample->kind === 'video' ? safe_url($sample->video_url) : ($sample->file_path ? media_url($sample->file_path) : null);
                            @endphp
                            @continue(! $sampleUrl)
                            <li>
                                <a href="{{ $sampleUrl }}" target="_blank" rel="noopener">
                                    {{ $sample->title ?: ($sample->filename ?: __('ดูตัวอย่าง')) }}
                                </a>
                                <small class="muted">{{ $sample->kind === 'video' ? __('วิดีโอ') : __('ไฟล์') }}</small>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($menuGroups->isNotEmpty())
                <section class="step-card" aria-labelledby="menu-title">
                    <h2 id="menu-title" class="step-subtitle">{{ __('สิ่งอำนวยความสะดวกในวันเรียน') }}</h2>
                    @include('partials.course-menu')
                </section>
            @endif

            @if (filled($course->venue) || $course->mapUrl())
                <section class="step-card" aria-labelledby="venue-title">
                    <h2 id="venue-title" class="step-subtitle">{{ __('สถานที่เรียน') }}</h2>
                    @if (filled($course->venue))<p>{{ $course->venue }}</p>@endif
                    @if ($course->mapUrl())
                        <a class="btn btn-outline" href="{{ $course->mapUrl() }}" target="_blank" rel="noopener">{{ __('เปิดแผนที่ Google Maps') }}</a>
                    @else
                        <p class="hint">{{ __('จะแจ้งรายละเอียดสถานที่และการเดินทางเมื่อยืนยันรอบเรียน') }}</p>
                    @endif
                </section>
            @endif

            @if ($paidNames)
                <section class="step-card" aria-labelledby="paid-title">
                    <h2 id="paid-title" class="step-subtitle">{{ __('รายชื่อผู้ชำระค่าเรียนแล้ว') }}</h2>
                    <p class="hint">{{ __('แสดงเฉพาะผู้ที่อนุญาตและเจ้าของสวนตรวจสอบการชำระเงินแล้ว') }}</p>
                    <ul class="name-chips">
                        @foreach ($paidNames as $name)
                            <li>{{ $name }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <aside class="course-aside" id="register" aria-labelledby="register-title">
            <div class="summary-card">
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

                @if ($openSessions->isNotEmpty())
                    <h2 id="register-title">{{ __('สมัครเรียน') }}</h2>
                    <form method="post" action="{{ route('courses.register', $course) }}" enctype="multipart/form-data" class="course-form">
                        @csrf
                        @if ($course->offersChoice())
                            {{-- The amount and seats here are shown only; the server takes them from the course. --}}
                            <fieldset class="field" data-pricing>
                                <legend class="field-label">{{ __('มาคนเดียวหรือมาเป็นกลุ่ม') }}</legend>
                                <div class="pricing-list">
                                    @foreach (['single' => $course->offer('single'), 'group' => $course->offer('group')] as $kind => $offer)
                                        <label class="pricing-option">
                                            <input type="radio" name="pricing" value="{{ $kind }}" required
                                                   data-seats="{{ $offer['seats'] }}" data-amount-text="{{ money_text($offer['amount']) }}"
                                                   @checked(old('pricing', 'single') === $kind)>
                                            <span class="pricing-text">
                                                <strong>{{ $kind === 'single' ? __('มาคนเดียว') : __('มาเป็นกลุ่ม :count ท่าน', ['count' => $offer['seats']]) }}</strong>
                                                <small>{{ $kind === 'single' ? __(':amount บาท/ท่าน', ['amount' => money_text($offer['amount'])]) : __('จองที่นั่ง :count ที่ในครั้งเดียว', ['count' => $offer['seats']]) }}</small>
                                            </span>
                                            <b>{{ __(':amount บาท', ['amount' => money_text($offer['amount'])]) }}</b>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="hint" data-pricing-note hidden>{{ __('รอบที่เหลือที่นั่งไม่ถึง :count ที่ เลือกแบบกลุ่มไม่ได้', ['count' => $course->offer('group')['seats']]) }}</p>
                            </fieldset>
                        @elseif ($course->defaultPricing() === 'group')
                            <p class="info-note">{{ __('หลักสูตรนี้รับสมัครเป็นกลุ่ม กลุ่มละ :count ท่าน ราคา :amount บาท/กลุ่ม', ['count' => $course->offer('group')['seats'], 'amount' => money_text($course->offer('group')['amount'])]) }}</p>
                        @endif

                        <fieldset class="field">
                            <legend class="field-label">{{ __('เลือกรอบเรียน') }}</legend>
                            <div class="session-list">
                                @foreach ($course->sessions as $session)
                                    @php $left = $session->seatsLeft(); $open = $left >= $minSeats; @endphp
                                    <label class="session-option">
                                        <input type="radio" name="course_session_id" value="{{ $session->id }}" required data-left="{{ $left }}"
                                               @checked($open && ($preselect === $session->id || ($session->id === $firstOpenId && ! $preselect))) @disabled(! $open)>
                                        <span class="date-tile">
                                            <small>{{ $session->date->translatedFormat('D') }}</small>
                                            <strong>{{ $session->date->format('j') }}</strong>
                                        </span>
                                        <span class="schedule-info">
                                            <strong>{{ display_date($session->date, 'j F') }}</strong>
                                            <small>{{ $session->timeRange() }}</small>
                                        </span>
                                        <span class="status-chip" data-state="{{ $left ? 'open' : 'full' }}">{{ $left ? __('เหลือ :count ที่', ['count' => $left]) : __('เต็มแล้ว') }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        @include('partials.course-contact-fields')

                        @if ($paid)
                            <div class="payment-box">
                                <h3>{{ __('ชำระค่าเรียนและแนบหลักฐาน') }}</h3>
                                <p class="payment-amount"><span data-pay-amount>{{ money_text($startOffer['amount'] ?? 0) }}</span> {{ __('บาท') }}</p>
                                @if ($course->acceptsPayment())
                                    @include('partials.payment-accounts', ['accounts' => $course->offeredPaymentAccounts()])
                                    <div class="field">
                                        <label class="field-label" for="slip">{{ __('แนบสลิปการโอนเงิน') }}</label>
                                        <input class="input input-file" id="slip" name="slip" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                                        <p class="hint">{{ __('JPEG, PNG, WebP หรือ PDF ไม่เกิน 4 MB · เจ้าของสวนจะตรวจสอบเงินเข้าก่อนยืนยันที่นั่ง') }}</p>
                                    </div>
                                    <label class="check">
                                        <input type="checkbox" name="public_name_consent" value="1" @checked(old('public_name_consent'))>
                                        <span>{{ __('ยินยอมให้ประกาศชื่อในรายชื่อผู้ชำระค่าเรียนแล้ว (แสดงชื่อ และย่อนามสกุล)') }}</span>
                                    </label>
                                @else
                                    <p class="hint">{{ __('หลักสูตรนี้ยังไม่เปิดรับชำระเงิน กรุณาติดต่อผู้จัด') }}</p>
                                @endif
                            </div>
                        @endif

                        <label class="check">
                            <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                            <span>{{ __('ยินยอมให้ใช้ข้อมูลติดต่อสำหรับการสมัครและจัดการอบรมครั้งนี้') }}</span>
                        </label>

                        <button class="btn btn-cta summary-submit" type="submit" @disabled($paid && ! $course->acceptsPayment())>{{ __('ส่งคำขอสมัครเรียน') }}</button>
                        <p class="hint">{{ __('การส่งคำขอยังไม่ใช่การยืนยันที่นั่ง ผู้จัดจะติดต่อกลับเพื่อยืนยัน') }}</p>
                    </form>
                @else
                    <h2 id="register-title">{{ __('แจ้งความสนใจเรียน') }}</h2>
                    <p class="hint">
                        {{ $course->sessions->isEmpty() ? __('ยังไม่ประกาศรอบเรียน') : __('รอบเรียนเต็มแล้ว') }}
                        · {{ __('ฝากชื่อไว้ เจ้าของสวนจะติดต่อกลับเมื่อเปิดรอบใหม่ การส่งแบบฟอร์มนี้ไม่ใช่การจองที่นั่ง') }}
                    </p>
                    <form method="post" action="{{ route('courses.interest', $course) }}" class="course-form">
                        @csrf
                        @include('partials.course-contact-fields', ['notePlaceholder' => __('เช่น ช่วงวันที่สะดวก หรือจำนวนผู้สนใจ')])
                        <label class="check">
                            <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                            <span>{{ __('ยินยอมให้เจ้าของสวนใช้ข้อมูลเพื่อติดต่อกลับเรื่องการเปิดรอบเรียน') }}</span>
                        </label>
                        <button class="btn btn-primary summary-submit" type="submit">{{ __('ส่งความสนใจถึงเจ้าของสวน') }}</button>
                    </form>
                @endif
            </div>

            {{-- Like: one per visitor; works as a plain form without JavaScript. --}}
            <section class="summary-card like-card" id="course-like" aria-labelledby="like-title">
                <h2 id="like-title" class="sr-only">{{ __('ถูกใจคอร์สนี้') }}</h2>
                <form method="post" action="{{ route('courses.like', $course) }}" data-like
                      data-text-like="{{ __('ถูกใจคอร์สนี้') }}" data-text-liked="{{ __('ถูกใจแล้ว') }}" data-text-count="{{ __(':count คนถูกใจคอร์สนี้') }}">
                    @csrf
                    <button type="submit" @class(['like-btn', 'is-liked' => $liked]) aria-pressed="{{ $liked ? 'true' : 'false' }}" data-like-button>
                        @include('partials.stat-icon', ['name' => 'heart', 'size' => 22])
                        <span data-like-label>{{ $liked ? __('ถูกใจแล้ว') : __('ถูกใจคอร์สนี้') }}</span>
                    </button>
                    <p class="like-count" data-like-count aria-live="polite">{{ __(':count คนถูกใจคอร์สนี้', ['count' => number_format($course->like_count)]) }}</p>
                </form>
            </section>

            {{-- Course statistics (style B: two groups of rows). --}}
            <section class="summary-card stat-card" aria-labelledby="stats-title">
                <h2 id="stats-title">@include('partials.stat-icon', ['name' => 'chart', 'size' => 20]) {{ __('สถิติคอร์ส') }}</h2>
                <p class="stat-group">{{ __('ความสนใจ') }}</p>
                <ul class="stat-list">
                    <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'eye', 'size' => 18])</span><span>{{ __('ผู้เข้าดู') }}</span><b>{{ number_format($course->view_count) }}<small>{{ __('คน') }}</small></b></li>
                    <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'heart', 'size' => 18])</span><span>{{ __('ถูกใจ') }}</span><b><span data-like-stat>{{ number_format($course->like_count) }}</span><small>{{ __('คน') }}</small></b></li>
                    <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'share', 'size' => 18])</span><span>{{ __('แชร์') }}</span><b><span data-share-count data-text-count=":count">{{ number_format($course->share_count) }}</span><small>{{ __('ครั้ง') }}</small></b></li>
                    <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'user', 'size' => 18])</span><span>{{ __('ผู้สมัคร') }}</span><b>{{ number_format((int) $course->registrants_count) }}<small>{{ __('คน') }}</small></b></li>
                    <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'bell', 'size' => 18])</span><span>{{ __('แจ้งความสนใจ') }}</span><b>{{ number_format($course->interested_count) }}<small>{{ __('คน') }}</small></b></li>
                </ul>
                @if ($documents->isNotEmpty())
                    <p class="stat-group">{{ __('เอกสารรายละเอียดคอร์ส') }}</p>
                    <ul class="stat-list">
                        <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'doc', 'size' => 18])</span><span>{{ __('เปิดดู') }}</span><b>{{ number_format($documentTotals['views']) }}<small>{{ __('ครั้ง') }}</small></b></li>
                        <li><span class="stat-ic">@include('partials.stat-icon', ['name' => 'download', 'size' => 18])</span><span>{{ __('ดาวน์โหลด') }}</span><b>{{ number_format($documentTotals['downloads']) }}<small>{{ __('ครั้ง') }}</small></b></li>
                    </ul>
                @endif
                @include('partials.share-bar', ['type' => 'course', 'model' => $course, 'label' => __('แชร์คอร์สนี้')])
                <p class="stat-foot">{{ __('ผู้สมัครนับเฉพาะคำขอที่ยังไม่ยกเลิก') }}</p>
            </section>
        </aside>
    </div>
@endsection
