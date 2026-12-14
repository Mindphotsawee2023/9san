@php
    $links = [
        'home' => 'หน้าแรก',
        'gallery' => 'บริเวณสวน',
        'stories' => 'เรื่องเล่าจากสวน',
        'courses' => 'คอร์สเรียนในสวน',
        'contact' => 'ที่ตั้งสวน',
        'feedback' => 'ช่วยแนะนำฉัน',
        'apps' => 'แอปของเรา',
    ];
@endphp
<header class="site-header">
    <div class="container-site site-header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ __('กลับไปหน้าแรก') }} Moments along the way">
            <img src="{{ asset('images/logo.webp') }}" alt="" width="52" height="52">
            <span class="brand-name">Moments along the way<small>GARDEN &amp; SLOW LIVING</small></span>
        </a>

        <button class="menu-toggle" type="button" data-menu-toggle aria-controls="site-nav" aria-expanded="false"
                aria-label="{{ __('เปิดเมนูเว็บไซต์') }}"
                data-label-open="{{ __('เปิดเมนูเว็บไซต์') }}" data-label-close="{{ __('ปิดเมนูเว็บไซต์') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            {{ __('เมนู') }}
        </button>

        <div class="nav-panel" id="site-nav" data-open="false">
            <nav class="nav-links" aria-label="{{ __('เมนูหลัก') }}">
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
            <div class="nav-actions">
                <a class="btn btn-cta" href="{{ route('reserve') }}"><span class="cta-long">{{ __('จองพื้นที่นั่งทำงาน') }}</span><span class="cta-short">{{ __('จองพื้นที่') }}</span></a>
                <div class="lang-switch" role="group" aria-label="{{ __('เลือกภาษา') }}">
                    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                        <a href="{{ request()->url() }}?lang={{ $code }}" hreflang="{{ $code === 'zh' ? 'zh-CN' : $code }}"
                           lang="{{ $code === 'zh' ? 'zh-CN' : $code }}"
                           @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</header>
