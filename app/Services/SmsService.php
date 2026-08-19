<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\SysConfig;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SmsService
{
    /**
     * 获取短信配置
     */
    protected function getConfig(string $key, string $default = ''): string
    {
        $config = SysConfig::where('key', $key)->first();
        if ($config) {
            return (string) $config->value;
        }
        $map = [
            'sms_provider' => 'sms.default',
            'sms_aliyun_access_key_id' => 'sms.aliyun.access_key_id',
            'sms_aliyun_access_key_secret' => 'sms.aliyun.access_key_secret',
            'sms_aliyun_sign_name' => 'sms.aliyun.sign_name',
            'sms_aliyun_template_code' => 'sms.aliyun.template_code.verify_code',
            'sms_tencent_secret_id' => 'sms.tencent.secret_id',
            'sms_tencent_secret_key' => 'sms.tencent.secret_key',
            'sms_tencent_sign_name' => 'sms.tencent.sign_name',
            'sms_tencent_template_id' => 'sms.tencent.template_id.verify_code',
            'sms_tencent_sdk_app_id' => 'sms.tencent.sdk_app_id',
        ];
        if (isset($map[$key])) {
            return (string) config($map[$key], $default);
        }
        return $default;
    }

    /**
     * 发送短信验证码（码先入缓存，运营商发送走队列）
     */
    public function sendVerifyCode(string $phone, string $scene = 'login'): array
    {
        if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
            throw new \Exception('手机号格式不正确');
        }

        $interval = (int) config('sms.verify_code.limit_interval', 60);
        $dailyLimit = (int) config('sms.verify_code.limit_per_day', 10);
        $expire = (int) config('sms.verify_code.expire', 300);

        $cacheKey = "sms_limit_{$phone}";
        if (Cache::has($cacheKey)) {
            throw new \Exception("验证码已发送，请{$interval}秒后重试");
        }

        $dailyKey = "sms_daily_{$phone}_" . date('Ymd');
        $dailyCount = Cache::get($dailyKey, 0);
        if ($dailyCount >= $dailyLimit) {
            throw new \Exception('今日发送次数已达上限');
        }

        $length = (int) config('sms.verify_code.length', 6);
        $code = str_pad((string) mt_rand(0, (int) str_repeat('9', $length)), $length, '0', STR_PAD_LEFT);
        $verifyKey = "sms_code_{$phone}_{$scene}";
        Cache::put($verifyKey, $code, $expire);
        Cache::put($cacheKey, $interval, $interval);
        Cache::put($dailyKey, $dailyCount + 1, 86400);

        SendSmsJob::dispatch($phone, 'verify_deliver', [
            'code' => $code,
            'scene' => $scene,
        ]);

        return [
            'message' => '验证码发送成功',
            'expire' => $expire,
            'code' => (
                config('app.debug')
                && config('app.env') !== 'production'
                && config('sms.verify_code.expose_in_response', true)
            ) ? $code : null,
        ];
    }

    /**
     * 真正调用运营商发送验证码（由 Job 调用）
     */
    public function deliverVerifyCode(string $phone, string $code, string $scene = 'login'): bool
    {
        $provider = $this->getConfig('sms_provider', 'aliyun');
        $sent = false;

        if ($provider === 'aliyun') {
            $sent = $this->sendViaAliyun($phone, $code);
        } elseif ($provider === 'tencent') {
            $sent = $this->sendViaTencent($phone, $code);
        }

        if ($sent) {
            Log::info('短信验证码发送成功', [
                'phone' => $phone,
                'scene' => $scene,
                'provider' => $provider,
            ]);
        } else {
            Log::warning('短信验证码调用失败或未配置，已仅记录到日志', [
                'phone' => $phone,
                'scene' => $scene,
                'provider' => $provider,
                'code' => config('app.debug') ? $code : '***',
            ]);
        }

        return $sent;
    }

    public function verifyCode(string $phone, string $code, string $scene = 'login'): bool
    {
        $verifyKey = "sms_code_{$phone}_{$scene}";
        $storedCode = Cache::get($verifyKey);

        if (!$storedCode) {
            throw new \Exception('验证码已过期');
        }
        if ($storedCode !== $code) {
            throw new \Exception('验证码不正确');
        }
        Cache::forget($verifyKey);
        return true;
    }

    public function sendNotification(string $phone, string $templateCode, array $params = []): bool
    {
        if (!config('platform.sms_notify_enabled')) {
            Log::info('短信通知已关闭（SMS_NOTIFY_ENABLED=false）', compact('phone', 'templateCode'));
            return false;
        }

        SendSmsJob::dispatch($phone, 'notification', [
            'template' => $templateCode,
            'params' => $params,
        ]);
        return true;
    }

    public function sendNotificationSync(string $phone, string $templateCode, array $params = []): bool
    {
        if (!$templateCode) {
            $templateCode = $this->defaultNotificationTemplate();
        }

        $provider = $this->getConfig('sms_provider', 'aliyun');
        $sent = false;

        if ($provider === 'aliyun') {
            $sent = $this->sendAliyunNotification($phone, $templateCode, $params);
        } elseif ($provider === 'tencent') {
            $sent = $this->sendTencentNotification($phone, $templateCode, $params);
        }

        Log::info('发送通知短信', [
            'phone' => $phone,
            'template' => $templateCode,
            'params' => $params,
            'provider' => $provider,
            'sent' => $sent,
        ]);

        return $sent;
    }

    protected function defaultNotificationTemplate(): string
    {
        $provider = $this->getConfig('sms_provider', 'aliyun');
        if ($provider === 'tencent') {
            return (string) config('sms.tencent.template_id.notification', '');
        }
        return (string) config('sms.aliyun.template_code.notification', '');
    }

    protected function sendViaAliyun(string $phone, string $code): bool
    {
        return $this->sendAliyunTemplate($phone, $this->getConfig('sms_aliyun_template_code'), ['code' => $code], false);
    }

    protected function sendAliyunNotification(string $phone, string $templateCode, array $params): bool
    {
        return $this->sendAliyunTemplate($phone, $templateCode, $params, true);
    }

    /**
     * 阿里云通用 SendSms
     */
    protected function sendAliyunTemplate(string $phone, string $templateCode, array $templateParams, bool $allowDryRun = false): bool
    {
        $accessKeyId = $this->getConfig('sms_aliyun_access_key_id');
        $accessKeySecret = $this->getConfig('sms_aliyun_access_key_secret');
        $signName = $this->getConfig('sms_aliyun_sign_name');

        if (!$accessKeyId || !$accessKeySecret || !$signName || !$templateCode) {
            if ($allowDryRun && config('sms.notification.dry_run')) {
                Log::info('阿里云短信 dry-run（未配置密钥或模板）', [
                    'phone' => $phone,
                    'template' => $templateCode,
                    'params' => $templateParams,
                ]);
                return true;
            }
            return false;
        }

        try {
            $params = [
                'AccessKeyId' => $accessKeyId,
                'Action' => 'SendSms',
                'Format' => 'JSON',
                'PhoneNumbers' => $phone,
                'SignName' => $signName,
                'TemplateCode' => $templateCode,
                'TemplateParam' => json_encode($templateParams, JSON_UNESCAPED_UNICODE),
                'Version' => '2017-05-25',
                'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
                'SignatureMethod' => 'HMAC-SHA1',
                'SignatureVersion' => '1.0',
                'SignatureNonce' => uniqid(),
            ];

            ksort($params);
            $canonicalQueryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            $stringToSign = 'GET&' . rawurlencode('/') . '&' . rawurlencode($canonicalQueryString);
            $signature = base64_encode(hash_hmac('sha1', $stringToSign, $accessKeySecret . '&', true));
            $params['Signature'] = $signature;

            $url = 'https://dysmsapi.aliyuncs.com/?' . http_build_query($params);
            $response = file_get_contents($url);
            $result = json_decode($response, true);

            return isset($result['Code']) && $result['Code'] === 'OK';
        } catch (\Exception $e) {
            Log::error('阿里云短信发送失败', ['error' => $e->getMessage(), 'phone' => $phone]);
            return false;
        }
    }

    protected function sendViaTencent(string $phone, string $code): bool
    {
        return $this->sendTencentTemplate($phone, $this->getConfig('sms_tencent_template_id'), [$code], false);
    }

    protected function sendTencentNotification(string $phone, string $templateCode, array $params): bool
    {
        $paramSet = array_values(array_map('strval', $params));
        return $this->sendTencentTemplate($phone, $templateCode, $paramSet, true);
    }

    protected function sendTencentTemplate(string $phone, string $templateId, array $templateParamSet, bool $allowDryRun = false): bool
    {
        $secretId = $this->getConfig('sms_tencent_secret_id');
        $secretKey = $this->getConfig('sms_tencent_secret_key');
        $signName = $this->getConfig('sms_tencent_sign_name');
        $sdkAppId = $this->getConfig('sms_tencent_sdk_app_id');

        if (!$secretId || !$secretKey || !$signName || !$templateId || !$sdkAppId) {
            if ($allowDryRun && config('sms.notification.dry_run')) {
                Log::info('腾讯云短信 dry-run（未配置密钥或模板）', [
                    'phone' => $phone,
                    'template' => $templateId,
                    'params' => $templateParamSet,
                ]);
                return true;
            }
            return false;
        }

        try {
            $endpoint = 'sms.tencentcloudapi.com';
            $service = 'sms';
            $version = '2021-01-11';
            $action = 'SendSms';
            $region = 'ap-guangzhou';
            $timestamp = time();
            $date = gmdate('Y-m-d', $timestamp);

            $payload = json_encode([
                'PhoneNumberSet' => ['+86' . $phone],
                'SmsSdkAppId' => $sdkAppId,
                'SignName' => $signName,
                'TemplateId' => $templateId,
                'TemplateParamSet' => $templateParamSet,
            ]);

            $hashedPayload = hash('sha256', $payload);
            $canonicalRequest = "POST\n/\n\ncontent-type:application/json\nhost:{$endpoint}\n\ncontent-type;host\n{$hashedPayload}";
            $credentialScope = "{$date}/{$service}/tc3_request";
            $stringToSign = "TC3-HMAC-SHA256\n{$timestamp}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

            $secretDate = hash_hmac('sha256', $date, 'TC3' . $secretKey, true);
            $secretService = hash_hmac('sha256', $service, $secretDate, true);
            $secretSigning = hash_hmac('sha256', 'tc3_request', $secretService, true);
            $signature = hash_hmac('sha256', $stringToSign, $secretSigning);

            $authorization = "TC3-HMAC-SHA256 Credential={$secretId}/{$credentialScope}, SignedHeaders=content-type;host, Signature=" . bin2hex($signature);

            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => [
                        'Content-Type: application/json',
                        "Host: {$endpoint}",
                        "X-TC-Action: {$action}",
                        "X-TC-Version: {$version}",
                        "X-TC-Timestamp: {$timestamp}",
                        "X-TC-Region: {$region}",
                        "Authorization: {$authorization}",
                    ],
                    'content' => $payload,
                ],
            ]);

            $response = file_get_contents("https://{$endpoint}", false, $context);
            $result = json_decode($response, true);

            return isset($result['Response']['SendStatusSet'][0]['Code']) && $result['Response']['SendStatusSet'][0]['Code'] === 'Ok';
        } catch (\Exception $e) {
            Log::error('腾讯云短信发送失败', ['error' => $e->getMessage(), 'phone' => $phone]);
            return false;
        }
    }
}
