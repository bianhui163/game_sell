<?php

namespace App\Models;

class BindTransfer extends BaseModel
{
    protected $table = 't_bind_transfer';

    protected $fillable = [
        'order_id', 'current_phone', 'current_email', 'bind_method',
        'bind_guide', 'verify_code', 'notice', 'seller_confirmed', 'buyer_confirmed',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'seller_confirmed' => 'integer',
        'buyer_confirmed' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
