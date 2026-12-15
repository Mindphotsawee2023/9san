@extends('layouts.site', ['title' => __('สั่งซื้อ :title', ['title' => $app->title])])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <a class="hero-link" href="{{ route('apps.show', $app) }}">← {{ $app->title }}</a>
            <h1>{{ __('สั่งซื้อแอป') }}</h1>
            <p>{{ __('โอนเงินตามราคา แนบสลิป แล้วกรอกข้อมูลติดต่อ เราจะตรวจสอบและติดต่อกลับเพื่อส่งมอบแอป') }}</p>
        </div>
    </section>

    <div class="container-site reserve-layout">
        <form id="order-form" class="reserve-main" method="post" action="{{ route('apps.order.store', $app) }}" enctype="multipart/form-data">
            @csrf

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

            {{-- 1. Pay --}}
            <section class="step-card" aria-labelledby="step-pay">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">1</span>
                    <div>
                        <h2 id="step-pay">{{ __('โอนเงินค่าแอป') }}</h2>
                        <p>{{ __('ยอดที่ต้องโอน') }} <strong>{{ $app->priceLabel() }}</strong></p>
                    </div>
                </header>
                @include('partials.payment-accounts', ['accounts' => $accounts])
                <div class="field">
                    <label class="field-label" for="slip">{{ __('แนบสลิปการโอนเงิน') }}</label>
                    <input class="input input-file" id="slip" name="slip" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <p class="hint">{{ __('JPEG, PNG, WebP หรือ PDF ไม่เกิน 4 MB · เห็นได้เฉพาะผู้ดูแลระบบ') }}</p>
                </div>
            </section>

            {{-- 2. Contact --}}
            <section class="step-card" aria-labelledby="step-contact">
                <header class="step-head">
                    <span class="step-no" aria-hidden="true">2</span>
                    <div>
                        <h2 id="step-contact">{{ __('ข้อมูลติดต่อ') }}</h2>
                        <p>{{ __('ใช้ติดต่อกลับและส่งมอบแอปหลังตรวจสลิปแล้ว') }}</p>
                    </div>
                </header>
                <div class="field-grid">
                    <div class="field">
                        <label class="field-label" for="customer_name">{{ __('ชื่อ-นามสกุล') }}</label>
                        <input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required minlength="2" maxlength="80" autocomplete="name">
                    </div>
                    <div class="field">
                        <label class="field-label" for="phone">{{ __('เบอร์โทรศัพท์') }}</label>
                        <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="25" autocomplete="tel" inputmode="tel" placeholder="08x-xxx-xxxx">
                    </div>
                    <div class="field">
                        <label class="field-label" for="email">{{ __('อีเมล') }}</label>
                        <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" placeholder="name@example.com">
                    </div>
                    <div class="field">
                        <label class="field-label" for="line_id">{{ __('LINE ID (ไม่บังคับ)') }}</label>
                        <input class="input" id="line_id" name="line_id" value="{{ old('line_id') }}" maxlength="60" autocomplete="off" placeholder="{{ __('เช่น @yourline') }}">
                    </div>
                </div>
                <div class="field">
                    <label class="field-label" for="note">{{ __('หมายเหตุ (ไม่บังคับ)') }}</label>
                    <textarea class="input" id="note" name="note" rows="3" maxlength="400">{{ old('note') }}</textarea>
                </div>
                {{-- Left empty by people; bots fill it in. --}}
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <label class="check">
                    <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                    <span>{{ __('ยินยอมให้ใช้ข้อมูลและสลิปเพื่อตรวจสอบการชำระเงินและติดต่อกลับ') }}</span>
                </label>
            </section>
        </form>

        <aside class="reserve-summary" aria-labelledby="summary-title">
            <div class="summary-card">
                <h2 id="summary-title">{{ __('สรุปคำสั่งซื้อ') }}</h2>
                @if ($app->cover())
                    <img class="order-cover" src="{{ media_url($app->cover()) }}" alt="" loading="lazy">
                @endif
                <dl>
                    <div><dt>{{ __('แอป') }}</dt><dd>{{ $app->title }}</dd></div>
                    @if ($latest = $app->latestVersion())
                        <div><dt>{{ __('เวอร์ชัน') }}</dt><dd lang="en">v{{ ltrim($latest['version'], 'vV') }}</dd></div>
                    @endif
                </dl>
                <div class="summary-total">
                    <span>{{ __('ราคา') }}</span>
                    <strong>{{ $app->priceLabel() }}</strong>
                </div>
                <button class="btn btn-cta order-submit" type="submit" form="order-form">{{ __('ส่งคำสั่งซื้อ') }}</button>
                <p class="hint">{{ __('ผู้ดูแลจะตรวจสลิป แล้วติดต่อกลับทางเบอร์โทร อีเมล หรือ LINE ที่ให้ไว้') }}</p>
            </div>
        </aside>
    </div>
@endsection
