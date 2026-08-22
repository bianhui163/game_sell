<?php

$isProduction = env('APP_ENV') === 'production';

return [
    /*
    |--------------------------------------------------------------------------
    | 平台行为开关
    |--------------------------------------------------------------------------
    */

    // 前端登录页是否展示测试账号（生产强制 false；前端另有 VITE_SHOW_DEMO_TIPS）
    'show_demo_tips' => $isProduction
        ? false
        : filter_var(env('SHOW_DEMO_TIPS', true), FILTER_VALIDATE_BOOLEAN),

    // 站内信是否同步尝试发短信通知（需配置通知模板）
    'sms_notify_enabled' => filter_var(env('SMS_NOTIFY_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // 发布账号是否因实名自动过审上架（默认否，需后台审核）
    'auto_pass_audit_on_publish' => filter_var(env('AUTO_PASS_AUDIT_ON_PUBLISH', false), FILTER_VALIDATE_BOOLEAN),
];
