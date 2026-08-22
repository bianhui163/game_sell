<?php

return [
    /*
    |--------------------------------------------------------------------------
    | 支付配置（兼容旧 .env 变量名）
    |--------------------------------------------------------------------------
    */

    'mode' => env('PAYMENT_MODE', 'mock'),

    'order' => [
        'expire_minutes' => (int) env('PAYMENT_ORDER_EXPIRE', 30),
        'auto_cancel' => true,
    ],

    'fee' => [
        'wechat' => 0.006,
        'alipay' => 0.006,
    ],

    'wechat' => [
        'app_id' => env('WECHAT_PAY_APP_ID', env('PAY_WX_APPID', env('WX_APPID', ''))),
        'mch_id' => env('WECHAT_PAY_MCH_ID', env('PAY_WX_MCHID', '')),
        'key' => env('WECHAT_PAY_KEY', env('PAY_WX_API_KEY', '')),
        'cert_path' => env('WECHAT_PAY_CERT_PATH', ''),
        'key_path' => env('WECHAT_PAY_KEY_PATH', ''),
        'serial_no' => env('WECHAT_PAY_SERIAL_NO', ''),
        'notify_url' => env('WECHAT_PAY_NOTIFY_URL', ''),
        'sandbox' => filter_var(env('WECHAT_PAY_SANDBOX', false), FILTER_VALIDATE_BOOLEAN),
        'platform_serial' => env('WECHAT_PAY_PLATFORM_SERIAL', ''),
        'platform_public_key' => env('WECHAT_PAY_PLATFORM_PUBLIC_KEY', ''),
    ],

    'alipay' => [
        'app_id' => env('ALIPAY_APP_ID', env('PAY_ALI_APP_ID', env('ALI_APPID', ''))),
        'private_key' => env('ALIPAY_PRIVATE_KEY', env('PAY_ALI_PRIVATE_KEY', env('ALI_PRIVATE_KEY', ''))),
        'public_key' => env('ALIPAY_PUBLIC_KEY', env('PAY_ALI_PUBLIC_KEY', env('ALI_PUBLIC_KEY', ''))),
        'notify_url' => env('ALIPAY_NOTIFY_URL', ''),
        'return_url' => env('ALIPAY_RETURN_URL', ''),
        'gateway' => env('ALIPAY_GATEWAY', 'https://openapi.alipay.com/gateway.do'),
        'sandbox' => filter_var(env('ALIPAY_SANDBOX', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'mock_secret' => env('PAYMENT_MOCK_SECRET', 'game_sell_mock_pay'),

    // 是否允许直接加余额的测试充值（生产必须 false）
    'allow_test_recharge' => filter_var(env('ALLOW_TEST_RECHARGE', false), FILTER_VALIDATE_BOOLEAN),
];
