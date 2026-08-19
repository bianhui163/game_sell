<?php

namespace App\Models;

class UserSecuritySetting extends BaseModel
{
    protected $table = 't_user_security_setting';

    protected $fillable = [
        'user_id', 'device_lock', 'remote_alert',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'device_lock' => 'integer',
        'remote_alert' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
