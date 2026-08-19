<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CreateAccountRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'game_id' => 'required|integer|exists:sys_game,id',
            'server_name' => 'required|string|max:50',
            'password' => 'required|string|max:500',
            'price' => 'required|numeric|min:0.01',
            'rank' => 'sometimes|string|max:30',
            'level' => 'sometimes|integer',
            'description' => 'sometimes|string',
            'cover_image' => 'required|string|max:500',
            'images' => 'sometimes|array',
            'images.*' => 'string|max:500',
        ];
    }

    public function messages()
    {
        return [
            'game_id.required' => '请选择游戏',
            'game_id.exists' => '所选游戏不存在',
            'server_name.required' => '请输入区服名称',
            'password.required' => '请输入账号密码',
            'price.required' => '请输入售价',
            'cover_image.required' => '请上传主图',
        ];
    }
}