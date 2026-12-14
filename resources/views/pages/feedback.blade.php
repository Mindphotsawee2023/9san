@extends('layouts.site', ['title' => __('ช่วยแนะนำฉัน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">GROW TOGETHER</span>
            <h1>{{ __('ช่วยแนะนำฉัน') }}</h1>
            <p>{{ __('แบ่งปันคำแนะนำเพื่อให้สวนค่อย ๆ เติบโต') }}</p>
        </div>
    </section>

    <div class="container-site feedback-layout">
        <aside class="feedback-intro">
            <p>{{ __('สวนเล็ก ๆ แห่งนี้อยากค่อย ๆ เติบโตจากเสียงของผู้มาเยือน ไม่ว่าคุณจะเคยมาหรือกำลังสนใจ ทุกคำแนะนำช่วยให้เราปรับปรุงได้ดีขึ้น') }}</p>
            <blockquote class="feedback-quote">{{ __('“ข้อเสนอแนะของคุณ คือเมล็ดพันธุ์เล็ก ๆ ที่ทำให้สวนงอกงาม”') }}</blockquote>
            <p class="hint feedback-privacy">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                {{ __('คำตอบส่งถึงเจ้าของสวนโดยตรง ไม่แสดงชื่อหรือความเห็นของคุณบนหน้าเว็บไซต์') }}
            </p>
        </aside>

        <section class="step-card" aria-labelledby="feedback-title">
            @if (session('feedback_sent'))
                <div class="feedback-thanks" role="status" tabindex="-1" id="feedback-thanks">
                    <span class="done-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
                    </span>
                    <h2 id="feedback-title">{{ __('ขอบคุณสำหรับคำแนะนำ') }}</h2>
                    <p>{{ __('เจ้าของสวนได้รับข้อความของคุณแล้ว และจะนำไปปรับปรุงสวนให้ดีขึ้น') }}</p>
                    <div class="invite-actions">
                        <a class="btn btn-primary" href="{{ route('home') }}">{{ __('กลับหน้าแรก') }}</a>
                        <a class="btn btn-outline" href="{{ route('feedback') }}">{{ __('ส่งคำแนะนำอีกครั้ง') }}</a>
                    </div>
                </div>
            @else
                <h2 id="feedback-title" class="step-subtitle">{{ __('เขียนถึงเจ้าของสวน') }}</h2>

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

                <form method="post" action="{{ route('feedback.store') }}" class="feedback-form" data-feedback-form>
                    @csrf

                    <fieldset class="field">
                        <legend class="field-label">{{ __('คุณรู้จักสวนในฐานะใด') }} *</legend>
                        <div class="segmented">
                            @foreach (\App\Models\Feedback::VISIT_LABELS as $value => $label)
                                <label>
                                    <input type="radio" name="visit_status" value="{{ $value }}" required @checked(old('visit_status') === $value)>
                                    {{ __($label) }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="field">
                        <label class="field-label" for="feedback-topic">{{ __('อยากแนะนำเรื่องใด') }} *</label>
                        <select class="input" id="feedback-topic" name="topic" required>
                            <option value="">{{ __('เลือกหัวข้อ') }}</option>
                            @foreach (\App\Models\Feedback::TOPIC_LABELS as $value => $label)
                                <option value="{{ $value }}" @selected(old('topic') === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <fieldset class="field">
                        <legend class="field-label">{{ __('ความประทับใจโดยรวม') }} <span class="muted">({{ __('ไม่บังคับ') }})</span></legend>
                        <div class="rating-row">
                            {{-- Stars run 5→1 in the markup and are flipped with CSS, so "checked ~ label" fills the lower stars. --}}
                            <div class="star-rating" data-rating>
                                <input class="sr-only" type="radio" name="rating" value="" id="rating-none" @checked(blank(old('rating')))>
                                @foreach (\App\Models\Feedback::RATING_LABELS as $value => $label)
                                    <input class="sr-only" type="radio" name="rating" value="{{ $value }}" id="rating-{{ $value }}" @checked((string) old('rating') === (string) $value)>
                                    <label for="rating-{{ $value }}" title="{{ $value }} — {{ __($label) }}" data-label="{{ __($label) }}">
                                        <span class="sr-only">{{ $value }} — {{ __($label) }}</span>
                                        <svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true"><path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/></svg>
                                    </label>
                                @endforeach
                            </div>
                            <span class="rating-text" data-rating-text data-empty="{{ __('ยังไม่ให้คะแนน') }}" aria-hidden="true"></span>
                            <button type="button" class="ticket-remove" data-rating-clear hidden>{{ __('ล้างคะแนน') }}</button>
                        </div>
                        <small class="hint">{{ __('หากยังไม่เคยมา สามารถให้คะแนนจากข้อมูลบนเว็บไซต์ได้') }}</small>
                    </fieldset>

                    <div class="field">
                        <label class="field-label" for="feedback-message">{{ __('คำแนะนำหรือสิ่งที่อยากบอกเจ้าของสวน') }} *</label>
                        <textarea class="input" id="feedback-message" name="message" rows="5" minlength="10" maxlength="1200" required
                                  placeholder="{{ __('เล่าสิ่งที่คุณชอบ สิ่งที่อยากให้ปรับปรุง หรือสิ่งที่อยากเห็นในสวน…') }}" data-counter>{{ old('message') }}</textarea>
                        <small class="hint char-count" data-counter-output aria-live="polite"></small>
                    </div>

                    <div class="field">
                        <label class="field-label" for="feedback-name">{{ __('ชื่อเล่น') }} <span class="muted">({{ __('ไม่บังคับ') }})</span></label>
                        <input class="input" id="feedback-name" name="name" maxlength="55" autocomplete="nickname"
                               value="{{ old('name') }}" placeholder="{{ __('ไม่จำเป็นต้องระบุชื่อจริง') }}">
                    </div>

                    <div class="hp-field" aria-hidden="true">
                        <label for="feedback-website">Website</label>
                        <input id="feedback-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <label class="check">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                        <span>{{ __('ยินยอมให้เจ้าของสวนเก็บข้อความและคะแนนเพื่อใช้ปรับปรุงบริการ โดยไม่เผยแพร่ต่อสาธารณะ') }} *</span>
                    </label>

                    <button class="btn btn-primary feedback-submit" type="submit">{{ __('ส่งคำแนะนำให้เจ้าของสวน') }} →</button>
                </form>
            @endif
        </section>
    </div>
@endsection
