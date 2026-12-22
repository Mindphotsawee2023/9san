{{-- Photos of one area, opened by its "more photos" button on the booking page; driven by initAreaPhotos() in resources/js/pages.js.
     Uses the gallery lightbox look (.lightbox) plus a row of thumbnails. --}}
<dialog class="lightbox area-photos" data-area-photos-dialog aria-labelledby="area-photos-title"
        data-text-count="{{ __('ภาพที่ :index จาก :total') }}" data-text-thumb="{{ __('แสดงภาพที่ :index') }}">
    <div class="lightbox-stage">
        {{-- Not draggable: a mouse swipe would otherwise drag the image file instead of changing photo. --}}
        <img data-area-photos-image alt="" draggable="false">
        <button type="button" class="lightbox-nav lightbox-prev" data-area-photos-prev aria-label="{{ __('ภาพก่อนหน้า') }}">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </button>
        <button type="button" class="lightbox-nav lightbox-next" data-area-photos-next aria-label="{{ __('ภาพถัดไป') }}">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
        </button>
    </div>
    <div class="area-photos-thumbs" data-area-photos-thumbs></div>
    <div class="lightbox-bar">
        <div class="lightbox-text">
            <strong id="area-photos-title" data-area-photos-title></strong>
            <small class="lightbox-count" data-area-photos-count aria-live="polite"></small>
        </div>
        <div class="lightbox-actions">
            <button type="button" class="lightbox-close" data-area-photos-close aria-label="{{ __('ปิด') }}">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
</dialog>
