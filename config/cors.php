<?php

$origins = array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*')))));

// 生产环境禁止 *：未配置时回退到 APP_URL
if (env('APP_ENV') === 'production') {
    $origins = array_values(array_filter($origins, static function ($origin) {
        return $origin !== '' && $origin !== '*';
    }));
    if ($origins === []) {
        $appUrl = rtrim((string) env('APP_URL', ''), '/');
        if ($appUrl !== '') {
            $origins = [$appUrl];
        }
    }
}

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // 生产请设为具体域名，逗号分隔；生产环境会自动剔除 *
    // 示例：CORS_ALLOWED_ORIGINS=https://www.example.com,https://admin.example.com
    'allowed_origins' => $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => filter_var(env('CORS_SUPPORTS_CREDENTIALS', false), FILTER_VALIDATE_BOOLEAN),

];
