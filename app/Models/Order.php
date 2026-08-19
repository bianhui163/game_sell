<?php

namespace App\Models;

class Order extends BaseModel
{
    protected $table = 't_order';

    protected $fillable = [
        'order_no', 'buyer_id', 'seller_id', 'account_id', 'account_snapshot',
        'order_amount', 'service_fee', 'inspect_fee', 'compensate_fee', 'compensate_type',
        'pay_amount', 'pay_channel', 'pay_status', 'pay_time', 'pay_order_no',
        'status', 'inspect_status', 'inspector_id', 'inspect_time',
        'inspect_report_id', 'bind_status', 'confirm_time', 'complete_time',
        'cancel_time', 'cancel_reason', 'expire_time', 'commission_rate',
        'seller_income', 'platform_income', 'handler_id', 'remark', 'is_delete',
        'refund_status', 'refund_reason', 'refund_reject_reason', 'refund_evidence',
        'inspect_timeout_notified', 'bind_timeout_notified', 'confirm_timeout_notified', 'auto_refunded',
        'bind_time',
    ];

    protected $casts = [
        'account_snapshot' => 'array',
        'order_amount' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'inspect_fee' => 'decimal:2',
        'compensate_fee' => 'decimal:2',
        'compensate_type' => 'integer',
        'pay_amount' => 'decimal:2',
        'pay_channel' => 'integer',
        'pay_status' => 'integer',
        'status' => 'integer',
        'inspect_status' => 'integer',
        'bind_status' => 'integer',
        'commission_rate' => 'decimal:4',
        'seller_income' => 'decimal:2',
        'platform_income' => 'decimal:2',
        'is_delete' => 'integer',
        'refund_evidence' => 'array',
        'refund_status' => 'integer',
        'inspect_timeout_notified' => 'integer',
        'bind_timeout_notified' => 'integer',
        'confirm_timeout_notified' => 'integer',
        'auto_refunded' => 'integer',
    ];

    const STATUS_PENDING_PAY = 0;
    const STATUS_PENDING_INSPECT = 10;
    const STATUS_INSPECTED = 15;
    const STATUS_INSPECT_MISMATCH = 16;
    const STATUS_PENDING_BIND = 20;
    const STATUS_PENDING_CONFIRM = 30;
    const STATUS_COMPLETED = 40;
    const STATUS_APPEAL = 50;
    const STATUS_REFUNDED = 60;
    const STATUS_CANCELLED = 70;

    const PAY_WECHAT = 1;
    const PAY_ALIPAY = 2;
    const PAY_BALANCE = 3;

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function inspectReport()
    {
        return $this->belongsTo(InspectReport::class, 'inspect_report_id');
    }

    public function appeals()
    {
        return $this->hasMany(Appeal::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function bindTransfer()
    {
        return $this->hasOne(BindTransfer::class, 'order_id');
    }

    public function getStatusTextAttribute()
    {
        switch ($this->status) {
            case 0: return '待付款';
            case 10: return '待验号';
            case 15: return '验号通过';
            case 16: return '验号不符';
            case 20: return '待换绑';
            case 30: return '待确认收货';
            case 40: return '已完成';
            case 50: return '申诉中';
            case 60: return '已退款';
            case 70: return '已取消';
            default: return '未知';
        }
    }

    public function getPayChannelTextAttribute()
    {
        switch ($this->pay_channel) {
            case 1: return '微信支付';
            case 2: return '支付宝';
            case 3: return '余额';
            default: return '未知';
        }
    }

    public function getPayStatusTextAttribute()
    {
        switch ($this->pay_status) {
            case 0: return '未支付';
            case 1: return '已支付';
            case 2: return '已退款';
            default: return '未知';
        }
    }

    public function getIsExpiredAttribute()
    {
        return $this->expire_time && strtotime($this->expire_time) < time();
    }

    public function scopeByBuyer($query, $buyerId)
    {
        return $query->where('buyer_id', $buyerId);
    }

    public function scopeBySeller($query, $sellerId)
    {
        return $query->where('seller_id', $sellerId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeInStatus($query, array $statuses)
    {
        return $query->whereIn('status', $statuses);
    }
}
