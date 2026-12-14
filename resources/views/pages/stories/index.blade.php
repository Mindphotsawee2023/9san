@extends('layouts.site', ['title' => __('เรื่องเล่าจากสวน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">A GARDEN JOURNAL</span>
            <h1>{{ __('เรื่องเล่าจากสวน') }}</h1>
            <p>{{ __('เรื่องราวบางเรื่องอาจเป็นเพียงวันธรรมดา แต่เมื่อได้บันทึกไว้ ก็กลายเป็นความทรงจำที่งดงาม') }}</p>
        </div>
    </section>

    <section class="section" aria-labelledby="journal-title">
        <div class="container-site">
            <div class="section-head section-head-left">
                <span class="kicker" lang="en">GARDEN NOTES</span>
                <h2 id="journal-title">{{ __('สมุดบันทึกของเจ้าของสวน') }}</h2>
                <p>{{ __('บันทึกเล็ก ๆ จากเจ้าของสวน ที่เก็บเรื่องราวไว้ให้ย้อนกลับมาอ่าน') }}</p>
            </div>

            @if ($stories->isEmpty())
                <div class="empty-card story-empty">
                    <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 012-2h13v16H6a2 2 0 00-2 2z"/><path d="M8 7h7M8 11h5"/></svg>
                    <p>{{ __('สมุดบันทึกของสวนกำลังรอเรื่องราวแรกจากเจ้าของสวน') }}</p>
                    <small>{{ __('เมื่อเจ้าของสวนเผยแพร่แล้ว เรื่องราวจะปรากฏที่นี่') }}</small>
                </div>
            @else
                <p class="hint story-count">{{ __(':count เรื่อง', ['count' => $stories->count()]) }}</p>
                <div class="story-grid">
                    @foreach ($stories as $story)
                        <article class="story-card {{ $loop->first ? 'is-latest' : '' }}">
                            <a class="story-card-media" href="{{ route('stories.show', $story) }}" tabindex="-1" aria-hidden="true">
                                @if ($story->image_path)
                                    <img src="{{ media_url($story->image_path) }}" alt="" loading="lazy">
                                @else
                                    <span class="story-art" lang="en">GARDEN NOTES</span>
                                @endif
                            </a>
                            <div class="story-card-body">
                                @if ($story->publish_date)
                                    <time class="story-date" datetime="{{ $story->publish_date->toDateString() }}">{{ display_date($story->publish_date, 'j F') }}</time>
                                @endif
                                <h3><a href="{{ route('stories.show', $story) }}">{{ $story->title }}</a></h3>
                                <p>{{ $story->excerpt() }}</p>
                                <a class="story-more" href="{{ route('stories.show', $story) }}">{{ __('อ่านเรื่องนี้') }} →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
