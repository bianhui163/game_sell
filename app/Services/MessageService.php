<?php

namespace App\Services;

use App\Jobs\SendNotificationJob;
use App\Models\Message;

class MessageService
{
    public function send(int $userId, int $userType, string $title, string $content, int $type = 1, ?string $linkType = null, ?string $linkValue = null): Message
    {
        // 同步写库保证接口立即可查；同时可扩展为纯异步
        $message = Message::create([
            'user_id' => $userId,
            'user_type' => $userType,
            'title' => $title,
            'content' => $content,
            'type' => $type,
            'link_type' => $linkType,
            'link_value' => $linkValue,
        ]);

        return $message;
    }

    /**
     * 异步发送站内信（用于批量/超时提醒等非即时场景）
     */
    public function sendAsync(int $userId, int $userType, string $title, string $content, int $type = 1, ?string $linkType = null, ?string $linkValue = null): void
    {
        SendNotificationJob::dispatch($userId, $userType, $title, $content, $type, $linkType, $linkValue);
    }

    public function sendSystem(int $userId, int $userType, string $title, string $content): Message
    {
        return $this->send($userId, $userType, $title, $content, 1);
    }

    public function sendOrder(int $userId, int $userType, string $title, string $content, $orderId): Message
    {
        return $this->send($userId, $userType, $title, $content, 2, 'order', (string) $orderId);
    }

    public function sendOrderAsync(int $userId, int $userType, string $title, string $content, $orderId): void
    {
        $this->sendAsync($userId, $userType, $title, $content, 2, 'order', (string) $orderId);
    }

    public function listMessages(int $userId, array $filters, int $perPage = 20)
    {
        $query = Message::where('user_id', $userId);

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['is_read'])) {
            $query->where('is_read', $filters['is_read']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function markAsRead(int $messageId, int $userId): bool
    {
        $message = Message::where('id', $messageId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $message->is_read = 1;
        $message->read_time = now();
        return $message->save();
    }

    public function markAllAsRead(int $userId): int
    {
        return Message::where('user_id', $userId)
            ->where('is_read', 0)
            ->update(['is_read' => 1, 'read_time' => now()]);
    }

    public function getUnreadCount(int $userId): int
    {
        return Message::where('user_id', $userId)
            ->where('is_read', 0)
            ->count();
    }
}
