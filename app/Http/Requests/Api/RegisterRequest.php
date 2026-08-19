<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'phone' => 'required|string|max:11|unique:t_user,phone',
            'password' => 'required|string|min:6|max:32',
            'source' => 'sometimes|integer|in:1,2,3',
        ];
    }

    public function messages()
    {
        return [
            'phone.required' => '请输入手机号',
            'phone.unique' => '该手机号已注册',
            'password.required' => '请输入密码',
            'password.min' => '密码至少6位',
        ];
    }
}