<?php

namespace App\Models;

class LoginLog extends BaseModel
{
    protected $table = 't_login_log';

    protected $fillable = [
        'user_id', 'ip', 'device', 'location', 'status', 'login_time',
    ];

    protected $casts = [
        'user_id' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
