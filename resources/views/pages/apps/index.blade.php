@extends('layouts.site', ['title' => $current ? $current->name.' | '.__('บริการของเรา') : __('บริการของเรา')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">OUR SERVICES</span>
            <h1>{{ __('บริการของเรา') }}</h1>
            <p>{{ __('เทมเพลตเว็บ แอป และโปรแกรมที่เราพัฒนาขึ้น พร้อมตัวอย่างผลงาน ขอบเขตของงาน และคู่มือการใช้งาน') }}</p>
        </div>
    </section>

    <section class="section" aria-labelledby="apps-title">
        <div class="container-site">
            <h2 id="apps-title" class="sr-only">{{ __('รายการบริการ') }}</h2>

            @if ($categories->isNotEmpty())
                {{-- Plain links: each category has its own address, so it can be shared. --}}
                <nav class="svc-filter" aria-label="{{ __('กรองตามหมวดหมู่') }}">
                    <a @class(['svc-chip', 'is-on' => ! $current]) href="{{ route('apps') }}" @if (! $current) aria-current="page" @endif>
                        {{ __('ทั้งหมด') }} <small>{{ number_format($total) }}</small>
                    </a>
                    @foreach ($categories as $category)
                        <a @class(['svc-chip', 'is-on' => $current?->is($category)]) href="{{ route('apps', ['category' => $category->slug]) }}" @if ($current?->is($category)) aria-current="page" @endif>
                            {{ $category->name }} <small>{{ number_format($category->items_count) }}</small>
                        </a>
                    @endforeach
                </nav>
            @endif

            @if ($apps->isEmpty())
                <div class="empty-card story-empty">
                    <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    <p>{{ __('ยังไม่มีบริการที่เปิดให้ชม') }}</p>
                    <small>{{ __('เมื่อเพิ่มบริการแล้ว จะปรากฏที่นี่') }}</small>
                </div>
            @else
                <div class="story-grid app-grid">
                    @foreach ($apps as $app)
                        <article class="story-card">
                            <a class="story-card-media" href="{{ route('apps.show', $app) }}" tabindex="-1" aria-hidden="true">
                                @if ($app->cover())
                                    <img src="{{ media_url($app->cover()) }}" alt="" loading="lazy">
                                @else
                                    <span class="story-art" lang="en">OUR SERVICES</span>
                                @endif
                            </a>
                            <div class="story-card-body">
                                @if ($app->categories->isNotEmpty())
                                    <ul class="svc-cats" aria-label="{{ __('หมวดหมู่') }}">
                                        @foreach ($app->categories as $category)
                                            <li>{{ $category->name }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <time class="story-date" datetime="{{ $app->updated_at->toDateString() }}">{{ __('ปรับปรุงล่าสุด') }} {{ display_date($app->updated_at, 'j M') }}</time>
                                <h3><a href="{{ route('apps.show', $app) }}">{{ $app->title }}</a></h3>
                                @if (filled($app->summary))
                                    <p>{{ $app->summary }}</p>
                                @endif
                                <p class="card-stats app-card-stats">
                                    <span>@include('partials.stat-icon', ['name' => 'eye'])<b>{{ number_format($app->view_count) }}</b> {{ __('ผู้เข้าดู') }}</span>
                                    @unless ($app->isFree())
                                        <span>@include('partials.stat-icon', ['name' => 'cart'])<b>{{ number_format((int) $app->buyers_count) }}</b> {{ __('ผู้ซื้อ') }}</span>
                                    @endunless
                                    <span>@include('partials.stat-icon', ['name' => 'heart'])<b>{{ number_format($app->like_count) }}</b> {{ __('ถูกใจ') }}</span>
                                </p>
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
