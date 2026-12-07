<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudyEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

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
