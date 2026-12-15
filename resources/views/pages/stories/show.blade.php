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
