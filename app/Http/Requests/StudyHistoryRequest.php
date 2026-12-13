<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StudyHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('learn') ?? false;
    }

    public function rules(): array
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        return [
            'period' => [
                'sometimes',
                'required',
                'string',
                'in:today,7_days,30_days,all,custom',
            ],
            
            'from' => [
                'nullable',
                'required_if:period,custom',
                'prohibited_unless:period,custom',
                'date_format:Y-m-d',
                'regex:/^(?!0000)\d{4}-\d{2}-\d{2}$/D',
                'before_or_equal:'.$today,
            ],

            'to' => [
                'nullable',
                'required_if:period,custom',
                'prohibited_unless:period,custom',
                'date_format:Y-m-d',
                'regex:/^(?!0000)\d{4}-\d{2}-\d{2}$/D',
                'after_or_equal:from',
                'before_or_equal:'.$today,
            ],
        ];
    }
}
