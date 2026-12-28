@extends('layouts.site', ['title' => $app->title.' | '.__('บริการของเรา')])

@section('content')
    <article class="story-reader app-reader">
        <header class="story-reader-head">
            <div class="container-site story-narrow app-layout-head">
                <a class="hero-link" href="{{ route('apps') }}">← {{ __('บริการทั้งหมด') }}</a>
                <h1>{{ $app->title }}</h1>
                @if ($app->categories->isNotEmpty())
                    <ul class="svc-cats svc-cats-head" aria-label="{{ __('หมวดหมู่') }}">
                        @foreach ($app->categories as $category)
                            <li><a href="{{ route('apps', ['category' => $category->slug]) }}">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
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

        <div class="container-site story-narrow app-layout">
            @php
                $link = safe_url($app->link_url);
                $scope = $app->scopeItems();
                $manual = $app->manualParagraphs();
                $hasPdf = $app->hasManualPdf();
                $versions = $app->versionHistory();
                $latest = $versions[0] ?? null;
            @endphp

            {{-- Stats panel: beside the content on wide screens, above it on smaller ones. --}}
            <aside class="app-side">
                <section class="app-panel app-buy" aria-labelledby="app-price-title">
                    <h2 class="sr-only" id="app-price-title">{{ __('ราคา') }}</h2>
                    <p class="app-buy-price">
                        <small>{{ __('ราคา') }}</small>
                        <strong @class(['is-free' => $app->isFree()])>{{ $app->priceLabel() }}</strong>
                    </p>
                    @if ($app->canBeOrdered())
                        <a class="btn btn-cta app-buy-btn" href="{{ route('apps.order', $app) }}">{{ __('สั่งซื้อ') }}</a>
                        <p class="app-buy-note">{{ __('โอนเงิน แนบสลิป แล้วเราจะติดต่อกลับเพื่อส่งมอบแอป') }}</p>
                    @endif
                </section>

                <section class="app-panel" aria-labelledby="app-stats-title">
                    <h2 class="app-panel-head" id="app-stats-title">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                        {{ __('ข้อมูลและสถิติ') }}
                    </h2>
                    <dl class="app-facts">
                        <div>
                            <dt>{{ __('จำนวนเข้าชม') }}</dt>
                            <dd>{{ number_format($app->view_count) }} {{ __('ครั้ง') }}</dd>
                        </div>
                        @if ($hasPdf)
                            <div>
                                <dt>{{ __('ดาวน์โหลดคู่มือ') }}</dt>
                                <dd>{{ number_format($app->download_count) }} {{ __('ครั้ง') }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>{{ __('เวอร์ชันล่าสุด') }}</dt>
                            <dd>
                                @if ($latest)
                                    <span class="app-version" lang="en">v{{ ltrim($latest['version'], 'vV') }}</span>
                                @else
                                    <span class="app-fact-empty">{{ __('ยังไม่ระบุ') }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>{{ __('อัปเวอร์ชันล่าสุด') }}</dt>
                            <dd>
                                @if ($latest)
                                    <time datetime="{{ $latest['date']->toDateString() }}">{{ display_date($latest['date'], 'j M') }}</time>
                                @else
                                    <span class="app-fact-empty">—</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($versions)
                        <div class="app-history">
                            <h3 id="app-history-title">{{ __('ประวัติเวอร์ชัน') }} <span>({{ __('อัปเดตแล้ว :count ครั้ง', ['count' => number_format(count($versions))]) }})</span></h3>
                            {{-- More than five entries scroll inside the box (height set in resources/js/pages.js). --}}
                            @php($scrolls = count($versions) > 5)
                            <div @class(['app-history-list', 'is-scrollable' => $scrolls]) data-history {!! $scrolls ? 'tabindex="0" role="region" aria-labelledby="app-history-title"' : '' !!}>
                                <ol class="app-timeline">
                                    @foreach ($versions as $entry)
                                        <li>
                                            <span class="app-timeline-head">
                                                <b lang="en">v{{ ltrim($entry['version'], 'vV') }}</b>
                                                <time datetime="{{ $entry['date']->toDateString() }}">{{ display_date($entry['date'], 'j M') }}</time>
                                            </span>
                                            @if ($entry['note'] !== '')
                                                <span class="app-timeline-note">{{ $entry['note'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    @endif
                </section>
            </aside>

            <div class="app-main">
            @if ($link || $hasPdf)
                <div class="app-actions">
                    @if ($link)
                        <a class="btn btn-primary" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('ทดลองใช้ / ดาวน์โหลด') }} ↗</a>
                    @endif
                    @if ($hasPdf)
                        <a class="btn btn-outline" href="#app-pdf-title">{{ __('อ่านคู่มือ (PDF)') }}</a>
                        <a class="btn btn-outline" href="{{ route('apps.manual.download', $app) }}">{{ __('ดาวน์โหลดคู่มือ (PDF)') }}</a>
                    @endif
                </div>
            @endif

            @if ($app->screenshots)
                {{-- Only the screenshots are copy-protected (resources/js/protect.js). --}}
                <section class="app-section" aria-labelledby="app-shots-title" data-protect>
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
                    <p class="app-actions pdf-download">
                        <a class="btn btn-primary" href="{{ route('apps.manual.download', $app) }}">{{ __('ดาวน์โหลดคู่มือ (PDF)') }}</a>
                    </p>
                    <p class="app-copyright">{{ __('© PI_Worldwide สงวนลิขสิทธิ์ ห้ามคัดลอกหรือนำไปใช้โดยไม่ได้รับอนุญาต') }}</p>
                </section>
            @endif

            @if ($others->isNotEmpty())
                <nav class="app-section app-others" aria-labelledby="app-others-title">
                    <h2 id="app-others-title">{{ __('บริการอื่น ๆ') }}</h2>
                    <ul>
                        @foreach ($others as $other)
                            <li><a href="{{ route('apps.show', $other) }}">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            @php($works = $app->workList())
            @if ($works)
                {{-- Last on the page. More than three works scroll inside the box (resources/js/engage.js). --}}
                @php($worksScroll = count($works) > 3)
                <section class="app-section app-works" aria-labelledby="app-works-title" data-works>
                    <h2 id="app-works-title">{{ __('ผลงานที่ทำ') }} <span class="app-works-count">({{ __(':count ผลงาน', ['count' => number_format(count($works))]) }})</span></h2>
                    <div @class(['works-box', 'is-scroll' => $worksScroll]) data-works-box
                         @if ($worksScroll) tabindex="0" role="region" aria-labelledby="app-works-title" @endif>
                        <ul class="works-list">
                            @foreach ($works as $work)
                                <li class="work">
                                    <a class="work-cover" href="{{ $work['url'] }}" target="_blank" rel="noopener noreferrer nofollow" tabindex="-1" aria-hidden="true">
                                        @if ($work['cover'])
                                            <img src="{{ media_url($work['cover']) }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            <span class="work-initial" data-tint="{{ $work['tint'] }}">{{ $work['initial'] }}</span>
                                        @endif
                                    </a>
                                    <span class="work-text">
                                        <h3>{{ $work['title'] }}</h3>
                                        <small>{{ $work['host'] }}</small>
                                    </span>
                                    <a class="btn btn-outline work-open" href="{{ $work['url'] }}" target="_blank" rel="noopener noreferrer nofollow">
                                        {{ __('เปิดดูผลงาน') }} <span aria-hidden="true">↗</span><span class="sr-only">{{ $work['title'] }} ({{ __('เปิดในแท็บใหม่') }})</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($worksScroll)
                        <div class="works-nav" data-works-nav hidden
                             data-text-range="{{ __('ผลงานที่ :from–:to จาก :total') }}">
                            <span data-works-range aria-live="polite">{{ __('ผลงานที่ :from–:to จาก :total', ['from' => 1, 'to' => 3, 'total' => count($works)]) }}</span>
                            <span class="works-nav-buttons">
                                <button type="button" data-works-prev aria-label="{{ __('ผลงานก่อนหน้า') }}" disabled>▲</button>
                                <button type="button" data-works-next aria-label="{{ __('ผลงานถัดไป') }}">▼</button>
                            </span>
                        </div>
                    @endif
                </section>
            @endif
            </div>
        </div>
    </article>
@endsection
