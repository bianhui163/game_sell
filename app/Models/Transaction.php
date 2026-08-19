<?php

namespace App\Models;

class Transaction extends BaseModel
{
    protected $table = 't_transaction';

    protected $fillable = [
        'order_id', 'order_no', 'user_id', 'type', 'direction', 'amount',
        'balance_before', 'balance_after', 'channel', 'channel_order_no',
        'fee', 'status', 'remark', 'operator',
    ];

    protected $casts = [
        'type' => 'integer',
        'direction' => 'integer',
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'channel' => 'integer',
        'fee' => 'decimal:2',
        'status' => 'integer',
    ];

    const TYPE_PAY = 1;
    const TYPE_REFUND = 2;
    const TYPE_COMMISSION = 3;
    const TYPE_SETTLE = 4;
    const TYPE_WITHDRAW = 5;
    const TYPE_RECHARGE = 6;
    const TYPE_COMPENSATE = 7;

    const DIRECTION_IN = 1;
    const DIRECTION_OUT = 2;

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeTextAttribute()
    {
        switch ($this->type) {
            case 1: return '支付';
            case 2: return '退款';
            case 3: return '佣金';
            case 4: return '结算';
            case 5: return '提现';
            case 6: return '充值';
            case 7: return '包赔';
            default: return '未知';
        }
    }

    public function getDirectionTextAttribute()
    {
        switch ($this->direction) {
            case 1: return '收入';
            case 2: return '支出';
            default: return '未知';
        }
    }
}
