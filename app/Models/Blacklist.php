<?php

namespace App\Models;

class Blacklist extends BaseModel
{
    protected $table = 't_blacklist';

    protected $fillable = [
        'type', 'value', 'reason', 'status', 'expire_time', 'operator_id',
    ];

    protected $casts = [
        'type' => 'integer',
        'status' => 'integer',
    ];

    const TYPE_USER = 1;
    const TYPE_IP = 2;
    const TYPE_DEVICE = 3;
    const TYPE_ACCOUNT = 4;

    public static function getTypeText($type)
    {
        $map = [
            self::TYPE_USER => '用户',
            self::TYPE_IP => 'IP',
            self::TYPE_DEVICE => '设备',
            self::TYPE_ACCOUNT => '账号',
        ];
        return $map[$type] ?? '未知';
    }
}
