@php
    $toneFonts = [
        'b' => 'https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600&family=Sarabun:wght@400;600;700&display=swap',
        'c' => 'https://fonts.googleapis.com/css2?family=Anuphan:wght@400;600;700&display=swap',
    ];
    $htmlLang = app()->getLocale() === 'zh' ? 'zh-CN' : app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $htmlLang }}" data-tone="a" data-mode="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#3a2419">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ \App\Support\SiteProfile::name() }}</title>
    <meta name="description" content="{{ $description ?? \App\Support\SiteProfile::name().' · '.__('บ้านสวนสำหรับพักใจและจองพื้นที่') }}">
    <link rel="icon" href="{{ \App\Support\SiteProfile::hasCustomLogo() ? \App\Support\SiteProfile::logoUrl() : asset('images/site-icon.png') }}">
    @foreach (\App\Support\SiteProfile::locales() as $code => $label)
        <link rel="alternate" hreflang="{{ $code === 'zh' ? 'zh-CN' : $code }}" href="{{ request()->url() }}?lang={{ $code }}">
    @endforeach
    <script>
        // Apply the saved display choice before the page paints.
        window.MomentsToneFonts = @json($toneFonts);
        (function () {
            var d = document.documentElement, tone = 'a', mode = 'light';
            try {
                tone = localStorage.getItem('moments.tone') || 'a';
                mode = localStorage.getItem('moments.mode') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (e) {}
            if (!/^[abc]$/.test(tone)) tone = 'a';
            if (mode !== 'dark') mode = 'light';
            d.dataset.tone = tone;
            d.dataset.mode = mode;
            var href = window.MomentsToneFonts[tone];
            if (href) document.write('<link rel="stylesheet" data-tone-font="' + tone + '" href="' + href + '">');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Mitr:wght@400;500&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main">{{ __('ข้ามไปเนื้อหาหลัก') }}</a>

    @include('partials.site-header')

    <main id="main">
        @yield('content')
    </main>

    @include('partials.site-footer')
    @include('partials.theme-fab')
</body>
</html>
