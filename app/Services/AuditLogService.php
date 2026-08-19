<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * 记录操作日志
     */
    public function record(int $userId, string $username, string $module, string $action, array $context = [], ?Request $request = null): void
    {
        try {
            AuditLog::create([
                'user_id' => $userId,
                'username' => $username,
                'module' => $module,
                'action' => $action,
                'target_type' => $context['target_type'] ?? null,
                'target_id' => $context['target_id'] ?? 0,
                'detail' => !empty($context['detail']) ? json_encode($context['detail'], JSON_UNESCAPED_UNICODE) : null,
                'ip' => $request ? $request->ip() : '',
                'user_agent' => $request ? substr($request->userAgent() ?? '', 0, 255) : '',
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('审计日志记录失败: ' . $e->getMessage());
        }
    }
}
