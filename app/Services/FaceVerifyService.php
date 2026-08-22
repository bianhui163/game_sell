<?php

namespace App\Services;

use App\Models\SysConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 实名 / 人脸核验适配器
 * 配置优先级：SysConfig(face_*) > config/face.php
 */
class FaceVerifyService
{
    protected function cfg(string $sysKey, string $configKey, $default = '')
    {
        $fromDb = SysConfig::getValue($sysKey, '');
        if ($fromDb !== '') {
            return $fromDb;
        }
        return config($configKey, $default);
    }

    public function isMockMode(): bool
    {
        $mode = strtolower((string) $this->cfg('face_mode', 'face.mode', 'mock'));
        return $mode !== 'live';
    }

    protected function ensureLiveConfigured(): void
    {
        if ($this->isMockMode()) {
            return;
        }
        $provider = $this->cfg('face_provider', 'face.provider', 'aliyun');
        if ($provider === 'aliyun') {
            if (!($this->cfg('face_aliyun_access_key_id', 'face.aliyun.access_key_id')
                && $this->cfg('face_aliyun_access_key_secret', 'face.aliyun.access_key_secret'))) {
                throw new \RuntimeException('人脸核验 live 模式未配置密钥，请在后台「人脸配置」完善或改回 mock');
            }
            if (!$this->cfg('face_aliyun_scene_id', 'face.aliyun.scene_id')) {
                throw new \RuntimeException('人脸核验 live 模式缺少场景 ID（face_aliyun_scene_id）');
            }
        }
    }

    /**
     * 发起人脸核身，返回 token / 跳转信息
     */
    public function startVerify(int $userId, string $realName, string $idCard): array
    {
        $this->ensureLiveConfigured();

        $token = 'FACE_' . Str::upper(Str::random(24));
        $idCard = strtoupper(trim($idCard));
        $realName = trim($realName);
        $payload = [
            'user_id' => $userId,
            'real_name' => $realName,
            'id_card' => $idCard,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($token), $payload, 600);

        if ($this->isMockMode()) {
            $payload['status'] = 'ready';
            $payload['mock'] = true;
            Cache::put($this->cacheKey($token), $payload, 600);

            return [
                'biz_token' => $token,
                'mode' => 'mock',
                'need_face' => false,
                'message' => '开发模式：无需活体检测，请直接提交完成实名',
                'expire' => 600,
            ];
        }

        $sceneId = (string) $this->cfg('face_aliyun_scene_id', 'face.aliyun.scene_id');
        $returnUrl = $this->buildReturnUrl($token);

        $init = $this->initAliyunFaceVerify($token, $sceneId, $realName, $idCard, $returnUrl, (string) $userId);
        $verifyUrl = $init['certify_url'] ?? $this->buildFallbackVerifyUrl($token, $sceneId, $returnUrl);

        $payload['verify_url'] = $verifyUrl;
        $payload['scene_id'] = $sceneId;
        $payload['return_url'] = $returnUrl;
        if (!empty($init['certify_id'])) {
            $payload['certify_id'] = $init['certify_id'];
        }
        Cache::put($this->cacheKey($token), $payload, 600);

        Log::info('人脸核验 live 发起', [
            'user_id' => $userId,
            'token' => $token,
            'scene_id' => $sceneId,
            'certify_id' => $init['certify_id'] ?? null,
        ]);

        return [
            'biz_token' => $token,
            'mode' => 'live',
            'need_face' => true,
            'scene_id' => $sceneId,
            'verify_url' => $verifyUrl,
            'return_url' => $returnUrl,
            'certify_id' => $init['certify_id'] ?? null,
            'message' => '请打开核验页完成人脸识别，完成后返回点击「提交认证」',
            'expire' => 600,
        ];
    }

    /**
     * 查询核验状态（供前端轮询）
     */
    public function getVerifyStatus(string $bizToken, int $userId): array
    {
        $payload = Cache::get($this->cacheKey($bizToken));
        if (!$payload) {
            throw new \Exception('核验已过期，请重新发起');
        }
        if ((int) ($payload['user_id'] ?? 0) !== $userId) {
            throw new \Exception('无权查询该核验记录');
        }

        if (!$this->isMockMode() && ($payload['status'] ?? '') !== 'passed' && !empty($payload['certify_id'])) {
            $passed = $this->describeAliyunFaceVerify(
                (string) $payload['certify_id'],
                (string) ($payload['scene_id'] ?? $this->cfg('face_aliyun_scene_id', 'face.aliyun.scene_id'))
            );
            if ($passed) {
                $payload['status'] = 'passed';
                Cache::put($this->cacheKey($bizToken), $payload, 300);
            }
        }

        return [
            'biz_token' => $bizToken,
            'mode' => $this->isMockMode() ? 'mock' : 'live',
            'status' => $payload['status'] ?? 'pending',
            'passed' => ($payload['status'] ?? '') === 'passed',
            'verify_url' => $payload['verify_url'] ?? null,
        ];
    }

    /**
     * 完成核验（mock 直接通过；live 查询阿里云或缓存状态）
     */
    public function completeVerify(string $bizToken): array
    {
        $this->ensureLiveConfigured();

        $payload = Cache::get($this->cacheKey($bizToken));
        if (!$payload) {
            throw new \Exception('核验已过期，请重新发起');
        }

        if ($this->isMockMode() || ($payload['status'] ?? '') === 'ready') {
            $payload['status'] = 'passed';
            Cache::put($this->cacheKey($bizToken), $payload, 300);
            return $payload;
        }

        if (($payload['status'] ?? '') === 'passed') {
            return $payload;
        }

        if (!$this->isMockMode() && !empty($payload['certify_id'])) {
            $passed = $this->describeAliyunFaceVerify(
                (string) $payload['certify_id'],
                (string) ($payload['scene_id'] ?? $this->cfg('face_aliyun_scene_id', 'face.aliyun.scene_id'))
            );
            if ($passed) {
                $payload['status'] = 'passed';
                Cache::put($this->cacheKey($bizToken), $payload, 300);
                return $payload;
            }
            throw new \Exception('人脸核验尚未通过，请完成活体检测后再提交');
        }

        throw new \Exception('人脸核验尚未通过，请先完成活体检测再提交');
    }

    public function markPassed(string $bizToken, array $extra = []): array
    {
        $payload = Cache::get($this->cacheKey($bizToken));
        if (!$payload) {
            throw new \Exception('核验已过期');
        }
        $payload['status'] = 'passed';
        $payload = array_merge($payload, $extra);
        Cache::put($this->cacheKey($bizToken), $payload, 300);
        return $payload;
    }

    public function getVerify(string $bizToken): ?array
    {
        return Cache::get($this->cacheKey($bizToken));
    }

    public function forget(string $bizToken): void
    {
        Cache::forget($this->cacheKey($bizToken));
    }

    public function isAdult(string $idCard): bool
    {
        $idCard = strtoupper(trim($idCard));
        if (strlen($idCard) !== 18) {
            return true;
        }
        $year = (int) substr($idCard, 6, 4);
        $month = (int) substr($idCard, 10, 2);
        $day = (int) substr($idCard, 12, 2);
        if (!checkdate($month, $day, $year)) {
            return true;
        }
        $birthday = \DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day));
        $age = $birthday ? (int) $birthday->diff(new \DateTime('today'))->y : 18;
        return $age >= 18;
    }

    protected function buildReturnUrl(string $bizToken): string
    {
        $returnUrl = (string) $this->cfg('face_return_url', 'face.return_url', '');
        if ($returnUrl === '') {
            $frontend = rtrim((string) config('app.frontend_url', config('app.url')), '/');
            $returnUrl = $frontend . '/face-verify';
        }
        $sep = strpos($returnUrl, '?') === false ? '?' : '&';
        return $returnUrl . $sep . 'bizToken=' . urlencode($bizToken);
    }

    protected function buildFallbackVerifyUrl(string $bizToken, string $sceneId, string $returnUrl): string
    {
        $h5Base = (string) $this->cfg('face_h5_base_url', 'face.h5_base_url', '');
        if ($h5Base === '') {
            $frontend = rtrim((string) config('app.frontend_url', config('app.url')), '/');
            $h5Base = $frontend . '/face-verify';
        }
        $sep = strpos($h5Base, '?') === false ? '?' : '&';
        return $h5Base . $sep . http_build_query([
            'sceneId' => $sceneId,
            'bizToken' => $bizToken,
            'callbackUrl' => $returnUrl,
            'metaInfo' => 'MOBILE_H5',
        ]);
    }

    /**
     * 阿里云 InitFaceVerify
     */
    protected function initAliyunFaceVerify(
        string $outerOrderNo,
        string $sceneId,
        string $certName,
        string $certNo,
        string $returnUrl,
        string $userId
    ): array {
        $metaInfo = json_encode([
            'zimVer' => '3.0.0',
            'appVersion' => '1',
            'bioMetaInfo' => '4.1.0:11501568,0',
            'deviceType' => 'h5',
        ], JSON_UNESCAPED_UNICODE);

        $params = [
            'SceneId' => $sceneId,
            'OuterOrderNo' => $outerOrderNo,
            'ProductCode' => 'ID_PRO',
            'Model' => 'LIVENESS',
            'CertType' => 'IDENTITY_CARD',
            'CertName' => $certName,
            'CertNo' => $certNo,
            'MetaInfo' => $metaInfo,
            'UserId' => $userId,
            'ReturnUrl' => $returnUrl,
        ];

        try {
            $result = $this->aliyunRpc('InitFaceVerify', $params);
            $obj = $result['ResultObject'] ?? [];
            if (empty($obj['CertifyId'])) {
                Log::warning('阿里云 InitFaceVerify 未返回 CertifyId', ['response' => $result]);
                return [];
            }
            return [
                'certify_id' => (string) $obj['CertifyId'],
                'certify_url' => (string) ($obj['CertifyUrl'] ?? ''),
            ];
        } catch (\Throwable $e) {
            Log::error('阿里云 InitFaceVerify 失败，使用回退 URL', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * 阿里云 DescribeFaceVerify，返回是否通过
     */
    protected function describeAliyunFaceVerify(string $certifyId, string $sceneId): bool
    {
        $result = $this->aliyunRpc('DescribeFaceVerify', [
            'CertifyId' => $certifyId,
            'SceneId' => $sceneId,
        ]);
        $obj = $result['ResultObject'] ?? [];
        $passed = strtoupper((string) ($obj['Passed'] ?? ''));
        if ($passed === 'T' || $passed === 'TRUE' || $passed === '1') {
            return true;
        }
        Log::info('人脸核验未通过', [
            'certify_id' => $certifyId,
            'sub_code' => $obj['SubCode'] ?? null,
            'identity_info' => $obj['IdentityInfo'] ?? null,
        ]);
        return false;
    }

    /**
     * 阿里云 CloudAuth RPC（HMAC-SHA1 签名）
     */
    protected function aliyunRpc(string $action, array $bizParams): array
    {
        $accessKeyId = (string) $this->cfg('face_aliyun_access_key_id', 'face.aliyun.access_key_id');
        $accessKeySecret = (string) $this->cfg('face_aliyun_access_key_secret', 'face.aliyun.access_key_secret');
        $endpoint = (string) $this->cfg('face_aliyun_endpoint', 'face.aliyun.endpoint', 'cloudauth.aliyuncs.com');

        $params = array_merge($bizParams, [
            'AccessKeyId' => $accessKeyId,
            'Action' => $action,
            'Format' => 'JSON',
            'Version' => '2019-03-07',
            'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'SignatureMethod' => 'HMAC-SHA1',
            'SignatureVersion' => '1.0',
            'SignatureNonce' => Str::random(16),
        ]);

        ksort($params);
        $canonicalQueryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $stringToSign = 'GET&' . rawurlencode('/') . '&' . rawurlencode($canonicalQueryString);
        $params['Signature'] = base64_encode(hash_hmac('sha1', $stringToSign, $accessKeySecret . '&', true));

        $url = 'https://' . $endpoint . '/?' . http_build_query($params);
        $response = Http::timeout(15)->get($url);
        $json = $response->json();

        if (!$response->successful()) {
            throw new \RuntimeException('阿里云人脸接口 HTTP 错误：' . $response->status());
        }

        $code = (string) ($json['Code'] ?? '');
        if ($code !== '' && $code !== '200') {
            throw new \RuntimeException('阿里云人脸接口错误：' . ($json['Message'] ?? $code));
        }

        return is_array($json) ? $json : [];
    }

    protected function cacheKey(string $token): string
    {
        return 'face_verify_' . $token;
    }
}
