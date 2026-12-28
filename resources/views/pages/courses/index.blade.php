@extends('layouts.site', ['title' => __('คอร์สเรียนในสวน')])

@section('content')
    <section class="page-hero">
        <div class="container-site page-hero-inner">
            <span class="kicker" lang="en">OUR COURSES</span>
            <h1>{{ __('คอร์สเรียนในสวน') }}</h1>
            <p>{{ __('เรียนรู้ในกลุ่มเล็ก ท่ามกลางธรรมชาติ กำหนดหลักสูตรและวันสอนโดยเจ้าของสวน') }}</p>
            <a class="hero-link" href="{{ route('lookup') }}">{{ __('สมัครไว้แล้ว? ดูการจองของฉัน / ลืมรหัส') }} →</a>
        </div>
    </section>

    <section class="section" aria-labelledby="catalog-title">
        <div class="container-site">
            <div class="section-head section-head-left">
                <h2 id="catalog-title">{{ __('หลักสูตรที่เปิดสอน') }}</h2>
                <p>{{ __('หากยังไม่ประกาศวันเรียน สามารถแจ้งความสนใจไว้ได้ในหน้ารายละเอียดหลักสูตร') }}</p>
            </div>

            @if ($courses->isEmpty())
                <div class="empty-card">{{ __('ยังไม่มีหลักสูตรที่เปิดสอนในขณะนี้') }}</div>
            @else
                <div class="course-grid">
                    @foreach ($courses as $course)
                        @php $next = $course->sessions->first(); @endphp
                        <article class="course-card">
                            <a @class(['course-card-media', 'is-whole' => $course->image_path && $course->isImageWhole()]) href="{{ route('courses.show', $course) }}" tabindex="-1" aria-hidden="true">
                                @if ($course->image_path)
                                    @include('pages.courses.partials.cover', ['course' => $course, 'alt' => ''])
                                @endif
                                @include('partials.course-badge', ['course' => $course])
                            </a>
                            <div class="course-card-body">
                                <h3 class="card-title" title="{{ $course->title }}"><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></h3>
                                @if (filled($course->audience))
                                    <p class="muted">{{ __('เหมาะสำหรับ') }}: {{ $course->audience }}</p>
                                @endif
                                <ul class="course-meta">
                                    <li>{{ __(':hours ชั่วโมง', ['hours' => rtrim(rtrim(number_format((float) $course->hours, 1), '0'), '.')]) }}</li>
                                    @if ($course->capacity)
                                        <li>{{ __('รับ :count ท่าน/รอบ', ['count' => $course->capacity]) }}</li>
                                    @endif
                                    @if ($course->isFree())
                                        <li><strong>{{ __('เรียนฟรี') }}</strong></li>
                                    @endif
                                </ul>
                                @unless ($course->isFree())
                                    @include('pages.courses.partials.price', ['course' => $course])
                                @endunless
                                <p class="course-next">
                                    @if ($next)
                                        <span>{{ __('รอบถัดไป') }}: <strong>{{ display_date($next->date, 'D j M', false) }}</strong> {{ $next->timeRange() }}</span>
                                        <span class="status-chip" data-state="{{ $next->seatsLeft() ? 'open' : 'full' }}">{{ $next->seatsLeft() ? __('เหลือ :count ที่', ['count' => $next->seatsLeft()]) : __('เต็มแล้ว') }}</span>
                                    @else
                                        {{ __('ยังไม่ประกาศรอบเรียน') }}
                                    @endif
                                </p>
                                {{-- Pinned to the bottom of the card, so every card in a row lines up. --}}
                                <div class="card-foot">
                                    <p class="card-stats">
                                        <span>@include('partials.stat-icon', ['name' => 'eye'])<b>{{ number_format($course->view_count) }}</b> {{ __('ผู้เข้าดู') }}</span>
                                        <span>@include('partials.stat-icon', ['name' => 'heart'])<b>{{ number_format($course->like_count) }}</b> {{ __('ถูกใจ') }}</span>
                                        <span>@include('partials.stat-icon', ['name' => 'share'])<b data-card-share>{{ number_format($course->share_count) }}</b> {{ __('แชร์') }}</span>
                                        <span>@include('partials.stat-icon', ['name' => 'user'])<b>{{ number_format((int) $course->registrants_count) }}</b> {{ __('ผู้สมัคร') }}</span>
                                    </p>
                                    <div class="card-actions">
                                        <a class="btn btn-primary" href="{{ route('courses.show', $course) }}">{{ __('ดูรายละเอียดและสมัคร') }}</a>
                                        @include('partials.card-copy', ['type' => 'course', 'model' => $course])
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($schedule->isNotEmpty())
        <section class="section invite" aria-labelledby="schedule-title">
            <div class="container-site">
                <div class="section-head section-head-left">
                    <span class="kicker" lang="en">CLASS CALENDAR</span>
                    <h2 id="schedule-title">{{ __('ตารางเรียนและจองล่วงหน้า') }}</h2>
                    <p>{{ __('เลือกรอบเรียนเพื่อสมัคร หากรับครบจำนวนแล้วจะแสดงว่า “เต็ม”') }}</p>
                </div>
                <div class="schedule">
                    @foreach ($schedule as $month => $sessions)
                        <div class="schedule-month">
                            <h3>{{ display_date($sessions->first()->date, 'F') }}</h3>
                            <ul>
                                @foreach ($sessions as $session)
                                    @php $left = $session->seatsLeft(); @endphp
                                    <li>
                                        <a class="schedule-row" href="{{ route('courses.show', $session->course) }}?session={{ $session->id }}#register">
                                            <span class="date-tile">
                                                <small>{{ $session->date->translatedFormat('D') }}</small>
                                                <strong>{{ $session->date->format('j') }}</strong>
                                            </span>
                                            <span class="schedule-info">
                                                <strong>{{ $session->course->title }}</strong>
                                                <small>{{ $session->timeRange() }}</small>
                                            </span>
                                            <span class="status-chip" data-state="{{ $left ? 'open' : 'full' }}">{{ $left ? __('เหลือ :count ที่', ['count' => $left]) : __('เต็มแล้ว') }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($menuGroups->isNotEmpty())
        <section class="section" aria-labelledby="menu-title">
            <div class="container-site">
                <div class="section-head section-head-left">
                    <h2 id="menu-title">{{ __('สิ่งอำนวยความสะดวกในวันเรียน') }}</h2>
                </div>
                @include('partials.course-menu')
            </div>
        </section>
    @endif
@endsection
