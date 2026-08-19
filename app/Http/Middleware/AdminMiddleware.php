<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || $user->role != 3) {
            return response()->json([
                'code' => 403,
                'message' => '无权限访问',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        if ($user->status != 1) {
            return response()->json([
                'code' => 403,
                'message' => '账号已被冻结',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        return $next($request);
    }
}
