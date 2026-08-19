<?php

namespace App\Models;

class Favorite extends BaseModel
{
    protected $table = 't_favorite';

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'account_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}