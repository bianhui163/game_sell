<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'account_id' => 'required|integer|exists:t_account,id',
            'pay_channel' => 'sometimes|integer|in:1,2,3',
            'inspect_fee' => 'sometimes|numeric',
            'compensate_fee' => 'sometimes|numeric',
        ];
    }

    public function messages()
    {
        return [
            'account_id.required' => '请选择要购买的账号',
            'account_id.exists' => '账号不存在',
        ];
    }
}