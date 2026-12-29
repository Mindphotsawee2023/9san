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
                $link = $app->demoUrl();
                $scope = $app->scopeItems();
                $manual = $app->manualParagraphs();
                $hasPdf = $app->hasManualPdf();
                $versions = $app->versionHistory();
                $latest = $versions[0] ?? null;
            @endphp

            {{-- Stats panel: beside the content on wide screens, above it on smaller ones. --}}
            <aside class="app-side">
                <section class="app-panel app-buy" aria-labelledby="app-price-title">
                    @php($priceLabel = $app->isFree() ? __('ราคา') : __('ราคาเริ่มต้น'))
                    <h2 class="sr-only" id="app-price-title">{{ $priceLabel }}</h2>
                    <p class="app-buy-price">
                        <small>{{ $priceLabel }}</small>
                        <strong @class(['is-free' => $app->isFree()])>{{ $app->priceLabel() }}</strong>
                    </p>
                    @if ($app->canBeOrdered())
                        <a class="btn btn-cta app-buy-btn" href="{{ route('apps.order', $app) }}">{{ __('สั่งซื้อ') }}</a>
                        <p class="app-buy-note">{{ __('โอนเงิน แนบสลิป แล้วเราจะติดต่อกลับเพื่อส่งมอบแอป') }}</p>
                    @endif
                    @if ($link)
                        {{-- Goes through our route, which counts the visitor, then opens the demo. --}}
                        <a class="btn btn-primary app-demo-btn" href="{{ route('apps.demo', $app) }}" target="_blank" rel="noopener noreferrer">
                            {{ __('ทดลองระบบ Demo') }} <span aria-hidden="true">↗</span><span class="sr-only">({{ __('เปิดในแท็บใหม่') }})</span>
                        </a>
                    @endif
                </section>

                {{-- Phone and LINE for questions (admin → ข้อมูลติดต่อ, App\Support\ServiceContact). --}}
                @if (\App\Support\ServiceContact::has($contact))
                    <section class="app-panel app-contact" aria-labelledby="app-contact-title">
                        <h2 class="app-panel-head" id="app-contact-title">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z"/></svg>
                            {{ __('ติดต่อสอบถาม') }}
                        </h2>
                        <ul class="contact-list">
                            @if ($contact['tel'] !== '')
                                <li>
                                    <a class="contact-item" href="tel:{{ $contact['tel'] }}">
                                        <span class="contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z"/></svg></span>
                                        <span><small>{{ __('โทรศัพท์') }}</small><strong>{{ $contact['phone'] }}</strong></span>
                                    </a>
                                </li>
                            @endif
                            @if ($contact['lineId'] !== '')
                                <li>
                                    <div class="contact-item">
                                        @include('partials.line-logo')
                                        <span><small>LINE ID</small><strong data-copy-text>{{ $contact['lineId'] }}</strong></span>
                                        @include('partials.copy-button', ['value' => $contact['lineId'], 'class' => 'contact-copy', 'icon' => true, 'label' => __('คัดลอก LINE ID')])
                                    </div>
                                </li>
                            @endif
                            @if ($contact['lineUrl'])
                                <li>
                                    <a class="contact-item" href="{{ $contact['lineUrl'] }}" target="_blank" rel="noopener noreferrer">
                                        @include('partials.line-logo')
                                        <span><small>LINE</small><strong>{{ __('เพิ่มเพื่อน LINE') }}</strong></span>
                                        <span class="sr-only">({{ __('เปิดในแท็บใหม่') }})</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </section>
                @endif

                {{-- Like: one per visitor; works as a plain form without JavaScript. --}}
                <section class="app-panel like-card" id="app-like" aria-labelledby="app-like-title">
                    <h2 id="app-like-title" class="sr-only">{{ __('ถูกใจบริการนี้') }}</h2>
                    <form method="post" action="{{ route('apps.like', $app) }}" data-like
                          data-text-like="{{ __('ถูกใจบริการนี้') }}" data-text-liked="{{ __('ถูกใจแล้ว') }}" data-text-count="{{ __(':count คนถูกใจบริการนี้') }}">
                        @csrf
                        <button type="submit" @class(['like-btn', 'is-liked' => $liked]) aria-pressed="{{ $liked ? 'true' : 'false' }}" data-like-button>
                            @include('partials.stat-icon', ['name' => 'heart', 'size' => 22])
                            <span data-like-label>{{ $liked ? __('ถูกใจแล้ว') : __('ถูกใจบริการนี้') }}</span>
                        </button>
                        <p class="like-count" data-like-count aria-live="polite">{{ __(':count คนถูกใจบริการนี้', ['count' => number_format($app->like_count)]) }}</p>
                    </form>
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
                        @if ($link)
                            <div>
                                <dt>{{ __('ผู้เข้าเล่นระบบ Demo') }}</dt>
                                <dd>{{ number_format($app->demo_count) }} {{ __('คน') }}</dd>
                            </div>
                        @endif
                        @unless ($app->isFree())
                            <div>
                                <dt>{{ __('ผู้ซื้อ') }}</dt>
                                <dd>{{ number_format((int) $app->buyers_count) }} {{ __('คน') }}</dd>
                            </div>
                        @endunless
                        <div>
                            <dt>{{ __('ถูกใจ') }}</dt>
                            <dd><span data-like-stat>{{ number_format($app->like_count) }}</span> {{ __('คน') }}</dd>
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
            @if ($hasPdf)
                <div class="app-actions">
                    <a class="btn btn-outline" href="#app-pdf-title">{{ __('อ่านคู่มือ (PDF)') }}</a>
                    <a class="btn btn-outline" href="{{ route('apps.manual.download', $app) }}">{{ __('ดาวน์โหลดคู่มือ (PDF)') }}</a>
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
                {{-- More than ten items scroll inside the box, ten at a time (resources/js/engage.js). --}}
                @php($scopeScroll = count($scope) > 10)
                <section class="app-section" aria-labelledby="app-scope-title" data-step-list data-step-show="10">
                    <h2 id="app-scope-title">{{ $app->workScopeTitle() }}</h2>
                    <div @class(['app-scope-box', 'is-scroll' => $scopeScroll]) data-step-box
                         @if ($scopeScroll) tabindex="0" role="region" aria-labelledby="app-scope-title" @endif>
                        <ul class="app-scope">
                            @foreach ($scope as $item)
                                <li data-step-item>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($scopeScroll)
                        <div class="works-nav" data-step-nav hidden data-text-range="{{ __('รายการที่ :from–:to จาก :total') }}">
                            <span data-step-range aria-live="polite">{{ __('รายการที่ :from–:to จาก :total', ['from' => 1, 'to' => 10, 'total' => count($scope)]) }}</span>
                            <span class="works-nav-buttons">
                                <button type="button" data-step-prev aria-label="{{ __('รายการก่อนหน้า') }}" disabled>▲</button>
                                <button type="button" data-step-next aria-label="{{ __('รายการถัดไป') }}">▼</button>
                            </span>
                        </div>
                    @endif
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

            @php($works = $app->workList())
            @if ($works)
                {{-- More than three works scroll inside the box, three at a time (resources/js/engage.js). --}}
                @php($worksScroll = count($works) > 3)
                <section class="app-section app-works" aria-labelledby="app-works-title" data-step-list data-step-show="3">
                    <h2 id="app-works-title">{{ __('ผลงานที่ทำ') }} <span class="app-works-count">({{ __(':count ผลงาน', ['count' => number_format(count($works))]) }})</span></h2>
                    <div @class(['works-box', 'is-scroll' => $worksScroll]) data-step-box
                         @if ($worksScroll) tabindex="0" role="region" aria-labelledby="app-works-title" @endif>
                        <ul class="works-list">
                            @foreach ($works as $work)
                                <li class="work" data-step-item>
                                    <a class="work-cover" href="{{ $work['url'] }}" target="_blank" rel="noopener noreferrer nofollow" tabindex="-1" aria-hidden="true">
                                        @if ($work['cover'])
                                            <img src="{{ media_url($work['cover']) }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            <span class="work-initial" data-tint="{{ $work['tint'] }}">{{ $work['initial'] }}</span>
                                        @endif
                                    </a>
                                    <div class="work-text">
                                        <h3 title="{{ $work['title'] }}">
                                            <span class="work-name">{{ $work['name'] }}</span>
                                            @if ($work['sub'] !== '')
                                                <span class="work-sub">{{ $work['sub'] }}</span>
                                            @endif
                                        </h3>
                                        <small class="work-host">{{ $work['host'] }}</small>
                                    </div>
                                    <a class="btn btn-outline work-open" href="{{ $work['url'] }}" target="_blank" rel="noopener noreferrer nofollow">
                                        {{ __('เปิดดูผลงาน') }} <span aria-hidden="true">↗</span><span class="sr-only">{{ $work['title'] }} ({{ __('เปิดในแท็บใหม่') }})</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($worksScroll)
                        <div class="works-nav" data-step-nav hidden
                             data-text-range="{{ __('ผลงานที่ :from–:to จาก :total') }}">
                            <span data-step-range aria-live="polite">{{ __('ผลงานที่ :from–:to จาก :total', ['from' => 1, 'to' => 3, 'total' => count($works)]) }}</span>
                            <span class="works-nav-buttons">
                                <button type="button" data-step-prev aria-label="{{ __('ผลงานก่อนหน้า') }}" disabled>▲</button>
                                <button type="button" data-step-next aria-label="{{ __('ผลงานถัดไป') }}">▼</button>
                            </span>
                        </div>
                    @endif
                </section>
            @endif

            @if ($others->isNotEmpty())
                {{-- Last on the page. --}}
                <nav class="app-section app-others" aria-labelledby="app-others-title">
                    <h2 id="app-others-title">{{ __('บริการอื่น ๆ') }}</h2>
                    <ul>
                        @foreach ($others as $other)
                            <li><a href="{{ route('apps.show', $other) }}">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            </div>
        </div>
    </article>
@endsection
