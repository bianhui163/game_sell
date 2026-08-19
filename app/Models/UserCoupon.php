<?php

namespace App\Models;

class UserCoupon extends BaseModel
{
    protected $table = 't_user_coupon';

    protected $fillable = [
        'user_id', 'coupon_id', 'status', 'use_time', 'order_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'coupon_id' => 'integer',
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
