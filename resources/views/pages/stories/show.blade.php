@extends('layouts.site', ['title' => $story->title.' | '.__('เรื่องเล่าจากสวน')])

@section('content')
    <article class="story-reader">
        <header class="story-reader-head">
            <div class="container-site story-narrow">
                <a class="hero-link" href="{{ route('stories') }}">← {{ __('เรื่องเล่าทั้งหมด') }}</a>
                @if ($story->publish_date)
                    <time class="story-date" datetime="{{ $story->publish_date->toDateString() }}">{{ display_date($story->publish_date) }}</time>
                @endif
                <h1>{{ $story->title }}</h1>
                @if (filled($story->intro))
                    <p class="story-lead">{{ $story->intro }}</p>
                @endif
                <div class="story-engage">
                    <p class="story-stats">
                        @include('partials.stat-icon', ['name' => 'eye'])
                        <span>{{ __(':count ผู้อ่าน', ['count' => number_format($story->view_count)]) }}</span>
                        <span aria-hidden="true">·</span>
                        <span data-like-stat data-text-count="{{ __(':count ถูกใจ') }}">{{ __(':count ถูกใจ', ['count' => number_format($story->like_count)]) }}</span>
                        <span aria-hidden="true">·</span>
                        <span data-share-count data-text-count="{{ __(':count แชร์') }}">{{ __(':count แชร์', ['count' => number_format($story->share_count)]) }}</span>
                    </p>
                    @include('partials.share-bar', ['type' => 'story', 'model' => $story])
                </div>
            </div>
        </header>

        <div class="container-site story-narrow story-content">
            @if ($bodyMissing)
                <p class="info-note" role="note">{{ __('เรื่องนี้ยังมีเฉพาะภาษาไทย') }}</p>
            @endif

            @if ($story->image_path)
                <figure class="story-figure">
                    <img src="{{ media_url($story->image_path) }}" alt="{{ __('ภาพประกอบเรื่อง :title', ['title' => $story->title]) }}">
                </figure>
            @endif

            <div class="story-body">
                @foreach ($story->paragraphs() as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>

            <p class="story-signoff" lang="en">— {{ \App\Support\SiteProfile::name() }} —</p>

            {{-- Like and share at the end of the story; the like form also works without JavaScript. --}}
            <section class="story-like" id="story-like" aria-labelledby="story-like-title">
                <h2 id="story-like-title">{{ __('ชอบเรื่องนี้ไหม') }}</h2>
                <form method="post" action="{{ route('stories.like', $story) }}" class="story-like-form" data-like
                      data-text-like="{{ __('ถูกใจเรื่องนี้') }}" data-text-liked="{{ __('ถูกใจแล้ว') }}" data-text-count="{{ __(':count คนถูกใจเรื่องนี้') }}">
                    @csrf
                    <button type="submit" @class(['like-btn', 'is-liked' => $liked]) aria-pressed="{{ $liked ? 'true' : 'false' }}" data-like-button>
                        @include('partials.stat-icon', ['name' => 'heart', 'size' => 22])
                        <span data-like-label>{{ $liked ? __('ถูกใจแล้ว') : __('ถูกใจเรื่องนี้') }}</span>
                    </button>
                    <p class="like-count" data-like-count aria-live="polite">{{ __(':count คนถูกใจเรื่องนี้', ['count' => number_format($story->like_count)]) }}</p>
                </form>
                @include('partials.share-bar', ['type' => 'story', 'model' => $story, 'label' => __('แชร์เรื่องนี้')])
            </section>

            @if ($newer || $older)
                <nav class="story-pager" aria-label="{{ __('เรื่องอื่น ๆ') }}">
                    @if ($older)
                        <a class="story-pager-link" href="{{ route('stories.show', $older) }}">
                            <small>← {{ __('เรื่องก่อนหน้า') }}</small>
                            <strong>{{ $older->title }}</strong>
                        </a>
                    @endif
                    @if ($newer)
                        <a class="story-pager-link is-next" href="{{ route('stories.show', $newer) }}">
                            <small>{{ __('เรื่องถัดไป') }} →</small>
                            <strong>{{ $newer->title }}</strong>
                        </a>
                    @endif
                </nav>
            @endif
        </div>
    </article>
@endsection
