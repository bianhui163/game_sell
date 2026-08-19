<?php

namespace App\Models;

class Account extends BaseModel
{
    protected $table = 't_account';

    protected $hidden = ['password'];

    protected $fillable = [
        'seller_id', 'game_id', 'game_name', 'server_name', 'role_name',
        'password', 'rank', 'level', 'description', 'price', 'origin_price',
        'cover_image', 'images', 'bind_phone', 'bind_email', 'bind_real_name',
        'can_bind_desc', 'sale_status', 'audit_status', 'audit_remark',
        'sales_count', 'view_count', 'is_top', 'top_expire_time',
        'inspect_status', 'inspect_report_id', 'is_delete',
    ];

    protected $casts = [
        'images' => 'array',
        'bind_phone' => 'integer',
        'bind_email' => 'integer',
        'bind_real_name' => 'integer',
        'sale_status' => 'integer',
        'audit_status' => 'integer',
        'is_top' => 'integer',
        'inspect_status' => 'integer',
        'price' => 'decimal:2',
        'origin_price' => 'decimal:2',
        'sales_count' => 'integer',
        'view_count' => 'integer',
        'is_delete' => 'integer',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function inspectReport()
    {
        return $this->belongsTo(InspectReport::class, 'inspect_report_id');
    }

    public function getSaleStatusTextAttribute()
    {
        switch ($this->sale_status) {
            case 1: return '审核中';
            case 2: return '已上架';
            case 3: return '已下架';
            case 4: return '已锁定';
            case 5: return '已出售';
            case 6: return '审核驳回';
            case 7: return '违规下架';
            default: return '未知';
        }
    }

    public function getAuditStatusTextAttribute()
    {
        switch ($this->audit_status) {
            case 0: return '待审';
            case 1: return '通过';
            case 2: return '驳回';
            default: return '未知';
        }
    }

    public function getInspectStatusTextAttribute()
    {
        switch ($this->inspect_status) {
            case 0: return '未验';
            case 1: return '通过';
            case 2: return '不符';
            default: return '未知';
        }
    }

    public function scopeOnSale($query)
    {
        return $query->where('sale_status', 2);
    }

    public function scopeAuditPending($query)
    {
        return $query->where('audit_status', 0);
    }

    public function scopeByGame($query, $gameId)
    {
        return $query->where('game_id', $gameId);
    }

    public function scopePriceBetween($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }
}
