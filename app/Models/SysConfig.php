<?php

namespace App\Models;

class SysConfig extends BaseModel
{
    protected $table = 'sys_config';

    protected $hidden = ['value'];

    protected $fillable = [
        'key', 'value', 'group', 'description',
    ];

    // 默认配置项
    public static function getDefaultConfigs()
    {
        return [
            // 站点配置
            'site_name' => ['value' => '游戏账号交易平台', 'group' => 'site', 'description' => '站点名称'],
            'site_icp' => ['value' => '', 'group' => 'site', 'description' => 'ICP备案号'],
            'site_logo' => ['value' => '', 'group' => 'site', 'description' => '站点LOGO URL'],
            'site_phone' => ['value' => '', 'group' => 'site', 'description' => '客服电话'],
            'site_wechat' => ['value' => '', 'group' => 'site', 'description' => '客服微信号'],
            'site_email' => ['value' => '', 'group' => 'site', 'description' => '商务邮箱'],
            'site_qq' => ['value' => '', 'group' => 'site', 'description' => '客服QQ'],
            'site_address' => ['value' => '', 'group' => 'site', 'description' => '公司地址'],
            'site_service_hours' => ['value' => '9:00 - 22:00', 'group' => 'site', 'description' => '客服在线时段'],

            // 费率配置
            'commission_rate' => ['value' => '0.08', 'group' => 'finance', 'description' => '平台佣金比例（0-1）'],
            'inspect_fee' => ['value' => '9.90', 'group' => 'finance', 'description' => '验号服务费（元）'],
            'compensate_7d_rate' => ['value' => '0.03', 'group' => 'finance', 'description' => '7天包赔费率'],
            'compensate_15d_rate' => ['value' => '0.05', 'group' => 'finance', 'description' => '15天包赔费率'],
            'withdraw_fee' => ['value' => '0.00', 'group' => 'finance', 'description' => '提现手续费（元/笔）'],
            'min_withdraw_amount' => ['value' => '50', 'group' => 'finance', 'description' => '最低提现金额（元）'],

            // 短信配置（阿里云）
            'sms_provider' => ['value' => 'aliyun', 'group' => 'sms', 'description' => '短信服务商：aliyun/tencent'],
            'sms_aliyun_access_key_id' => ['value' => '', 'group' => 'sms', 'description' => '阿里云AccessKeyId'],
            'sms_aliyun_access_key_secret' => ['value' => '', 'group' => 'sms', 'description' => '阿里云AccessKeySecret'],
            'sms_aliyun_sign_name' => ['value' => '', 'group' => 'sms', 'description' => '阿里云短信签名'],
            'sms_aliyun_template_code' => ['value' => '', 'group' => 'sms', 'description' => '阿里云验证码模板CODE'],
            // 短信配置（腾讯云）
            'sms_tencent_secret_id' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云SecretId'],
            'sms_tencent_secret_key' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云SecretKey'],
            'sms_tencent_sign_name' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云短信签名'],
            'sms_tencent_template_id' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云验证码模板ID'],
            'sms_tencent_app_id' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云短信应用ID'],
            'sms_tencent_sdk_app_id' => ['value' => '', 'group' => 'sms', 'description' => '腾讯云SDKAppId'],

            // 支付配置（微信支付）
            'pay_wechat_app_id' => ['value' => '', 'group' => 'pay', 'description' => '微信支付AppID'],
            'pay_wechat_mch_id' => ['value' => '', 'group' => 'pay', 'description' => '微信支付商户号'],
            'pay_wechat_key' => ['value' => '', 'group' => 'pay', 'description' => '微信支付API密钥'],
            'pay_wechat_secret' => ['value' => '', 'group' => 'pay', 'description' => '微信支付AppSecret'],

            // 支付配置（支付宝）
            'pay_alipay_app_id' => ['value' => '', 'group' => 'pay', 'description' => '支付宝AppID'],
            'pay_alipay_public_key' => ['value' => '', 'group' => 'pay', 'description' => '支付宝公钥'],
            'pay_alipay_private_key' => ['value' => '', 'group' => 'pay', 'description' => '支付宝应用私钥'],
            'pay_alipay_encrypt_key' => ['value' => '', 'group' => 'pay', 'description' => '支付宝AES加密密钥'],

            // 协议
            'agreement_user' => ['value' => '', 'group' => 'agreement', 'description' => '用户协议'],
            'agreement_privacy' => ['value' => '', 'group' => 'agreement', 'description' => '隐私政策'],
            'agreement_trade' => ['value' => '', 'group' => 'agreement', 'description' => '交易规则'],
        ];
    }

    public static function ensureDefaults()
    {
        $defaults = self::getDefaultConfigs();
        foreach ($defaults as $key => $config) {
            if (!self::where('key', $key)->exists()) {
                self::create([
                    'key' => $key,
                    'value' => $config['value'],
                    'group' => $config['group'],
                    'description' => $config['description'],
                ]);
            }
        }
    }

    public static function getValue(string $key, string $default = ''): string
    {
        $row = self::where('key', $key)->first();
        return $row ? (string) $row->value : $default;
    }

    /**
     * 前台可公开的站点信息（不含密钥类配置）
     */
    public static function getPublicSite(): array
    {
        self::ensureDefaults();
        $keys = [
            'site_name', 'site_icp', 'site_logo', 'site_phone', 'site_wechat',
            'site_email', 'site_qq', 'site_address', 'site_service_hours',
        ];
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = self::getValue($key, '');
        }
        return $data;
    }
}
