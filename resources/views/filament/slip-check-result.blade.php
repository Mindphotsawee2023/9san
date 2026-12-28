{{-- SlipOK result on a booking / sign-up / order page. $check: App\Models\SlipCheck --}}
@php
    use App\Models\SlipCheck;

    $tone = [
        'passed' => ['#047857', 'rgb(16 185 129 / .12)'],
        'failed' => ['#b91c1c', 'rgb(239 68 68 / .12)'],
        'error' => ['#b45309', 'rgb(245 158 11 / .14)'],
    ][$check->status] ?? ['#4b5563', 'rgb(107 114 128 / .12)'];

    $read = in_array($check->status, ['passed', 'failed'], true) && $check->amount !== null;
    $amountOk = $read && abs((float) $check->amount - (float) $check->expected_amount) < 0.005;
    $accountOk = $read && ! $check->hasIssue('wrong_account') && ! $check->hasIssue('unknown_account');
    $duplicate = $check->hasIssue('duplicate');
    $old = $check->hasIssue('old_slip');
    $mark = fn (bool $ok) => $ok
        ? '<span style="color:#047857;font-weight:700" aria-label="ผ่าน">✓</span>'
        : '<span style="color:#b91c1c;font-weight:700" aria-label="ไม่ผ่าน">✗</span>';
    $dt = fn ($at) => $at ? display_date($at, 'j M').' '.$at->format('H:i') : '—';
@endphp
<div style="display:grid;gap:.6rem;max-width:44rem">
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
        <span style="display:inline-flex;align-items:center;gap:.35rem;padding:.2rem .65rem;border-radius:999px;font-weight:600;font-size:.85rem;color:{{ $tone[0] }};background:{{ $tone[1] }}">
            {{ $check->badgeIcon() }} {{ $check->badgeLabel() }}
        </span>
        <span style="font-size:.8rem;opacity:.7">ตรวจเมื่อ {{ $dt($check->created_at) }} · {{ $check->checker?->name ?? 'ระบบ (อัตโนมัติ)' }}</span>
    </div>

    @if (filled($check->message))
        <p style="margin:0;font-size:.9rem">{{ $check->message }}</p>
    @endif

    @if ($check->status === 'error' && $check->retry_after)
        <p style="margin:0;font-size:.8rem;opacity:.75">ระบบจะลองตรวจใหม่หลัง {{ $dt($check->retry_after) }} (ต้องตั้ง cron ที่เซิร์ฟเวอร์) หรือกด "ตรวจซ้ำกับ SlipOK"</p>
    @endif

    @if ($read)
        <dl style="display:grid;grid-template-columns:max-content 1fr;gap:.35rem 1rem;margin:0;font-size:.875rem">
            <dt style="opacity:.7">ยอดในสลิป</dt>
            <dd style="margin:0">{!! $mark($amountOk) !!} {{ number_format((float) $check->amount, 2) }} บาท <span style="opacity:.7">(ต้องชำระ {{ number_format((float) $check->expected_amount, 2) }})</span>
                @if (($gap = $check->amountGap()) !== null)
                    <strong style="color:#b91c1c">{{ $gap < 0 ? 'โอนขาด' : 'โอนเกิน' }} {{ number_format(abs($gap), 2) }} บาท</strong>
                @endif
            </dd>

            <dt style="opacity:.7">บัญชีรับเงิน</dt>
            <dd style="margin:0">{!! $mark($accountOk) !!} {{ $check->receiver_name ?? '—' }} · {{ $check->receiver_account ?? '—' }}@if ($check->receiver_bank) · {{ SlipCheck::bankName($check->receiver_bank) }}@endif</dd>

            <dt style="opacity:.7">ผู้โอน</dt>
            <dd style="margin:0">{{ $check->sender_name ?? '—' }}@if ($check->sender_bank) · {{ SlipCheck::bankName($check->sender_bank) }}@endif</dd>

            <dt style="opacity:.7">เวลาโอน</dt>
            <dd style="margin:0">@if ($old){!! $mark(false) !!} @endif{{ $check->trans_at ? $check->trans_at->format('d/m/Y H:i') : '—' }}</dd>

            <dt style="opacity:.7">เลขอ้างอิง</dt>
            <dd style="margin:0;word-break:break-all">{!! $mark(! $duplicate) !!} {{ $check->trans_ref ?? '—' }}</dd>
        </dl>
    @endif
</div>
