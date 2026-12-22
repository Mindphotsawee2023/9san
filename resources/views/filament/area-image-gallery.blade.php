{{-- Thumbnail row above the area's photo repeater (AreaResource): click a photo to edit it below
     (the other repeater items are hidden), "+" adds one, drag to reorder. The first photo is the main one.
     $photos (from AreaResource::galleryPhotos) and $max come from the form. --}}
@php
    $count = count($photos);
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <style>
        .aig { --aig-accent: var(--primary-600, #2f5d4a); display: grid; gap: .6rem; }
        .aig-head { display: flex; justify-content: space-between; gap: .5rem; font-size: .85rem; opacity: .75; }
        .aig-list { display: flex; flex-wrap: wrap; gap: .75rem; margin: 0; padding: 0; list-style: none; }
        .aig-list > li { margin: 0; }
        .aig-thumb, .aig-add { position: relative; display: grid; place-items: center; width: 112px; height: 76px; border-radius: 10px; overflow: hidden; cursor: pointer; padding: 0; font: inherit; }
        .aig-thumb { border: 1px solid rgb(0 0 0 / .14); background: linear-gradient(135deg, #2d5845, #3a2b20); color: #fff; }
        .aig-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
        .aig-thumb.is-whole img { object-fit: contain; }
        .aig-thumb .aig-empty { font-size: .75rem; padding: .25rem; text-align: center; line-height: 1.3; }
        .aig-badge { position: absolute; left: 4px; top: 4px; padding: 1px 6px; border-radius: 999px; font-size: .7rem; font-weight: 600; line-height: 1.5; background: rgb(0 0 0 / .62); color: #fff; }
        .aig-badge.is-main { background: var(--aig-accent); }
        .aig-add { border: 2px dashed rgb(0 0 0 / .25); background: transparent; color: inherit; gap: 0; align-content: center; font-size: .8rem; }
        .aig-add svg { width: 22px; height: 22px; }
        .dark .aig-thumb { border-color: rgb(255 255 255 / .18); }
        .dark .aig-add { border-color: rgb(255 255 255 / .3); }
        .aig-thumb:focus-visible, .aig-add:focus-visible { outline: 3px solid var(--aig-accent); outline-offset: 2px; }
        .aig-list .fi-sortable-ghost { opacity: .4; }
    </style>

    <div class="aig" data-area-gallery
         x-data="{
            active: null,
            known: [],
            wantNew: false,
            lastFailed: null,
            observer: null,
            frame: null,
            repeater() { return document.querySelector('[data-area-images]'); },
            keys() { return [...this.$refs.list.querySelectorAll('[data-photo-key]')].map((el) => el.dataset.photoKey); },
            sync() {
                const keys = this.keys();
                // A photo just added with the + tile: edit it straight away.
                if (this.wantNew) {
                    const fresh = keys.find((key) => ! this.known.includes(key));
                    if (fresh) { this.active = fresh; this.wantNew = false; }
                }
                // After a failed save, show the photo whose field has the error message.
                const failed = this.repeater()?.querySelector('.fi-fo-repeater-item:has(.fi-fo-field-wrp-error-message)')?.getAttribute('x-sortable-item') ?? null;
                if (failed && failed !== this.lastFailed) this.active = failed;
                this.lastFailed = failed;
                if (! keys.includes(this.active)) this.active = keys[0] ?? null;
                this.known = keys;
            },
            init() {
                this.sync();
                const scope = this.$root.closest('.fi-section') ?? this.$root.closest('form') ?? document.body;
                this.observer = new MutationObserver(() => {
                    cancelAnimationFrame(this.frame);
                    this.frame = requestAnimationFrame(() => this.sync());
                });
                this.observer.observe(scope, { childList: true, subtree: true });
            },
            destroy() { this.observer?.disconnect(); },
            add() {
                this.wantNew = true;
                this.repeater()?.querySelector('.fi-fo-repeater-add button')?.click();
            },
            reorder(event) {
                const repeater = this.repeater();
                if (! repeater) return;
                this.$wire.mountAction('reorder', { items: event.target.sortable.toArray() }, { schemaComponent: repeater.dataset.areaImages });
            },
            get css() {
                const r = '[data-area-images]';
                // The repeater's own add button and drag handle: the thumbnails above do both.
                let css = `${r} .fi-fo-repeater-add{display:none}${r} .fi-fo-repeater-item-header [x-sortable-handle]{display:none}`;
                if (this.active) {
                    css += `${r} .fi-fo-repeater-items>.fi-fo-repeater-item:not([x-sortable-item='${this.active}']){display:none}`;
                    css += `[data-area-gallery] [data-photo-key='${this.active}'] .aig-thumb{outline:3px solid var(--aig-accent);outline-offset:2px}`;
                }
                return css;
            },
         }">
        <style wire:ignore x-text="css"></style>

        <div class="aig-head">
            <span>รูปทั้งหมด {{ $count }}/{{ $max }}</span>
            @if ($count > 1)
                <span>ลากเพื่อเรียงลำดับ</span>
            @endif
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-start">
            <ul class="aig-list" x-ref="list" x-sortable data-sortable-animation-duration="250" x-on:end.stop="reorder($event)">
                @foreach ($photos as $i => $photo)
                    <li wire:key="aig-{{ $photo['key'] }}" x-sortable-item="{{ $photo['key'] }}" data-photo-key="{{ $photo['key'] }}">
                        {{-- x-sortable-handle: Filament's sortable only drags from a handle; the whole thumbnail is one. --}}
                        <button type="button" x-sortable-handle @class(['aig-thumb', 'is-whole' => $photo['whole']])
                                x-on:click="active = @js($photo['key'])"
                                x-bind:aria-pressed="String(active === @js($photo['key']))"
                                aria-label="{{ $i === 0 ? 'ภาพหลัก' : 'รูปที่ '.($i + 1) }}">
                            @if ($photo['url'])
                                <img src="{{ $photo['url'] }}" alt="" @unless ($photo['whole']) style="object-position: {{ $photo['position'] }}" @endunless>
                            @else
                                <span class="aig-empty">ยังไม่ได้เลือกรูป</span>
                            @endif
                            <span @class(['aig-badge', 'is-main' => $i === 0])>{{ $i === 0 ? '★ หลัก' : $i + 1 }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($count < $max)
                <button type="button" class="aig-add" x-on:click="add()" data-area-gallery-add>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    เพิ่มรูป
                </button>
            @endif
        </div>

        @if ($count === 0)
            <p style="margin:0;font-size:.85rem;opacity:.7">ยังไม่มีรูป กด "เพิ่มรูป" เพื่อเริ่ม</p>
        @endif
    </div>
</x-dynamic-component>
