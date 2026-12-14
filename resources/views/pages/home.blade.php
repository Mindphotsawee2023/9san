@extends('layouts.site')

@section('content')
    <section class="hero" aria-labelledby="hero-title">
        <picture>
            <source media="(min-width: 861px)" srcset="{{ asset('images/moments-tarva-panorama.webp') }}" width="2172" height="724">
            <img src="{{ asset('images/moments-header-mobile.webp') }}" width="900" height="678"
                 alt="{{ __('ศาลาไม้กลางสวน Tarva and Tavee') }}" fetchpriority="high">
        </picture>
        <div class="hero-bar">
            <div class="hero-copy">
                <span class="hero-kicker" lang="en">WORK · REST · RECONNECT</span>
                <h1 id="hero-title">{{ __('พื้นที่พักใจกลางสวน สำหรับทำงาน อ่านหนังสือ และเรียนรู้') }}</h1>
            </div>
            <div class="hero-actions">
                <a class="btn btn-gold" href="{{ route('reserve') }}">{{ localized($welcome['reserve_label'] ?? null) }}</a>
                <a class="btn btn-ghost-light" href="{{ route('gallery') }}">{{ localized($welcome['gallery_label'] ?? null) }}</a>
            </div>
            @if ($stats)
                <div class="hero-stats">
                    <dl>
                        {{-- Label first for screen readers; CSS shows the number above it. --}}
                        <div>
                            <dt>{{ __('ผู้เข้าชมเว็บไซต์') }}</dt>
                            <dd data-count-to="{{ $stats['visitors'] }}">{{ number_format($stats['visitors']) }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('ผู้จองพื้นที่') }}</dt>
                            <dd data-count-to="{{ $stats['bookings'] }}">{{ number_format($stats['bookings']) }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('ผู้เรียนคอร์ส') }}</dt>
                            <dd data-count-to="{{ $stats['learners'] }}">{{ number_format($stats['learners']) }}</dd>
                        </div>
                    </dl>
                    @if ($stats['today'] > 0)
                        <p class="hero-stats-today">
                            <span class="hero-stats-dot" aria-hidden="true"></span>
                            {{ __('วันนี้มีผู้เข้าชม :count คน', ['count' => number_format($stats['today'])]) }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if ($welcome)
        <section class="section" aria-labelledby="welcome-title">
            <div class="container-site welcome-grid">
                <figure class="welcome-figure">
                    <img src="{{ media_url(($welcome['image'] ?? null) ?: 'images/tava-garden-real.webp') }}" width="1477" height="1108"
                         alt="{{ localized($welcome['caption'] ?? null) }}" loading="lazy">
                    <figcaption>{{ localized($welcome['caption'] ?? null) }}</figcaption>
                </figure>
                <div class="welcome-copy">
                    <span class="chip">{{ __('สารจากเจ้าของสวน') }}</span>
                    <h2 id="welcome-title">{{ localized($welcome['heading'] ?? null) }}</h2>
                    <div class="welcome-body">
                        @foreach (preg_split('/\n\s*\n/', localized($welcome['body'] ?? null)) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                    <p class="signature" lang="en">{{ $welcome['signature'] ?? '' }}<small>{{ localized($welcome['role'] ?? null) }}</small></p>
                </div>
            </div>
        </section>
    @endif

    @if ($purposeItems->isNotEmpty())
        <section class="section" style="padding-top: 0" aria-labelledby="purpose-title">
            <div class="container-site">
                <div class="section-head">
                    <span class="kicker" lang="en">WORK. REST. RECONNECT.</span>
                    <h2 id="purpose-title">{{ localized($purpose['heading'] ?? null) }}</h2>
                    <p>{{ localized($purpose['intro'] ?? null) }}</p>
                </div>
                <div class="purpose-grid">
                    @foreach ($purposeItems as $item)
                        <article class="purpose-card">
                            <span class="purpose-number" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $item->title }}</h3>
                            <p>{{ $item->description }}</p>
                        </article>
                    @endforeach
                </div>
                @if (filled(localized($purpose['closing'] ?? null)))
                    <p class="purpose-closing">{{ localized($purpose['closing']) }}</p>
                @endif
            </div>
        </section>
    @endif

    <section class="section invite" aria-labelledby="invite-title">
        <div class="container-site invite-inner">
            <h2 id="invite-title">{{ localized($welcome['invite_title'] ?? null) }}</h2>
            <p>{{ localized($welcome['invite_body'] ?? null) }}</p>
            <div class="invite-actions">
                <a class="btn btn-primary" href="{{ route('reserve') }}">{{ localized($welcome['reserve_label'] ?? null) }}</a>
                <a class="btn btn-outline" href="{{ route('gallery') }}">{{ localized($welcome['gallery_label'] ?? null) }}</a>
            </div>
        </div>
    </section>
@endsection
