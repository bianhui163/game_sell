<?php

namespace App\Models;

class Review extends BaseModel
{
    protected $table = 't_review';

    protected $fillable = [
        'order_id', 'order_no', 'account_id', 'reviewer_id', 'reviewee_id',
        'score', 'item_score', 'content', 'images', 'reply', 'reply_time',
        'append_content', 'append_time', 'status',
    ];

    protected $casts = [
        'item_score' => 'array',
        'images' => 'array',
        'score' => 'integer',
        'status' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee()
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }
}
