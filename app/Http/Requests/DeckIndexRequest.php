<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeckIndexRequest extends FormRequest
{
    //Khi bộ lọc sai, quay về danh sách không kèm tham số lỗi.
    protected $redirectRoute = 'decks.index';
    
    public function authorize(): bool
    {
        // chỉ user mới được vào kho học
        return $this->user()?->can('learn') ?? false;
    }


    public function rules(): array
    {
        return [
            //Từ khóa tìm kiếm tối đa 100 ký tự
            'q' => [
                'nullable',
                'string',
                'max:100',
            ],

            //Dừng trước khi truy vấn nếu ID sai định dạng.
            'category' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                'exists:categories,id',
            ],

            //Kiểm tra số trang và giá trị đầu vào.
            'page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:2147483647'
            ],
        ];
    }
}
