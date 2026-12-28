@extends('layouts.site', ['title' => __('ส่งคำสั่งซื้อแล้ว')])

@section('content')
    <section class="section">
        <div class="container-site done-wrap">
            <div class="done-card">
                <span class="done-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </span>
                @if ($order->status === 'paid')
                    <h1>{{ __('สั่งซื้อสำเร็จ ชำระเงินเรียบร้อยแล้ว') }}</h1>
                    <p>{{ __('ระบบตรวจสลิปแล้ว เราจะติดต่อกลับเพื่อส่งมอบแอป กรุณาเก็บรหัสคำสั่งซื้อไว้') }}</p>
                @else
                    <h1>{{ __('ส่งคำสั่งซื้อเรียบร้อยแล้ว') }}</h1>
                    <p>{{ __('เราจะตรวจสลิปและติดต่อกลับเพื่อส่งมอบแอป กรุณาเก็บรหัสคำสั่งซื้อไว้') }}</p>
                @endif

                <div class="done-code">
                    <small>{{ __('รหัสคำสั่งซื้อ') }}</small>
                    <strong>{{ $order->code }}</strong>
                </div>

                <dl class="done-list">
                    <div><dt>{{ __('แอป') }}</dt><dd>{{ $app->title }}</dd></div>
                    <div><dt>{{ __('ยอดชำระ') }}</dt><dd><strong>{{ __(':amount บาท', ['amount' => number_format((float) $order->amount)]) }}</strong></dd></div>
                    @if (filled($order->payment_account_label))
                        <div><dt>{{ __('โอนเข้าบัญชี') }}</dt><dd>{{ $order->payment_account_label }}</dd></div>
                    @endif
                    <div><dt>{{ __('ติดต่อกลับที่') }}</dt><dd>{{ $order->phone }}@if ($order->line_id) · LINE {{ $order->line_id }}@endif</dd></div>
                    <div><dt>{{ __('สถานะ') }}</dt><dd>@if ($order->status === 'paid')<span class="status-chip" data-state="open">{{ __('ชำระแล้ว') }}</span>@else<span class="status-chip" data-state="pending">{{ __('รอตรวจสลิป') }}</span>@endif</dd></div>
                </dl>

                <div class="invite-actions">
                    <a class="btn btn-primary" href="{{ route('apps.show', $app) }}">{{ __('กลับไปหน้าแอป') }}</a>
                    <a class="btn btn-outline" href="{{ route('apps') }}">{{ __('ดูแอปอื่น') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
