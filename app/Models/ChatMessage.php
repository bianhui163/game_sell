<?php

namespace App\Models;

class ChatMessage extends BaseModel
{
    protected $table = 't_chat_message';

    protected $fillable = [
        'session_id', 'sender_id', 'content', 'type', 'is_read',
    ];

    protected $casts = [
        'session_id' => 'integer',
        'sender_id' => 'integer',
        'is_read' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(ChatSession::class, 'session_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
