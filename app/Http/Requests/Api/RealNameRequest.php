<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RealNameRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'real_name' => 'required|string|max:20',
            'id_card' => 'required|string|size:18|regex:/^[0-9Xx]+$/',
        ];
    }

    public function messages()
    {
        return [
            'real_name.required' => '请输入真实姓名',
            'id_card.required' => '请输入身份证号',
            'id_card.size' => '身份证号格式不正确',
        ];
    }
}