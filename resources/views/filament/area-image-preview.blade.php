{{-- Area photo as the booking page will show it: the card frame on a computer (2:1) and on a phone (84px wide).
     $url, $whole (show the whole photo) and $position (object-position) come from AreaResource. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @php
        $frame = 'position:relative;overflow:hidden;border-radius:10px;border:1px solid rgb(0 0 0 / .12);background:linear-gradient(135deg,#2d5845,#3a2b20);';
        $photo = 'position:absolute;inset:0;width:100%;height:100%;object-fit:'.($whole ? 'contain' : 'cover').';object-position:'.($whole ? '50% 50%' : $position).';';
        $backdrop = 'position:absolute;inset:-12px;width:calc(100% + 24px);height:calc(100% + 24px);object-fit:cover;filter:blur(12px) brightness(.85);transform:scale(1.05);';
    @endphp
    @if ($url)
        <div style="display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap" data-area-preview data-fit="{{ $whole ? 'contain' : 'cover' }}" data-position="{{ $whole ? '50% 50%' : $position }}">
            <figure style="margin:0;flex:1 1 220px;max-width:420px">
                <div style="{{ $frame }}aspect-ratio:2/1">
                    @if ($whole)
                        <img src="{{ $url }}" alt="" aria-hidden="true" style="{{ $backdrop }}">
                    @endif
                    <img src="{{ $url }}" alt="ตัวอย่างบนจอคอม" style="{{ $photo }}">
                </div>
                <figcaption style="font-size:.75rem;opacity:.7;margin-top:4px">จอคอม</figcaption>
            </figure>
            <figure style="margin:0;width:84px">
                <div style="{{ $frame }}width:84px;height:130px">
                    @if ($whole)
                        <img src="{{ $url }}" alt="" aria-hidden="true" style="{{ $backdrop }}">
                    @endif
                    <img src="{{ $url }}" alt="ตัวอย่างบนมือถือ" style="{{ $photo }}">
                </div>
                <figcaption style="font-size:.75rem;opacity:.7;margin-top:4px">มือถือ</figcaption>
            </figure>
        </div>
    @else
        <p style="font-size:.85rem;opacity:.7;margin:0">เลือกรูปก่อน แล้วตัวอย่างจะแสดงที่นี่</p>
    @endif
</x-dynamic-component>
