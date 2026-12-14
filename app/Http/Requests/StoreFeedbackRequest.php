<?php

namespace App\Http\Requests;

use App\Models\Feedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visit_status' => ['required', Rule::in(Feedback::VISIT_STATUSES)],
            'topic' => ['required', Rule::in(Feedback::TOPICS)],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'message' => ['required', 'string', 'min:10', 'max:1200'],
            'name' => ['nullable', 'string', 'max:55'],
            'consent' => ['accepted'],
            // Honeypot: people never see this field, bots fill it in.
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'visit_status.*' => __('กรุณาเลือกว่าคุณรู้จักสวนในฐานะใด'),
            'topic.*' => __('กรุณาเลือกหัวข้อที่อยากแนะนำ'),
            'rating.*' => __('คะแนนต้องอยู่ระหว่าง 1–5'),
            'message.*' => __('กรุณาเขียนคำแนะนำ 10–1,200 ตัวอักษร'),
            'name.*' => __('ชื่อเล่นยาวได้ไม่เกิน 55 ตัวอักษร'),
            'consent.*' => __('กรุณายินยอมให้เจ้าของสวนเก็บข้อความนี้'),
            'website.*' => __('ไม่สามารถรับคำขอได้'),
        ];
    }
}
