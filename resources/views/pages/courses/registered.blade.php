@extends('layouts.site', ['title' => __('ส่งคำขอแล้ว')])

@php
    $isInterest = $registration->status === 'waitlist';
    $paidAndConfirmed = $registration->payment_required && $registration->payment_status === 'verified' && $registration->status === 'confirmed';
@endphp

@section('content')
    <section class="section">
        <div class="container-site done-wrap">
            <div class="done-card">
                <span class="done-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </span>
                @if ($paidAndConfirmed)
                    <h1>{{ __('สมัครเรียนสำเร็จ ชำระเงินเรียบร้อยแล้ว') }}</h1>
                    <p>{{ __('ระบบตรวจสลิปและยืนยันที่นั่งให้แล้ว กรุณาเก็บรหัสไว้') }}</p>
                @else
                    <h1>{{ $isInterest ? __('ได้รับความสนใจของคุณแล้ว') : __('ส่งคำขอสมัครเรียนเรียบร้อยแล้ว') }}</h1>
                    <p>{{ $isInterest ? __('เจ้าของสวนจะติดต่อกลับเมื่อเปิดรอบเรียนใหม่') : __('ผู้จัดจะติดต่อกลับเพื่อยืนยันที่นั่ง กรุณาเก็บรหัสไว้') }}</p>
                @endif

                <div class="done-code">
                    <small>{{ __('รหัสคำขอ') }}</small>
                    <strong>{{ $registration->code }}</strong>
                </div>

                <dl class="done-list">
                    <div><dt>{{ __('หลักสูตร') }}</dt><dd>{{ $registration->course?->title }}</dd></div>
                    @if ($registration->session)
                        <div><dt>{{ __('วันที่') }}</dt><dd>{{ display_date($registration->session->date) }}</dd></div>
                        <div><dt>{{ __('เวลา') }}</dt><dd>{{ $registration->session->timeRange() }}</dd></div>
                    @endif
                    @if ($registration->isGroup())
                        <div><dt>{{ __('การสมัคร') }}</dt><dd>{{ __('สมัครแบบกลุ่ม :count ท่าน', ['count' => $registration->seats]) }}</dd></div>
                    @endif
                    @if ($registration->payment_required)
                        <div><dt>{{ __('ค่าเรียน') }}</dt><dd><strong>{{ money_text($registration->amount) }} {{ __('บาท') }}</strong>@if ($registration->isGroup()) <small class="muted">({{ __('ต่อกลุ่ม') }})</small>@endif</dd></div>
                        @if (filled($registration->payment_account_label))
                            <div><dt>{{ __('โอนเข้าบัญชี') }}</dt><dd>{{ $registration->payment_account_label }}</dd></div>
                        @endif
                        <div><dt>{{ __('การชำระเงิน') }}</dt><dd><span class="status-chip" data-state="{{ $registration->payment_status === 'verified' ? 'open' : 'pending' }}">{{ $registration->payment_status === 'verified' ? __('ตรวจสอบการชำระเงินแล้ว') : __('รอตรวจสอบสลิป') }}</span></dd></div>
                    @endif
                    <div><dt>{{ __('สถานะ') }}</dt><dd><span class="status-chip" data-state="{{ $registration->statusState() }}">{{ $registration->statusLabel() }}</span></dd></div>
                </dl>

                @include('partials.keep-code', ['ticket' => \App\Support\Ticket::fromRegistration($registration), 'phone' => $registration->phone])

                <div class="invite-actions">
                    <a class="btn btn-primary" href="{{ route('courses') }}">{{ __('ดูคอร์สอื่น') }}</a>
                    <a class="btn btn-outline" href="{{ route('home') }}">{{ __('กลับหน้าแรก') }}</a>
                </div>
            </div>
        </div>
    </section>
@endsection
