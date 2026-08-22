<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 't_user';
    protected $dateFormat = 'Y-m-d H:i:s';
    const CREATED_AT = 'create_time';
    const UPDATED_AT = 'update_time';

    protected $fillable = [
        'phone', 'password', 'pay_password', 'nickname', 'nickname_updated_at', 'avatar',
        'real_name', 'id_card', 'id_card_last4', 'id_card_hash', 'is_real_name', 'is_minor',
        'real_name_time', 'role', 'admin_role_id', 'credit_score', 'credit_level',
        'balance', 'frozen_amount', 'status', 'last_login_time',
        'last_login_ip', 'register_source', 'inviter_id', 'is_delete',
        'positive_rate',
    ];

    protected $hidden = [
        'password', 'pay_password', 'id_card', 'id_card_last4', 'id_card_hash',
        'real_name', 'last_login_ip',
    ];

    protected $casts = [
        'is_real_name' => 'integer',
        'is_minor' => 'integer',
        'role' => 'integer',
        'credit_score' => 'decimal:2',
        'credit_level' => 'integer',
        'balance' => 'decimal:2',
        'frozen_amount' => 'decimal:2',
        'status' => 'integer',
        'is_delete' => 'integer',
        'positive_rate' => 'decimal:2',
    ];

    public function accounts()
    {
        return $this->hasMany(Account::class, 'seller_id');
    }

    public function ordersAsBuyer()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function ordersAsSeller()
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function creditLogs()
    {
        return $this->hasMany(CreditLog::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdraw::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function adminRole()
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function getIsBuyerAttribute()
    {
        return $this->role == 1;
    }

    public function getIsSellerAttribute()
    {
        return $this->role == 2;
    }

    public function getIsAdminAttribute()
    {
        return $this->role == 3;
    }

    public function getRoleTextAttribute()
    {
        switch ($this->role) {
            case 1: return '买家';
            case 2: return '卖家';
            case 3: return '管理员';
            default: return '未知';
        }
    }

    public function getStatusTextAttribute()
    {
        switch ($this->status) {
            case 1: return '正常';
            case 2: return '冻结';
            case 3: return '封禁';
            default: return '未知';
        }
    }
}
