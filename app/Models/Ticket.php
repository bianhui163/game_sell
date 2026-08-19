<?php

namespace App\Models;

class Ticket extends BaseModel
{
    protected $table = 't_ticket';

    protected $fillable = [
        'ticket_no', 'user_id', 'title', 'content', 'type', 'priority',
        'status', 'handler_id', 'handle_time', 'close_time', 'close_remark',
    ];

    protected $casts = [
        'type' => 'integer',
        'priority' => 'integer',
        'status' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handler_id');
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class, 'ticket_id');
    }

    public static function getTypeText($type)
    {
        $map = [1 => '咨询', 2 => '投诉', 3 => '建议', 4 => '故障', 5 => '其他'];
        return $map[$type] ?? '未知';
    }

    public static function getPriorityText($priority)
    {
        $map = [1 => '低', 2 => '中', 3 => '高', 4 => '紧急'];
        return $map[$priority] ?? '未知';
    }

    public static function getPriorityTagType($priority)
    {
        $map = [1 => 'info', 2 => '', 3 => 'warning', 4 => 'danger'];
        return $map[$priority] ?? 'info';
    }

    public static function getStatusText($status)
    {
        $map = [0 => '待处理', 1 => '处理中', 2 => '已关闭', 3 => '已解决'];
        return $map[$status] ?? '未知';
    }

    public static function getStatusTagType($status)
    {
        $map = [0 => 'danger', 1 => 'warning', 2 => 'info', 3 => 'success'];
        return $map[$status] ?? 'info';
    }
}
