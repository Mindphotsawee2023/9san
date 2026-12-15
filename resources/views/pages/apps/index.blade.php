@extends('layouts.site', ['title' => __('แอปของเรา')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">OUR APPS</span>
            <h1>{{ __('แอปของเรา') }}</h1>
            <p>{{ __('โปรแกรมที่เราพัฒนาขึ้น พร้อมตัวอย่างผลลัพธ์ ขอบเขตของงาน และคู่มือการใช้งาน') }}</p>
        </div>
    </section>

    <section class="section" aria-labelledby="apps-title">
        <div class="container-site">
            <h2 id="apps-title" class="sr-only">{{ __('รายการแอป') }}</h2>

            @if ($apps->isEmpty())
                <div class="empty-card story-empty">
                    <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    <p>{{ __('ยังไม่มีแอปที่เปิดให้ชม') }}</p>
                    <small>{{ __('เมื่อเพิ่มแอปแล้ว จะปรากฏที่นี่') }}</small>
                </div>
            @else
                <div class="story-grid app-grid">
                    @foreach ($apps as $app)
                        <article class="story-card">
                            <a class="story-card-media" href="{{ route('apps.show', $app) }}" tabindex="-1" aria-hidden="true">
                                @if ($app->cover())
                                    <img src="{{ media_url($app->cover()) }}" alt="" loading="lazy">
                                @else
                                    <span class="story-art" lang="en">OUR APPS</span>
                                @endif
                            </a>
                            <div class="story-card-body">
                                <time class="story-date" datetime="{{ $app->updated_at->toDateString() }}">{{ __('ปรับปรุงล่าสุด') }} {{ display_date($app->updated_at, 'j M') }}</time>
                                <h3><a href="{{ route('apps.show', $app) }}">{{ $app->title }}</a></h3>
                                @if (filled($app->summary))
                                    <p>{{ $app->summary }}</p>
                                @endif
                                <div class="app-card-foot">
                                    <span @class(['app-price', 'is-free' => $app->isFree()])>{{ $app->priceLabel() }}</span>
                                    <a class="story-more" href="{{ route('apps.show', $app) }}">{{ __('ดูรายละเอียด') }} →</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
