<?php

namespace App\Models;

class CreditLog extends BaseModel
{
    protected $table = 't_credit_log';

    protected $fillable = [
        'user_id', 'rule_id', 'rule_name', 'change_value', 'before_score',
        'after_score', 'biz_type', 'biz_id', 'operator', 'remark',
    ];

    protected $casts = [
        'change_value' => 'decimal:2',
        'before_score' => 'decimal:2',
        'after_score' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
