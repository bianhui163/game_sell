<?php

namespace App\Models;

class Withdraw extends BaseModel
{
    protected $table = 't_withdraw';

    protected $hidden = ['account', 'account_name', 'bank_name'];

    protected $fillable = [
        'user_id', 'amount', 'fee', 'actual_amount', 'channel', 'account',
        'account_name', 'bank_name', 'status', 'reviewer_id', 'review_time',
        'review_remark', 'arrival_time',
        'payout_no', 'payout_status', 'payout_message', 'payout_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'channel' => 'integer',
        'status' => 'integer',
        'payout_status' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusTextAttribute()
    {
        switch ($this->status) {
            case 0: return '待审核';
            case 1: return '已通过待打款';
            case 2: return '已驳回';
            case 3: return '已到账';
            default: return '未知';
        }
    }
}
