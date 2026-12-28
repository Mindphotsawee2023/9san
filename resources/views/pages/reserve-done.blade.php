@extends('layouts.site', ['title' => __('ส่งคำขอจองแล้ว')])

@php $paidAndConfirmed = $booking->payment_status === 'verified' && $booking->status === 'confirmed'; @endphp

@section('content')
    <section class="section">
        <div class="container-site done-wrap">
            <div class="done-card">
                <span class="done-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </span>
                @if ($paidAndConfirmed)
                    <h1>{{ __('จองสำเร็จ ชำระเงินเรียบร้อยแล้ว') }}</h1>
                    <p>{{ __('ระบบตรวจสลิปและยืนยันการจองให้แล้ว กรุณาเก็บรหัสการจองไว้') }}</p>
                @else
                    <h1>{{ __('ส่งคำขอจองเรียบร้อยแล้ว') }}</h1>
                    <p>{{ __('เจ้าของสวนจะติดต่อกลับเพื่อยืนยันการจอง กรุณาเก็บรหัสการจองไว้') }}</p>
                @endif

                <div class="done-code">
                    <small>{{ __('รหัสการจอง') }}</small>
                    <strong>{{ $booking->code }}</strong>
                </div>

                <dl class="done-list">
                    <div><dt>{{ __('พื้นที่') }}</dt><dd>{{ $booking->area?->name }}</dd></div>
                    <div><dt>{{ __('วันที่') }}</dt><dd>{{ display_date($booking->date) }}</dd></div>
                    <div><dt>{{ __('ช่วงเวลา') }}</dt><dd>{{ $booking->timeSlot?->label }}</dd></div>
                    <div><dt>{{ __('จำนวน') }}</dt><dd>{{ $booking->guests }} {{ __('คน') }}@if ($booking->pet_count) · {{ __('สัตว์เลี้ยง :count ตัว', ['count' => $booking->pet_count]) }}@endif</dd></div>
                    <div><dt>{{ __('ค่าบริการรวม') }}</dt><dd><strong>{{ number_format($booking->amount) }} {{ __('บาท') }}</strong></dd></div>
                    @if (filled($booking->payment_account_label))
                        <div><dt>{{ __('โอนเข้าบัญชี') }}</dt><dd>{{ $booking->payment_account_label }}</dd></div>
                    @endif
                    @if ((float) $booking->amount > 0 && filled($booking->slip_path))
                        <div><dt>{{ __('การชำระเงิน') }}</dt><dd><span class="status-chip" data-state="{{ $booking->payment_status === 'verified' ? 'open' : 'pending' }}">{{ $booking->paymentLabel() }}</span></dd></div>
                    @endif
                    <div><dt>{{ __('สถานะ') }}</dt><dd><span class="status-chip" data-state="{{ $booking->statusState() }}">{{ $booking->statusLabel() }}</span></dd></div>
                </dl>

                @include('partials.keep-code', ['ticket' => \App\Support\Ticket::fromBooking($booking), 'phone' => $booking->phone])

                @if (filled($paymentNote))
                    <p class="info-note">{{ $paymentNote }}</p>
                @endif
                {{-- Not paid yet (no slip): show the chosen account again so it can be paid later. --}}
                @if ((float) $booking->amount > 0 && $booking->payment_status !== 'verified' && blank($booking->slip_path))
                    @include('partials.payment-account', ['account' => $booking->paymentAccount])
                @endif

                <div class="invite-actions">
                    <a class="btn btn-primary" href="{{ route('home') }}">{{ __('กลับหน้าแรก') }}</a>
                    <a class="btn btn-outline" href="{{ route('reserve') }}">{{ __('จองช่วงเวลาอื่น') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
