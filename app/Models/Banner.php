<?php

namespace App\Models;

class Banner extends BaseModel
{
    protected $table = 'sys_banner';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'title', 'image', 'link_type', 'link_value', 'sort', 'position',
        'status', 'start_time', 'end_time',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => 'integer',
    ];

    public function getStatusTextAttribute()
    {
        return $this->status ? '启用' : '禁用';
    }

    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    public function scopePosition($query, $position)
    {
        return $query->where('position', $position);
    }

    public function scopeActiveNow($query)
    {
        return $query->where('status', 1)
            ->where(function ($q) {
                $q->whereNull('start_time')
                  ->orWhere('start_time', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_time')
                  ->orWhere('end_time', '>=', now());
            });
    }
}
