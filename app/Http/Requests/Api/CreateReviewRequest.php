<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CreateReviewRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'order_id' => 'required|integer|exists:t_order,id',
            'score' => 'required|integer|min:1|max:5',
            'content' => 'sometimes|string|max:200',
            'images' => 'sometimes|array',
            'item_score' => 'sometimes|array',
        ];
    }

    public function messages()
    {
        return [
            'order_id.required' => '请选择订单',
            'score.required' => '请给出评分',
            'score.min' => '评分最低1分',
            'score.max' => '评分最高5分',
        ];
    }
}