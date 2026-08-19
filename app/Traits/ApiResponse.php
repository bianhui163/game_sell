<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait ApiResponse
{
    protected function success($data = null, string $message = 'success', int $code = 200)
    {
        return response()->json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'timestamp' => time(),
        ]);
    }

    protected function successPaginate($paginator, string $message = 'success')
    {
        return response()->json([
            'code' => 200,
            'message' => $message,
            'data' => [
                'list' => $paginator->items(),
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'page_size' => $paginator->perPage(),
            ],
            'timestamp' => time(),
        ]);
    }

    protected function error(string $message = 'error', int $code = 400, int $httpCode = 200)
    {
        Log::warning('API Error', ['code' => $code, 'message' => $message, 'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)]);

        return response()->json([
            'code' => $code,
            'message' => $message,
            'data' => null,
            'timestamp' => time(),
        ], $httpCode);
    }

    protected function errorWithData(string $message, $data = null, int $code = 400)
    {
        return response()->json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'timestamp' => time(),
        ]);
    }
}
