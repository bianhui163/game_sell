<?php

namespace App\Models;

class Message extends BaseModel
{
    protected $table = 't_message';
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_type', 'title', 'content', 'type',
        'link_type', 'link_value', 'is_read', 'read_time', 'sms_sent',
    ];

    protected $casts = [
        'user_type' => 'integer',
        'type' => 'integer',
        'is_read' => 'integer',
        'sms_sent' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeTextAttribute()
    {
        switch ($this->type) {
            case 1: return '系统通知';
            case 2: return '订单通知';
            case 3: return '申诉通知';
            case 4: return '营销通知';
            default: return '未知';
        }
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', 0);
    }

    public function scopeByUser($query, $userId, $userType = null)
    {
        $q = $query->where('user_id', $userId);
        if ($userType !== null) {
            $q->where('user_type', $userType);
        }
        return $q;
    }
}
