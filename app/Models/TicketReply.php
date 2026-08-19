<?php

namespace App\Models;

class TicketReply extends BaseModel
{
    protected $table = 't_ticket_reply';

    // 该表无 update_time 字段，禁用更新时间戳
    const UPDATED_AT = null;

    protected $fillable = [
        'ticket_id', 'user_id', 'content', 'is_admin',
    ];

    protected $casts = [
        'is_admin' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
