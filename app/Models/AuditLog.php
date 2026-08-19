<?php

namespace App\Models;

class AuditLog extends BaseModel
{
    protected $table = 't_audit_log';

    // 该表无 update_time 字段，禁用更新时间戳
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'username', 'module', 'action',
        'target_type', 'target_id', 'detail', 'ip', 'user_agent',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'target_id' => 'integer',
    ];

    /**
     * 覆盖父类的 scopeActive，t_audit_log 无 is_delete 字段
     */
    public function scopeActive($query)
    {
        return $query;
    }
}
