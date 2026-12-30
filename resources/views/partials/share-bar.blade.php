{{--
    Share buttons for a story or a course ($type: story|course, $model). They sit on their own line.
    The phone's share sheet is offered where the browser has one (resources/js/engage.js);
    each share is reported with its channel (data-share-via) and counted once per channel per 5 minutes.
--}}
@php
    $pageUrl = $type === 'story' ? route('stories.show', $model) : route('courses.show', $model);
    $encoded = rawurlencode($pageUrl);
@endphp
<div class="share-bar" data-share
     data-share-report="{{ route('share', ['type' => $type, 'id' => $model->id]) }}"
     data-share-url="{{ $pageUrl }}" data-share-title="{{ $model->title }}"
     data-text-copied="{{ __('คัดลอกลิงก์แล้ว') }}" data-text-copy-failed="{{ __('คัดลอกไม่สำเร็จ กรุณาคัดลอกจากแถบที่อยู่') }}">
    @if (! empty($label))
        <span class="share-label">{{ $label }}</span>
    @endif
    <div class="share-btns">
        <button type="button" class="share-btn" data-share-native hidden>
            @include('partials.stat-icon', ['name' => 'share'])
            {{ __('แชร์') }}
        </button>
        <a class="share-btn" data-share-via="line" href="https://social-plugins.line.me/lineit/share?url={{ $encoded }}" target="_blank" rel="noopener noreferrer">
            <i class="share-logo is-line" aria-hidden="true">L</i>LINE<span class="sr-only"> ({{ __('เปิดในแท็บใหม่') }})</span>
        </a>
        <a class="share-btn" data-share-via="facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ $encoded }}" target="_blank" rel="noopener noreferrer">
            <i class="share-logo is-facebook" aria-hidden="true">f</i>Facebook<span class="sr-only"> ({{ __('เปิดในแท็บใหม่') }})</span>
        </a>
        <button type="button" class="share-btn share-copy" data-share-copy data-text-done="{{ __('คัดลอกแล้ว') }}" hidden>
            @include('partials.copy-icon')
            <span data-copy-label>{{ __('คัดลอกลิงก์') }}</span>
        </button>
    </div>
    <p class="share-status" role="status" data-share-status></p>
</div>
