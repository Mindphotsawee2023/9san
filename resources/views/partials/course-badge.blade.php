@php
    // Owner-chosen badge colours; only plain hex colours reach the style attribute.
    $hex = fn (?string $c) => $c && preg_match('/^#[0-9a-fA-F]{3,8}$/', $c) ? $c : null;
    $badgeStyle = collect(['background' => $hex($course->free_badge_bg), 'color' => $hex($course->free_badge_text)])
        ->filter()->map(fn ($v, $k) => "{$k}:{$v}")->implode(';');
@endphp
@if ($course->badge === 'new')
    <span class="course-badge" data-badge="new">{{ __('ใหม่') }}</span>
@elseif ($course->badge === 'free' || ($course->badge === 'none' && $course->isFree()))
    <span class="course-badge" data-badge="free" @if ($badgeStyle) style="{{ $badgeStyle }}" @endif>{{ __('เรียนฟรี') }}</span>
@endif
