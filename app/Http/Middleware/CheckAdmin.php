<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAdmin
{
    /**
     * 检查用户是否为管理员
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user()) {
            return response()->json([
                'code' => 401,
                'message' => '未登录',
                'data' => null
            ], 401);
        }

        if ($request->user()->role !== 3) {
            return response()->json([
                'code' => 403,
                'message' => '无权访问，需要管理员权限',
                'data' => null
            ], 403);
        }

        if ($request->user()->status !== 1) {
            return response()->json([
                'code' => 403,
                'message' => '管理员账号已被冻结或封禁',
                'data' => null
            ], 403);
        }

        return $next($request);
    }
}