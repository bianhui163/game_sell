<?php

namespace App\Models;

class Appeal extends BaseModel
{
    protected $table = 't_appeal';

    protected $fillable = [
        'order_id', 'order_no', 'user_id', 'user_type', 'defendant_id',
        'appeal_type', 'reason', 'evidence', 'status', 'handler_id',
        'handler_name', 'verdict', 'verdict_amount', 'verdict_detail',
        'verdict_time', 'reply_count', 'timeout_notified',
    ];

    protected $casts = [
        'user_type' => 'integer',
        'appeal_type' => 'integer',
        'evidence' => 'array',
        'status' => 'integer',
        'verdict' => 'integer',
        'verdict_amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getStatusTextAttribute()
    {
        switch ($this->status) {
            case 0: return '待处理';
            case 1: return '处理中';
            case 2: return '已裁决';
            case 3: return '已撤销';
            default: return '未知';
        }
    }

    public function getAppealTypeTextAttribute()
    {
        switch ($this->appeal_type) {
            case 1: return '描述不符';
            case 2: return '账号找回';
            case 3: return '卖家欺诈';
            case 4: return '换绑失败';
            case 5: return '其他';
            default: return '未知';
        }
    }

    public function getVerdictTextAttribute()
    {
        switch ($this->verdict) {
            case 1: return '全额退款';
            case 2: return '部分退款';
            case 3: return '驳回';
            case 4: return '保证金扣除';
            default: return '未知';
        }
    }
}
