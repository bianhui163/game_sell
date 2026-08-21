<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 实名 / 人脸核验适配器
 */
class FaceVerifyService
{
    public function isMockMode(): bool
    {
        return config('face.mode', 'mock') === 'mock';
    }

    /**
     * live 模式必须配置密钥，禁止静默降级为 mock
     */
    protected function ensureLiveConfigured(): void
    {
        if ($this->isMockMode()) {
            return;
        }
        $provider = config('face.provider', 'aliyun');
        if ($provider === 'aliyun') {
            if (!(config('face.aliyun.access_key_id') && config('face.aliyun.access_key_secret'))) {
                throw new \RuntimeException('人脸核验 live 模式未配置密钥，请完善 ALIYUN_FACE_* 或改回 FACE_VERIFY_MODE=mock');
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
        $payload = [
            'user_id' => $userId,
            'real_name' => $realName,
            'id_card' => strtoupper(trim($idCard)),
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($token), $payload, 600);

        if ($this->isMockMode()) {
            // mock：直接标记可完成，前端调 complete 即可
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

        Log::info('人脸核验 live 发起', ['user_id' => $userId, 'token' => $token]);

        return [
            'biz_token' => $token,
            'mode' => 'live',
            'need_face' => true,
            'verify_url' => null, // 密钥到位后填入第三方 H5 URL
            'message' => '请完成人脸核验',
            'expire' => 600,
        ];
    }

    /**
     * 完成核验（mock 直接通过；live 应查询第三方结果）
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

        // live 骨架：应查询阿里云结果
        throw new \Exception('人脸核验尚未通过，请完成活体检测');
    }

    public function getVerify(string $bizToken): ?array
    {
        return Cache::get($this->cacheKey($bizToken));
    }

    public function forget(string $bizToken): void
    {
        Cache::forget($this->cacheKey($bizToken));
    }

    /**
     * 根据身份证判断是否成年
     */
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

    protected function cacheKey(string $token): string
    {
        return 'face_verify_' . $token;
    }
}
