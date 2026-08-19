<?php

return [
    /*
    |--------------------------------------------------------------------------
    | 平台行为开关
    |--------------------------------------------------------------------------
    */

    // 前端登录页是否展示测试账号（生产务必 false；前端另有 VITE_SHOW_DEMO_TIPS）
    'show_demo_tips' => filter_var(env('SHOW_DEMO_TIPS', true), FILTER_VALIDATE_BOOLEAN),

    // 站内信是否同步尝试发短信通知（需配置通知模板）
    'sms_notify_enabled' => filter_var(env('SMS_NOTIFY_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
];
