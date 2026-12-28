{{-- Course cover as the site will show it: the course card (16:9) and the course page head (16:10).
     $url, $whole (show the whole picture) and $position (object-position) come from CourseResource. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $frame = 'position:relative;overflow:hidden;border-radius:10px;border:1px solid rgb(0 0 0 / .12);background:linear-gradient(135deg,#2d5845,#3a2b20);';
        $photo = 'position:absolute;inset:0;width:100%;height:100%;object-fit:'.($whole ? 'contain' : 'cover').';object-position:'.($whole ? '50% 50%' : $position).';';
        $backdrop = 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;filter:blur(12px) brightness(.85);transform:scale(1.08);';
    @endphp
    @if ($url)
        <div style="display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap" data-course-preview data-fit="{{ $whole ? 'contain' : 'cover' }}" data-position="{{ $whole ? '50% 50%' : $position }}">
            @foreach (['16/9' => 'การ์ดคอร์ส', '16/10' => 'หน้ารายละเอียดคอร์ส'] as $ratio => $caption)
                <figure style="margin:0;flex:1 1 200px;max-width:360px">
                    <div style="{{ $frame }}aspect-ratio:{{ $ratio }}">
                        @if ($whole)
                            <img src="{{ $url }}" alt="" aria-hidden="true" style="{{ $backdrop }}">
                        @endif
                        <img src="{{ $url }}" alt="ตัวอย่าง{{ $caption }}" style="{{ $photo }}">
                    </div>
                    <figcaption style="font-size:.75rem;opacity:.7;margin-top:4px">{{ $caption }}</figcaption>
                </figure>
            @endforeach
        </div>
    @else
        <p style="font-size:.85rem;opacity:.7;margin:0">เลือกรูปก่อน แล้วตัวอย่างจะแสดงที่นี่</p>
    @endif
</x-dynamic-component>
