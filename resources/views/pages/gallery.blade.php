@extends('layouts.site', ['title' => __('บริเวณสวน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">SEE THE GARDEN</span>
            <h1>{{ __('บริเวณสวน') }}</h1>
            <p>{{ __('ภาพจริงและบรรยากาศของพื้นที่สวน') }}</p>
        </div>
    </section>

    <section class="section gallery-section" aria-labelledby="gallery-title">
        <div class="container-site">
            <div class="section-head section-head-left">
                <span class="kicker" lang="en">SEE THE REAL PLACE</span>
                <h2 id="gallery-title">{{ __('รู้จักพื้นที่สวนผ่านภาพจริง') }}</h2>
                <p>{{ __('ภาพจากเจ้าของสวน กดที่ภาพเพื่อดูขนาดใหญ่และบันทึกภาพได้') }}</p>
            </div>

            @if ($photos->isEmpty())
                <div class="empty-card">{{ __('ยังไม่มีรูปภาพของสวนในขณะนี้') }}</div>
            @else
                <div data-gallery
                     data-text-count="{{ __('ภาพที่ :index จาก :total') }}">
                    @if ($filters->count() > 1)
                        <div class="gallery-filters" role="group" aria-label="{{ __('เลือกบริเวณ') }}">
                            <button type="button" class="filter-chip" data-filter="all" aria-pressed="true">
                                {{ __('ทุกบริเวณ') }} <span class="filter-count">{{ $photos->count() }}</span>
                            </button>
                            @foreach ($filters as $filter)
                                <button type="button" class="filter-chip" data-filter="{{ $filter['key'] }}" aria-pressed="false">
                                    {{ $filter['label'] }}
                                    <span class="filter-count">{{ $photos->filter(fn ($p) => $p->groupKey() === $filter['key'])->count() }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <ul class="gallery-grid" data-gallery-grid>
                        @foreach ($photos as $photo)
                            @php
                                $title = $photo->title ?: ($photo->area?->name ?? __('บริเวณสวน'));
                                $url = media_url($photo->path);
                            @endphp
                            <li class="gallery-item {{ $loop->first ? 'is-featured' : '' }}" data-group="{{ $photo->groupKey() }}">
                                {{-- Without JavaScript the link simply opens the full image. --}}
                                <a class="gallery-photo" href="{{ $url }}" data-photo
                                   data-title="{{ $title }}" data-caption="{{ $photo->caption }}">
                                    <img src="{{ $url }}" alt="{{ $title }}" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async">
                                    <span class="gallery-caption">
                                        <strong>{{ $title }}</strong>
                                        @if (filled($photo->caption))
                                            <small>{{ $photo->caption }}</small>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    @include('partials.lightbox')
                </div>
            @endif
        </div>
    </section>

    <section class="section invite">
        <div class="container-site invite-inner">
            <h2>{{ __('ชอบมุมไหน มานั่งจริงได้') }}</h2>
            <p>{{ __('เลือกพื้นที่และช่วงเวลาที่เหมาะกับคุณ เปิดรับเฉพาะการจองล่วงหน้า') }}</p>
            <div class="invite-actions">
                <a class="btn btn-cta" href="{{ route('reserve') }}">{{ __('จองพื้นที่นั่งทำงาน') }}</a>
                <a class="btn btn-outline" href="{{ route('contact') }}">{{ __('ดูที่ตั้งสวน') }}</a>
            </div>
        </div>
    </section>
@endsection
