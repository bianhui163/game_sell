<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RateLimit
{
    /**
     * 接口频率限制中间件
     */
    public function handle(Request $request, Closure $next, $maxRequests = 60, $decayMinutes = 1)
    {
        $key = 'rate_limit_' . $request->ip() . '_' . $request->path();
        
        $requests = Cache::get($key, 0);
        
        if ($requests >= $maxRequests) {
            return response()->json([
                'code' => 429,
                'message' => '请求过于频繁，请稍后再试',
                'data' => null
            ], 429);
        }
        
        Cache::put($key, $requests + 1, $decayMinutes * 60);
        
        return $next($request);
    }
}