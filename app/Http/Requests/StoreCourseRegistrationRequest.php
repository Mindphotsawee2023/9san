<?php

namespace App\Http\Requests;

use App\Models\CourseRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both a seat request and an "interested" (waitlist) request. */
class StoreCourseRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isInterest = $this->routeIs('courses.interest');

        return [
            'course_session_id' => $isInterest ? ['prohibited'] : ['required', 'integer'],
            // Which of the course's prices; the amount and seats are the course's (CourseController::register).
            'pricing' => $isInterest ? ['prohibited'] : ['nullable', 'string', Rule::in(CourseRegistration::PRICINGS)],
            'name' => ['required', 'string', 'min:2', 'max:90'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[+\d\s()\-]{8,25}$/'],
            'line_id' => ['nullable', 'string', 'max:90'],
            'note' => ['nullable', 'string', 'max:400'],
            'slip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            // Must be one of the course's accounts; checked in CourseController::register.
            'payment_account_id' => ['nullable', 'integer'],
            'public_name_consent' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
            // Honeypot: people never see this field, bots fill it in.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_session_id.*' => __('กรุณาเลือกรอบเรียน'),
            'pricing.*' => __('กรุณาเลือกว่าจะมาคนเดียวหรือมาเป็นกลุ่ม'),
            'name.*' => __('กรุณากรอกชื่อ 2–90 ตัวอักษร'),
            'phone.*' => __('กรุณากรอกเบอร์โทรให้ถูกต้อง (อย่างน้อย 8 หลัก)'),
            'line_id.*' => __('LINE ID ยาวได้ไม่เกิน 90 ตัวอักษร'),
            'note.*' => __('หมายเหตุยาวได้ไม่เกิน 400 ตัวอักษร'),
            'slip.*' => __('สลิปต้องเป็นภาพ JPEG, PNG, WebP หรือ PDF ขนาดไม่เกิน 4 MB'),
            'payment_account_id.*' => __('กรุณาเลือกบัญชีที่โอนเงิน'),
            'consent.*' => __('กรุณายินยอมให้ใช้ข้อมูลติดต่อสำหรับการสมัครเรียน'),
            'website.*' => __('ไม่สามารถรับคำขอได้'),
        ];
    }
}
