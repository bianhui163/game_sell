<?php

namespace App\Models;

class Coupon extends BaseModel
{
    protected $table = 't_coupon';

    protected $fillable = [
        'name', 'type', 'value', 'min_amount', 'discount', 'scope',
        'game_id', 'total', 'received', 'start_time', 'end_time', 'status',
    ];

    protected $casts = [
        'type' => 'integer',
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'scope' => 'integer',
        'game_id' => 'integer',
        'total' => 'integer',
        'received' => 'integer',
        'status' => 'integer',
    ];

    protected $appends = ['discount_amount', 'discount_rate', 'scope_type', 'game_name'];

    public function scopeAvailable($query)
    {
        return $query->where('status', 1)
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now());
    }

    public function userCoupons()
    {
        return $this->hasMany(UserCoupon::class, 'coupon_id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function getDiscountAmountAttribute()
    {
        return ($this->type == 1 || $this->type == 3) ? $this->value : null;
    }

    public function getDiscountRateAttribute()
    {
        return $this->type == 2 ? $this->value : null;
    }

    public function getScopeTypeAttribute()
    {
        return $this->scope;
    }

    public function getGameNameAttribute()
    {
        if ($this->scope != 2 || !$this->game_id) {
            return null;
        }
        return $this->game ? $this->game->name : null;
    }
}
