<?php

namespace App\Models;

class Announcement extends BaseModel
{
    protected $table = 't_announcement';

    protected $fillable = [
        'title', 'content', 'type', 'status', 'is_top',
        'start_time', 'end_time', 'view_count', 'sort', 'admin_id',
    ];

    protected $casts = [
        'status' => 'integer',
        'is_top' => 'integer',
        'view_count' => 'integer',
        'sort' => 'integer',
        'admin_id' => 'integer',
    ];

    public function scopeActive($query)
    {
        $now = now();
        return $query->where('status', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('start_time')->orWhere('start_time', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_time')->orWhere('end_time', '>=', $now);
            });
    }
}
