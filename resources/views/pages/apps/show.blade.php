@extends('layouts.site', ['title' => $app->title.' | '.__('แอปของเรา')])

@section('content')
    <article class="story-reader app-reader">
        <header class="story-reader-head">
            <div class="container-site story-narrow">
                <a class="hero-link" href="{{ route('apps') }}">← {{ __('แอปทั้งหมด') }}</a>
                <h1>{{ $app->title }}</h1>
                @if (filled($app->summary))
                    <p class="story-lead">{{ $app->summary }}</p>
                @endif
                <p class="app-meta">
                    <span>{{ __('ปรับปรุงล่าสุด') }} <time datetime="{{ $app->updated_at->toDateString() }}">{{ display_date($app->updated_at, 'j F') }}</time></span>
                    <span aria-hidden="true">·</span>
                    <span>{{ __('พัฒนาโดย') }} <a href="https://www.facebook.com/profile.php?id=61577989109328" target="_blank" rel="noopener noreferrer" lang="en">PI_Worldwide</a></span>
                </p>
            </div>
        </header>

        <div class="container-site story-narrow story-content" data-protect>
            @php
                $link = safe_url($app->link_url);
                $scope = $app->scopeItems();
                $manual = $app->manualParagraphs();
                $hasPdf = $app->hasManualPdf();
            @endphp

            @if ($link || $hasPdf)
                <div class="app-actions">
                    @if ($link)
                        <a class="btn btn-primary" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('ทดลองใช้ / ดาวน์โหลด') }} ↗</a>
                    @endif
                    @if ($hasPdf)
                        <a class="btn btn-outline" href="#app-pdf-title">{{ __('อ่านคู่มือ (PDF)') }}</a>
                    @endif
                </div>
            @endif

            @if ($app->screenshots)
                <section class="app-section" aria-labelledby="app-shots-title">
                    <h2 id="app-shots-title">{{ __('ผลลัพธ์ของโปรแกรม') }}</h2>
                    <div data-gallery data-text-count="{{ __('ภาพที่ :index จาก :total') }}">
                        <ul class="app-shots">
                            @foreach ($app->screenshots as $shot)
                                @php($label = __('ภาพผลลัพธ์ :title รูปที่ :number', ['title' => $app->title, 'number' => $loop->iteration]))
                                <li class="gallery-item">
                                    {{-- Without JavaScript the link simply opens the full image. --}}
                                    <a class="app-shot" href="{{ media_url($shot) }}" data-photo data-title="{{ $label }}">
                                        <img src="{{ media_url($shot) }}" alt="{{ $label }}" loading="lazy" decoding="async">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @include('partials.lightbox', ['download' => false])
                    </div>
                    <p class="hint">{{ __('กดที่รูปเพื่อดูขนาดใหญ่ และเลื่อนดูรูปอื่นได้') }}</p>
                    <p class="app-copyright">{{ __('© PI_Worldwide สงวนลิขสิทธิ์ ห้ามคัดลอกหรือนำไปใช้โดยไม่ได้รับอนุญาต') }}</p>
                </section>
            @endif

            @if ($scope)
                <section class="app-section" aria-labelledby="app-scope-title">
                    <h2 id="app-scope-title">{{ __('ขอบเขตของแอป') }}</h2>
                    <ul class="app-scope">
                        @foreach ($scope as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($manual)
                <section class="app-section" aria-labelledby="app-manual-title">
                    <h2 id="app-manual-title">{{ __('คู่มือและคำอธิบาย') }}</h2>
                    <div class="story-body">
                        @foreach ($manual as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($hasPdf)
                <section class="app-section" aria-labelledby="app-pdf-title">
                    <h2 id="app-pdf-title">{{ __('คู่มือ (PDF)') }}</h2>
                    <div class="pdf-viewer" data-pdf-viewer data-src="{{ route('apps.manual', $app) }}" data-text-error="{{ __('เปิดคู่มือไม่สำเร็จ กรุณาลองใหม่อีกครั้ง') }}">
                        <p class="pdf-status" data-pdf-status role="status">{{ __('กำลังโหลดคู่มือ…') }}</p>
                        <noscript><p class="pdf-status">{{ __('เปิด JavaScript เพื่ออ่านคู่มือ') }}</p></noscript>
                        <div class="pdf-pages" data-pdf-pages></div>
                    </div>
                    <p class="app-copyright">{{ __('© PI_Worldwide สงวนลิขสิทธิ์ ห้ามคัดลอกหรือนำไปใช้โดยไม่ได้รับอนุญาต') }}</p>
                </section>
            @endif

            @if ($others->isNotEmpty())
                <nav class="app-section app-others" aria-labelledby="app-others-title">
                    <h2 id="app-others-title">{{ __('แอปอื่น ๆ') }}</h2>
                    <ul>
                        @foreach ($others as $other)
                            <li><a href="{{ route('apps.show', $other) }}">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </article>
@endsection
