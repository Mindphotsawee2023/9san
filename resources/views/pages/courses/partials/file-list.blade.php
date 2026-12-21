{{-- Instructor files on the course page; past $rows items the list scrolls inside its card. --}}
@php($scrolls = $files->count() > $rows)
<ul @class(['file-list', 'is-scroll' => $scrolls]) style="--rows: {{ $rows }}"
    @if ($scrolls) tabindex="0" role="region" aria-label="{{ $label }}" @endif>
    @foreach ($files as $file)
        <li>
            <a class="file-row" href="{{ media_url($file->file_path) }}" target="_blank" rel="noopener">
                @if ($file->isImage())
                    <img class="file-thumb" src="{{ media_url($file->file_path) }}" alt="" loading="lazy">
                @else
                    <span class="file-thumb is-pdf" aria-hidden="true">PDF</span>
                @endif
                <span class="file-name">
                    {{ $file->displayName() }}
                    @if ($withOwner && $file->relationLoaded('instructor'))
                        <small>{{ $file->instructor->name }}</small>
                    @endif
                </span>
                <span class="file-open">{{ __('เปิดดู') }} <span aria-hidden="true">↗</span></span>
            </a>
        </li>
    @endforeach
</ul>
