{{--
    "Keep your code" tools on a confirmation page.
    $ticket: App\Support\Ticket array, $phone: the phone given on the form.
    The browser also saves the ticket on this device for the "my bookings" list.
--}}
@php
    $lines = array_values(array_filter([
        $ticket['title'],
        trim($ticket['date_text'].' '.$ticket['time_text']),
        $ticket['guests'] ? $ticket['guests'].' '.__('คน') : null,
        $ticket['amount'] > 0 ? __('ค่าบริการ').' '.number_format($ticket['amount']).' '.__('บาท') : null,
    ]));
    $payload = [
        'kind' => $ticket['kind'],
        'kindLabel' => $ticket['kind_label'],
        'code' => $ticket['code'],
        'title' => $ticket['title'],
        'date' => $ticket['date'],
        'dateText' => $ticket['date_text'],
        'timeText' => $ticket['time_text'],
        'start' => $ticket['start'],
        'end' => $ticket['end'],
        'phone' => $phone,
        'lines' => $lines,
        'savedAt' => now()->toIso8601String(),
        'lookupUrl' => route('lookup'),
        'text' => [
            'codeLabel' => __('รหัสการจอง'),
            'copied' => __('คัดลอกรหัสแล้ว'),
            'copyFailed' => __('คัดลอกไม่สำเร็จ กรุณาจดรหัสไว้'),
            'imageSaved' => __('บันทึกรูปแล้ว'),
            'shareText' => __('รหัสการจอง Moments along the way'),
            'footer' => __('ตรวจสอบสถานะได้ที่'),
        ],
    ];
@endphp
<div class="keep-code" data-keep-code>
    <script type="application/json" data-ticket>@json($payload)</script>
    <p class="keep-code-title">{{ __('เก็บรหัสไว้ด้วยวิธีที่สะดวก') }}</p>
    <div class="keep-code-actions">
        <button type="button" class="keep-btn" data-action="copy">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
            {{ __('คัดลอกรหัส') }}
        </button>
        <button type="button" class="keep-btn" data-action="image">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>
            {{ __('บันทึกเป็นรูป') }}
        </button>
        @if ($ticket['start'])
            <button type="button" class="keep-btn" data-action="calendar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg>
                {{ __('เพิ่มลงปฏิทิน') }}
            </button>
        @endif
        <button type="button" class="keep-btn" data-action="share">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
            {{ __('แชร์ / ส่งเข้า LINE') }}
        </button>
    </div>
    <p class="keep-code-status" role="status" aria-live="polite" data-keep-status></p>
    <p class="hint keep-code-saved" data-saved-note hidden>
        {{ __('เว็บจำการจองนี้ไว้ในเครื่องนี้แล้ว เปิดดูได้ที่') }}
        <a href="{{ route('lookup') }}">{{ __('การจองของฉัน') }}</a>
        · {{ __('ถ้าลืมรหัส ค้นหาได้ด้วยเบอร์โทรและวันที่') }}
    </p>
</div>
