{{-- Photo viewer for a [data-gallery] block; driven by initGallery() in resources/js/pages.js. --}}
<dialog class="lightbox" data-lightbox aria-labelledby="lightbox-title">
    <div class="lightbox-stage">
        <img data-lightbox-image alt="">
        <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="{{ __('ภาพก่อนหน้า') }}">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </button>
        <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="{{ __('ภาพถัดไป') }}">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
        </button>
    </div>
    <div class="lightbox-bar">
        <div class="lightbox-text">
            <strong id="lightbox-title" data-lightbox-title></strong>
            <small data-lightbox-caption></small>
            <small class="lightbox-count" data-lightbox-count></small>
        </div>
        <div class="lightbox-actions">
            @if ($download ?? true)
                <a class="btn btn-gold" data-lightbox-download download>{{ __('บันทึกรูปภาพ') }}</a>
            @endif
            <button type="button" class="lightbox-close" data-lightbox-close aria-label="{{ __('ปิด') }}">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
</dialog>
