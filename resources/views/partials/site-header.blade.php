@php
    $links = [
        'home' => 'หน้าแรก',
        'gallery' => 'บริเวณสวน',
        'stories' => 'เรื่องเล่าจากสวน',
        'courses' => 'คอร์สเรียนในสวน',
        'contact' => 'ที่ตั้งสวน',
        'feedback' => 'ช่วยแนะนำฉัน',
        'apps' => 'บริการของเรา',
    ];
@endphp
<header class="site-header">
    <div class="container-site site-header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ __('กลับไปหน้าแรก') }} {{ \App\Support\SiteProfile::name() }}">
            <img src="{{ \App\Support\SiteProfile::logoUrl() }}" alt="" width="52" height="52">
            <span class="brand-name">{{ \App\Support\SiteProfile::name() }}@if (filled(\App\Support\SiteProfile::tagline()))<small>{{ \App\Support\SiteProfile::tagline() }}</small>@endif</span>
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
                    {{-- "หน้าแรก" opens the home page at the owner's letter (see initWelcomeJump). --}}
                    <a href="{{ route($route) }}{{ $route === 'home' ? '#welcome' : '' }}" @if ($route === 'home') data-nav-welcome @endif @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
            <div class="nav-actions">
                <a class="btn btn-cta" href="{{ route('reserve') }}"><span class="cta-long">{{ __('จองพื้นที่นั่งทำงาน') }}</span><span class="cta-short">{{ __('จองพื้นที่') }}</span></a>
                @php($siteLocales = \App\Support\SiteProfile::locales())
                @if (count($siteLocales) > 1)
                    {{-- A <details> list works without JavaScript; resources/js/app.js closes it on Esc / outside click. --}}
                    <details class="lang-menu" data-lang-menu>
                        <summary aria-label="{{ __('เลือกภาษา') }}">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg>
                            <span>{{ $siteLocales[app()->getLocale()] ?? 'TH' }}</span>
                            <svg class="lang-menu-caret" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <ul>
                            @foreach ($siteLocales as $code => $label)
                                <li>
                                    <a href="{{ request()->url() }}?lang={{ $code }}" hreflang="{{ $code === 'zh' ? 'zh-CN' : $code }}"
                                       lang="{{ $code === 'zh' ? 'zh-CN' : $code }}"
                                       @if (app()->getLocale() === $code) aria-current="true" @endif>
                                        <span>{{ \App\Support\SiteProfile::LOCALE_NAMES[$code] }}</span>
                                        <small>{{ $label }}</small>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </div>
        </div>
    </div>
</header>
