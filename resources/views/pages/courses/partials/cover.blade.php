{{--
    A course cover inside its frame (the card or the page head), set in admin per course:
    cropped to the frame around the chosen point, or whole on a blurred copy of itself.
    $course, $alt, and optionally $priority (the page head loads it first).
--}}
@php($src = media_url($course->image_path))
@if ($course->isImageWhole())
    <img class="course-cover-backdrop" src="{{ $src }}" alt="" aria-hidden="true" @if (empty($priority)) loading="lazy" @endif>
@endif
<img class="course-cover" src="{{ $src }}" alt="{{ $alt }}"
     @if (! empty($priority)) fetchpriority="high" @else loading="lazy" @endif
     @unless ($course->isImageWhole()) style="object-position: {{ $course->imagePosition() }}" @endunless>
