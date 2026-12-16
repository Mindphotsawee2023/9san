{{-- One QR popup per page, filled by initQrDialog (resources/js/pages.js) from the "แสดง QR" link pressed. --}}
@once
    <dialog class="qr-dialog" id="qr-dialog" aria-labelledby="qr-dialog-title" data-qr-dialog>
        <div class="qr-dialog-head">
            <div>
                <p class="qr-dialog-kicker">QR Code</p>
                <h2 class="qr-dialog-title" id="qr-dialog-title" data-qr-title></h2>
                <p class="qr-dialog-holder" data-qr-holder-text></p>
            </div>
            <button type="button" class="reader-close" data-qr-close aria-label="{{ __('ปิด QR Code') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <img class="qr-dialog-img" data-qr-img src="data:," alt="">
        <p class="qr-dialog-note">{{ __('สแกนด้วยแอปธนาคาร หรือบันทึกรูปไว้แล้วเลือกรูปนี้ในแอป') }}</p>
        <div class="qr-dialog-actions">
            <a class="btn btn-primary" data-qr-save href="#" download>{{ __('บันทึกรูป QR') }}</a>
            <button type="button" class="btn btn-outline" data-qr-close>{{ __('ปิด') }}</button>
        </div>
    </dialog>
@endonce
