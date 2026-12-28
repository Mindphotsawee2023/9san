{{-- The cards and page links of the stories page; also sent alone to the search box. --}}
@if ($stories->isEmpty() && $query !== '')
    <div class="empty-card story-empty">
        <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <p>{{ __('ไม่พบเรื่องที่ตรงกับ “:query”', ['query' => $query]) }}</p>
        <small>{{ __('ลองใช้คำที่สั้นลง หรือคำอื่นที่อยู่ในเรื่อง') }}</small>
        <a class="btn btn-outline" href="{{ route('stories') }}" data-story-reset>{{ __('ดูเรื่องทั้งหมด') }}</a>
    </div>
@elseif ($stories->isEmpty())
    <div class="empty-card story-empty">
        <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 012-2h13v16H6a2 2 0 00-2 2z"/><path d="M8 7h7M8 11h5"/></svg>
        <p>{{ __('สมุดบันทึกของสวนกำลังรอเรื่องราวแรกจากเจ้าของสวน') }}</p>
        <small>{{ __('เมื่อเจ้าของสวนเผยแพร่แล้ว เรื่องราวจะปรากฏที่นี่') }}</small>
    </div>
@else
    <div class="story-grid journal-grid" style="--story-cols: {{ $perRow }}">
        @foreach ($stories as $story)
            <article class="story-card">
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
                    <h3 class="card-title" title="{{ $story->title }}"><a href="{{ route('stories.show', $story) }}">{{ $story->title }}</a></h3>
                    <p>{{ $story->excerpt() }}</p>
                    {{-- Pinned to the bottom of the card, so every card in a row lines up. --}}
                    <div class="card-foot">
                        <a class="story-more" href="{{ route('stories.show', $story) }}">{{ __('อ่านเรื่องนี้') }} →</a>
                        <div class="card-stats-line">
                            <p class="card-stats">
                                <span>@include('partials.stat-icon', ['name' => 'eye'])<b>{{ number_format($story->view_count) }}</b> {{ __('ผู้อ่าน') }}</span>
                                <span>@include('partials.stat-icon', ['name' => 'heart'])<b>{{ number_format($story->like_count) }}</b> {{ __('ถูกใจ') }}</span>
                                <span>@include('partials.stat-icon', ['name' => 'share'])<b data-card-share>{{ number_format($story->share_count) }}</b> {{ __('แชร์') }}</span>
                            </p>
                            @include('partials.card-copy', ['type' => 'story', 'model' => $story])
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    @if ($stories->hasPages())
        @php
            // First, last and the pages next to the current one; gaps become "…".
            $current = $stories->currentPage();
            $last = $stories->lastPage();
            $shown = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
        @endphp
        <nav class="story-pages" aria-label="{{ __('เลือกหน้า') }}">
            @if ($stories->onFirstPage())
                <span class="story-page is-edge" aria-hidden="true">‹</span>
            @else
                <a class="story-page is-edge" href="{{ $stories->previousPageUrl() }}" rel="prev" data-story-page aria-label="{{ __('หน้าก่อนหน้า') }}">‹</a>
            @endif
            @foreach ($shown as $i => $n)
                @if ($i > 0 && $n - $shown[$i - 1] > 1)
                    <span class="story-page is-gap" aria-hidden="true">…</span>
                @endif
                @if ($n === $current)
                    <span class="story-page is-current" aria-current="page">{{ $n }}</span>
                @else
                    <a class="story-page" href="{{ $stories->url($n) }}" data-story-page aria-label="{{ __('หน้า :page', ['page' => $n]) }}">{{ $n }}</a>
                @endif
            @endforeach
            @if ($stories->hasMorePages())
                <a class="story-page is-edge" href="{{ $stories->nextPageUrl() }}" rel="next" data-story-page aria-label="{{ __('หน้าถัดไป') }}">›</a>
            @else
                <span class="story-page is-edge" aria-hidden="true">›</span>
            @endif
        </nav>
        <p class="story-page-note">{{ __('หน้า :page จาก :pages', ['page' => $current, 'pages' => $last]) }}</p>
    @endif
@endif
