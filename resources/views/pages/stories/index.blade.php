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
            <div class="story-head">
                <div class="section-head">
                    <span class="kicker" lang="en">GARDEN NOTES</span>
                    <h2 id="journal-title">{{ __('สมุดบันทึกของเจ้าของสวน') }}</h2>
                    <p>{{ __('บันทึกเล็ก ๆ จากเจ้าของสวน ที่เก็บเรื่องราวไว้ให้ย้อนกลับมาอ่าน') }}</p>
                </div>
                @if ($hasStories)
                    <span class="chip story-count" data-story-count aria-live="polite">{{ $countLabel }}</span>
                @endif
            </div>

            @if ($hasStories)
                {{-- Results follow the typing (initStories); without JavaScript, Enter searches. --}}
                <form class="story-search" role="search" method="get" action="{{ route('stories') }}" data-story-search>
                    <label class="sr-only" for="story-q">{{ __('ค้นหาเรื่อง') }}</label>
                    <div class="lookup-box">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <input id="story-q" name="q" type="search" value="{{ $query }}" maxlength="60" autocomplete="off" enterkeyhint="search"
                               placeholder="{{ __('ค้นหาเรื่องจากชื่อเรื่องหรือเนื้อหา') }}" data-story-input>
                        <button class="story-search-clear" type="button" data-story-clear aria-label="{{ __('ล้างคำค้น') }}" @if ($query === '') hidden @endif>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>
                </form>
            @endif

            <div class="story-results" data-story-results>
                @include('pages.stories.results')
            </div>
        </div>
    </section>
@endsection
