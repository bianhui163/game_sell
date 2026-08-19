<?php

namespace App\Http\Middleware;

use App\Services\RbacService;
use Closure;
use Illuminate\Http\Request;

/**
 * 管理员权限校验（需先经过 admin 中间件）
 * 用法：middleware('permission:order.operate') 或多个 permission:a,b（任一即可）
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permissions = '')
    {
        $user = $request->user();
        if (!$user || (int) $user->role !== 3) {
            return response()->json([
                'code' => 403,
                'message' => '无权访问',
                'data' => null,
            ], 403);
        }

        $need = array_values(array_filter(array_map('trim', explode(',', $permissions))));
        if (empty($need)) {
            return $next($request);
        }

        /** @var RbacService $rbac */
        $rbac = app(RbacService::class);
        if (!$rbac->hasAnyPermission($user, $need)) {
            return response()->json([
                'code' => 403,
                'message' => '无权访问：缺少权限 ' . implode(',', $need),
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
