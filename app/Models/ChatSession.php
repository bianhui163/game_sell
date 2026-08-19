<?php

namespace App\Models;

class ChatSession extends BaseModel
{
    protected $table = 't_chat_session';

    protected $fillable = [
        'buyer_id', 'seller_id', 'order_id', 'last_message', 'last_time',
    ];

    protected $casts = [
        'buyer_id' => 'integer',
        'seller_id' => 'integer',
        'order_id' => 'integer',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'session_id');
    }
}
