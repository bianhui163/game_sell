<?php

namespace App\Models;

class Game extends BaseModel
{
    protected $table = 'sys_game';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'parent_id', 'name', 'icon', 'sort', 'status',
        'required_fields', 'price_range', 'commission_rate',
    ];

    protected $casts = [
        'required_fields' => 'array',
        'price_range' => 'array',
        'status' => 'integer',
        'sort' => 'integer',
        'commission_rate' => 'decimal:4',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function getStatusTextAttribute()
    {
        return $this->status ? '启用' : '禁用';
    }

    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    public function scopeParent($query)
    {
        return $query->where('parent_id', 0);
    }
}
