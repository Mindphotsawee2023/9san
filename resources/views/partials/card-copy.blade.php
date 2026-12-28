{{--
    Copy link on a story or course card ($type: story|course, $model). Shown only with JavaScript
    (html.has-js); the copy counts as one share of the card (resources/js/engage.js, initCardCopy).
--}}
@php($pageUrl = $type === 'story' ? route('stories.show', $model) : route('courses.show', $model))
<button type="button" class="copy-mini" data-copy-link data-copy-url="{{ $pageUrl }}"
        data-share-report="{{ route('share', ['type' => $type, 'id' => $model->id]) }}"
        data-text-done="{{ __('คัดลอกแล้ว') }}" data-text-copy-failed="{{ __('คัดลอกลิงก์นี้ไปแชร์') }}">
    @include('partials.copy-icon')
    <span data-copy-label aria-live="polite">{{ __('คัดลอกลิงก์') }}</span><span class="sr-only">: {{ $model->title }}</span>
</button>
