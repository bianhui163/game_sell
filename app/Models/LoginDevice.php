<?php

namespace App\Models;

class LoginDevice extends BaseModel
{
    protected $table = 't_login_device';

    protected $fillable = [
        'user_id', 'device_name', 'ip', 'last_login_time', 'is_current',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'is_current' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
