<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('has_pets') === 'no') {
            $this->merge(['pet_count' => 0, 'pet_type' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'guests' => ['required', 'integer', 'min:1', 'max:10'],
            'has_pets' => ['required', 'in:yes,no'],
            'pet_count' => ['required_if:has_pets,yes', 'nullable', 'integer', 'min:0', 'max:20'],
            'pet_type' => ['nullable', 'in:dog,cat,mixed,other'],
            'customer_name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[+\d\s()\-]{8,25}$/'],
            'note' => ['nullable', 'string', 'max:400'],
            'slip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            // Must be one of the booked area's accounts; checked in ReserveController::store.
            'payment_account_id' => ['nullable', 'integer'],
            'consent' => ['accepted'],
            'cancellation_accepted' => ['accepted'],
            'policy_hash' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.*' => __('กรุณาเลือกพื้นที่'),
            'date.*' => __('กรุณาเลือกวันที่'),
            'time_slot_id.*' => __('กรุณาเลือกช่วงเวลา'),
            'guests.*' => __('กรุณาเลือกจำนวนผู้ใช้บริการ'),
            'has_pets.*' => __('กรุณาระบุว่ามีสัตว์เลี้ยงมาด้วยหรือไม่'),
            'pet_count.*' => __('กรุณาระบุจำนวนสัตว์เลี้ยงให้ถูกต้อง'),
            'pet_type.*' => __('ประเภทสัตว์เลี้ยงไม่ถูกต้อง'),
            'customer_name.*' => __('กรุณากรอกชื่อผู้จอง 2–80 ตัวอักษร'),
            'phone.*' => __('กรุณากรอกเบอร์โทรให้ถูกต้อง (อย่างน้อย 8 หลัก)'),
            'note.*' => __('หมายเหตุยาวได้ไม่เกิน 400 ตัวอักษร'),
            'slip.*' => __('หลักฐานต้องเป็นภาพ JPEG, PNG หรือ WebP ขนาดไม่เกิน 4 MB'),
            'payment_account_id.*' => __('กรุณาเลือกบัญชีที่โอนเงิน'),
            'consent.*' => __('กรุณายินยอมให้ใช้ข้อมูลเพื่อจัดการการจอง'),
            'cancellation_accepted.*' => __('กรุณาอ่านและยอมรับเงื่อนไขการยกเลิกก่อนส่งคำขอจอง'),
            'policy_hash.*' => __('กรุณาอ่านและยอมรับเงื่อนไขการยกเลิกก่อนส่งคำขอจอง'),
        ];
    }
}
