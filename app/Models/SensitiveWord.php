<?php

namespace App\Models;

class SensitiveWord extends BaseModel
{
    protected $table = 't_sensitive_word';

    protected $fillable = [
        'word', 'category', 'replacement', 'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
