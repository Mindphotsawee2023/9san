{{--
    Instructor files on the course page; past $rows items the list scrolls inside its card.
    With $counted (the course), each row opens and downloads through counted links and shows its counts.
--}}
@php($scrolls = $files->count() > $rows)
@php($counted = $counted ?? null)
<ul @class(['file-list', 'is-scroll' => $scrolls]) style="--rows: {{ $rows }}"
    @if ($scrolls) tabindex="0" role="region" aria-label="{{ $label }}" @endif>
    @foreach ($files as $file)
        <li>
            @if ($counted)
                <div class="file-row has-actions">
                    <span class="file-thumb is-pdf" aria-hidden="true">PDF</span>
                    <span class="file-name">
                        {{ $file->displayName() }}
                        <small>{{ __('เปิดดู :views · ดาวน์โหลด :downloads', ['views' => number_format($file->view_count), 'downloads' => number_format($file->download_count)]) }}</small>
                    </span>
                    <span class="file-actions">
                        <a class="file-open" href="{{ route('courses.document', [$counted, $file]) }}" target="_blank" rel="noopener">
                            {{ __('เปิดดู') }} <span aria-hidden="true">↗</span><span class="sr-only">{{ $file->displayName() }}</span>
                        </a>
                        <a class="file-open" href="{{ route('courses.document.download', [$counted, $file]) }}" download>
                            {{ __('ดาวน์โหลด') }} <span aria-hidden="true">↓</span><span class="sr-only">{{ $file->displayName() }}</span>
                        </a>
                    </span>
                </div>
            @else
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
            @endif
        </li>
    @endforeach
</ul>
