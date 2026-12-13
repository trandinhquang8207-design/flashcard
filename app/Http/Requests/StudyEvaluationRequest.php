<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudyEvaluationRequest extends FormRequest
{
    // Chỉ User được gửi kết quả đánh giá Flashcard.
    public function authorize(): bool
    {
        return $this->user()?->can('learn') ?? false;
    }

    // Kiểm tra kết quả và ngày học
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                'in:known,unknown',
            ],

            'difficulty' => [
                'required',
                'string',
                'in:easy,medium,hard',
            ],

            'expected_study_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }
}
