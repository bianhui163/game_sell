<?php

return [
    'default' => env('SMS_DRIVER', env('SMS_PROVIDER', 'aliyun')),

    'aliyun' => [
        'access_key_id' => env('ALIYUN_SMS_ACCESS_KEY_ID', env('SMS_ACCESS_KEY_ID', '')),
        'access_key_secret' => env('ALIYUN_SMS_ACCESS_KEY_SECRET', env('SMS_ACCESS_KEY_SECRET', '')),
        'sign_name' => env('ALIYUN_SMS_SIGN_NAME', env('SMS_SIGN_NAME', '游戏账号交易')),
        'template_code' => [
            'verify_code' => env('ALIYUN_SMS_TEMPLATE_VERIFY', env('SMS_TEMPLATE_CODE', '')),
            'notification' => env('ALIYUN_SMS_TEMPLATE_NOTIFY', ''),
        ],
        'region_id' => env('ALIYUN_SMS_REGION', 'cn-hangzhou'),
    ],

    'tencent' => [
        'secret_id' => env('TENCENT_SMS_SECRET_ID', ''),
        'secret_key' => env('TENCENT_SMS_SECRET_KEY', ''),
        'sdk_app_id' => env('TENCENT_SMS_APP_ID', ''),
        'sign_name' => env('TENCENT_SMS_SIGN_NAME', '游戏账号交易'),
        'template_id' => [
            'verify_code' => env('TENCENT_SMS_TEMPLATE_VERIFY', ''),
            'notification' => env('TENCENT_SMS_TEMPLATE_NOTIFY', ''),
        ],
    ],

    'verify_code' => [
        'length' => 6,
        'expire' => 300,
        'limit_per_day' => 10,
        'limit_interval' => 60,
        // 生产强制不回传；本地默认也不回传，调试可设 SMS_EXPOSE_CODE=true
        'expose_in_response' => (env('APP_ENV') === 'production')
            ? false
            : filter_var(env('SMS_EXPOSE_CODE', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'notification' => [
        // 无密钥时是否记 dry-run 日志并返回 true（本地联调用）
        'dry_run' => filter_var(env('SMS_NOTIFY_DRY_RUN', true), FILTER_VALIDATE_BOOLEAN),
    ],
];
