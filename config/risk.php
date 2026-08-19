<?php

return [
    /*
    |--------------------------------------------------------------------------
    | 风控配置
    |--------------------------------------------------------------------------
    |
    | 配置风控系统参数和规则
    |
    */

    // 信用分配置
    'credit' => [
        'initial_score' => 100,             // 初始信用分
        'min_score' => 0,                    // 最低分
        'max_score' => 200,                  // 最高分
        'freeze_threshold' => 60,            // 冻结阈值
        'warning_threshold' => 70,           // 预警阈值
        'restore_days' => 30,                // 恢复周期（天）
        'restore_points' => 2,               // 恢复分数
    ],

    // 信用分规则
    'credit_rules' => [
        'add' => [
            'transaction_complete' => 0.5,      // 交易完成
            'good_review' => 0.2,               // 获得好评
            'excellent_service' => 1.0,         // 优质服务
            'no_violation_30days' => 2.0,       // 连续30天无违规
        ],
        'subtract' => [
            'bad_review' => -1.0,               // 获得差评
            'appeal_failed' => -5.0,            // 仲裁败诉
            'account_recovered' => -10.0,       // 账号找回
            'fake_description' => -5.0,         // 虚假描述
            'malicious_behavior' => -20.0,      // 恶意刷单
            'transaction_violation' => -3.0,    // 交易违约
        ],
    ],

    // 交易限制
    'transaction_limits' => [
        'new_user_large_amount' => [
            'days' => 7,                        // 注册天数
            'amount' => 1000,                   // 金额阈值
            'action' => 'review',               // 处理方式: review, block
        ],
        'high_frequency' => [
            'hours' => 24,                      // 时间窗口（小时）
            'count' => 10,                       // 订单数量
            'action' => 'block',
        ],
        'large_amount' => [
            'amount' => 5000,                   // 大额交易阈值
            'action' => 'review',
        ],
    ],

    // 黑名单配置
    'blacklist' => [
        'auto_expire' => 90,                // 自动过期天数（0表示永久）
        'types' => ['user', 'device', 'ip', 'account'],    // 黑名单类型
    ],

    // 异常检测
    'abnormal_detection' => [
        'refund_rate_threshold' => 0.3,     // 退款率阈值
        'different_ip_threshold' => 1,      // 异地交易IP差异阈值
        'related_account_threshold' => 3,   // 关联账号数量阈值
    ],

    // 未成年人保护
    'minor_protection' => [
        'enabled' => true,
        'high_value_threshold' => 1000,     // 高价值账号金额阈值
        'max_daily_amount' => 500,           // 每日最大交易金额
    ],
];