<?php

namespace App\Models;

class InspectReport extends BaseModel
{
    protected $table = 't_inspect_report';

    protected $fillable = [
        'order_id', 'account_id', 'inspector_id', 'inspector_name',
        'inspect_result', 'inspect_details', 'diff_items', 'security_assessment',
        'summary', 'suggestion', 'start_time', 'end_time', 'duration', 'images',
    ];

    protected $casts = [
        'inspect_result' => 'integer',
        'inspect_details' => 'array',
        'diff_items' => 'array',
        'security_assessment' => 'array',
        'images' => 'array',
    ];

    const RESULT_PASS = 1;
    const RESULT_MISMATCH = 2;
    const RESULT_EXCEPTION = 3;

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function getResultTextAttribute()
    {
        switch ($this->inspect_result) {
            case 1: return '通过';
            case 2: return '不符';
            case 3: return '异常';
            default: return '未知';
        }
    }
}
