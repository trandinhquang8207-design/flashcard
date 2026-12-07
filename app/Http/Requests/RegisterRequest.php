<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:150'
            ],

            'email' => [
                'required', 'string', 'email',
                'max:255', 'unique: users,email'
            ],

            'password' => [
                'bail', 'required', 'string',
                'min: 8', 'comfirmed',

                function($attribute, $value, $fail) {
                    if(strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Mật khẩu không hợp lệ.');
                    }
                },
            ],
        ];
    }
}
