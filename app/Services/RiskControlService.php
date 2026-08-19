<?php

namespace App\Services;

use App\Models\User;
use App\Models\Order;
use App\Models\CreditLog;
use App\Models\Blacklist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RiskControlService
{
    /**
     * 检查用户是否可以下单
     */
    public function checkCanOrder(User $user, float $amount): array
    {
        $warnings = [];
        $blocked = false;
        $reason = '';

        // 1. 检查用户状态
        if ($user->status === 2) {
            return [
                'allowed' => false,
                'reason' => '账户已冻结，无法下单'
            ];
        }

        if ($user->status === 3) {
            return [
                'allowed' => false,
                'reason' => '账户已封禁，无法下单'
            ];
        }

        // 2. 检查实名认证
        if (!$user->is_real_name) {
            return [
                'allowed' => false,
                'reason' => '请先完成实名认证'
            ];
        }

        // 3. 检查未成年人限制（高价值账号）
        if ($amount >= 1000 && $this->isMinor($user)) {
            return [
                'allowed' => false,
                'reason' => '未成年人限制购买高价值账号'
            ];
        }

        // 4. 检查信用分
        if ($user->credit_score < 60) {
            return [
                'allowed' => false,
                'reason' => '信用分过低，无法下单'
            ];
        }

        // 5. 新注册用户大额交易拦截
        $daysSinceRegister = now()->diffInDays($user->create_time);
        if ($daysSinceRegister < 7 && $amount >= 1000) {
            $blocked = true;
            $reason = '新用户单笔金额超过1000元，需要人工审核';
        }

        // 6. 高频下单检测
        $orderCountToday = Order::where('buyer_id', $user->id)
            ->whereDate('create_time', today())
            ->count();
        if ($orderCountToday >= 10) {
            $warnings[] = '今日下单次数已达上限';
            $blocked = true;
            $reason = '今日下单次数过多，请明天再试';
        }

        // 7. 异常退款检测
        $refundRate = $this->calculateRefundRate($user);
        if ($refundRate >= 0.3) {
            $warnings[] = '退款率异常，账户已被限制';
            return [
                'allowed' => false,
                'reason' => '账户退款率异常，请联系客服'
            ];
        }

        // 8. 黑名单检查
        if ($this->isInBlacklist($user)) {
            return [
                'allowed' => false,
                'reason' => '账户存在违规行为，已被限制交易'
            ];
        }

        return [
            'allowed' => !$blocked,
            'reason' => $reason,
            'warnings' => $warnings,
            'need_review' => $blocked
        ];
    }

    /**
     * 检查用户是否可以发布账号
     */
    public function checkCanPublish(User $user): array
    {
        // 1. 检查实名认证
        if (!$user->is_real_name) {
            return [
                'allowed' => false,
                'reason' => '请先完成实名认证'
            ];
        }

        // 2. 检查用户状态
        if ($user->status !== 1) {
            return [
                'allowed' => false,
                'reason' => '账户状态异常'
            ];
        }

        // 3. 检查信用分
        if ($user->credit_score < 70) {
            return [
                'allowed' => false,
                'reason' => '信用分过低，无法发布账号'
            ];
        }

        // 4. 检查黑名单
        if ($this->isInBlacklist($user)) {
            return [
                'allowed' => false,
                'reason' => '账户存在违规行为'
            ];
        }

        // 5. 卖家权限检查
        if ($user->role < 2) {
            return [
                'allowed' => false,
                'reason' => '请先申请卖家权限'
            ];
        }

        return [
            'allowed' => true
        ];
    }

    /**
     * 检测异常交易
     */
    public function detectAbnormalTransaction(Order $order): array
    {
        $alerts = [];

        // 1. 大额交易
        if ($order->pay_amount >= 5000) {
            $alerts[] = [
                'type' => 'large_amount',
                'level' => 'warning',
                'message' => '大额交易，建议人工审核'
            ];
        }

        // 2. 异地交易
        $buyerIp = request()->ip();
        $buyer = User::find($order->buyer_id);
        if ($buyer && $buyer->last_login_ip && $buyerIp !== $buyer->last_login_ip) {
            $alerts[] = [
                'type' => 'different_location',
                'level' => 'warning',
                'message' => '交易IP与常用IP不一致'
            ];
        }

        // 3. 新账号大额交易
        $daysSinceRegister = now()->diffInDays($buyer->create_time);
        if ($daysSinceRegister < 7 && $order->pay_amount >= 1000) {
            $alerts[] = [
                'type' => 'new_user_large_amount',
                'level' => 'danger',
                'message' => '新注册用户大额交易，建议人工审核'
            ];
        }

        // 4. 高频交易
        $orderCount24h = Order::where('buyer_id', $order->buyer_id)
            ->where('create_time', '>=', now()->subDay())
            ->count();
        if ($orderCount24h >= 10) {
            $alerts[] = [
                'type' => 'high_frequency',
                'level' => 'danger',
                'message' => '24小时内下单次数过多'
            ];
        }

        // 5. 关联账号检测
        $relatedAccounts = $this->detectRelatedAccounts($buyer);
        if ($relatedAccounts > 3) {
            $alerts[] = [
                'type' => 'related_accounts',
                'level' => 'warning',
                'message' => '检测到关联账号'
            ];
        }

        return $alerts;
    }

    /**
     * 计算退款率
     */
    protected function calculateRefundRate(User $user): float
    {
        $totalOrders = Order::where('buyer_id', $user->id)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->count();

        if ($totalOrders === 0) {
            return 0;
        }

        $refundOrders = Order::where('buyer_id', $user->id)
            ->where('status', Order::STATUS_REFUNDED)
            ->count();

        return $refundOrders / $totalOrders;
    }

    /**
     * 检查是否为未成年人
     */
    protected function isMinor(User $user): bool
    {
        if (!$user->id_card_last4 || !$user->is_real_name) {
            return false;
        }

        try {
            $idCard = decrypt($user->id_card);
        } catch (\Exception $e) {
            return false;
        }

        if (strlen($idCard) !== 18) {
            return false;
        }

        $year = (int) substr($idCard, 6, 4);
        $month = (int) substr($idCard, 10, 2);
        $day = (int) substr($idCard, 12, 2);

        if (!checkdate($month, $day, $year)) {
            return false;
        }

        $birthDate = \Carbon\Carbon::createFromDate($year, $month, $day);
        $age = $birthDate->age;

        return $age < 18;
    }

    /**
     * 检查是否在黑名单（Cache + 数据库）
     */
    protected function isInBlacklist(User $user): bool
    {
        $blacklistKey = "blacklist_user_{$user->id}";
        if (Cache::get($blacklistKey)) {
            return true;
        }

        $ip = request()->ip();
        $ipBlacklistKey = "blacklist_ip_" . $ip;
        if (Cache::get($ipBlacklistKey)) {
            return true;
        }

        $now = now();
        return Blacklist::where('status', 1)
            ->where(function ($q) use ($user, $ip) {
                $q->where(function ($q2) use ($user) {
                    $q2->where('type', Blacklist::TYPE_USER)
                        ->where('value', (string) $user->id);
                })->orWhere(function ($q2) use ($ip) {
                    $q2->where('type', Blacklist::TYPE_IP)
                        ->where('value', (string) $ip);
                });
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('expire_time')->orWhere('expire_time', '>', $now);
            })
            ->exists();
    }

    /**
     * 检测关联账号
     */
    protected function detectRelatedAccounts(User $user): int
    {
        if (empty($user->last_login_ip)) {
            return 0;
        }

        return User::where('last_login_ip', $user->last_login_ip)
            ->where('id', '!=', $user->id)
            ->count();
    }

    /**
     * 记录违规行为
     */
    public function recordViolation(User $user, string $violationType, int $points, string $remark = ''): void
    {
        $beforeScore = $user->credit_score;
        $user->credit_score = max(0, $user->credit_score - $points);
        $user->save();

        CreditLog::create([
            'user_id' => $user->id,
            'rule_name' => $violationType,
            'change_value' => -$points,
            'before_score' => $beforeScore,
            'after_score' => $user->credit_score,
            'remark' => $remark,
        ]);

        Log::warning('用户违规扣分', [
            'user_id' => $user->id,
            'violation_type' => $violationType,
            'points' => $points,
            'before_score' => $beforeScore,
            'after_score' => $user->credit_score
        ]);

        if ($user->credit_score < 60) {
            $user->status = 2;
            $user->save();
            Log::alert('用户信用分过低，账户已冻结', ['user_id' => $user->id]);
        }
    }

    /**
     * 后台黑名单写入后同步 Cache，供快速拦截
     */
    public function syncBlacklistCache(Blacklist $bl): void
    {
        if ((int) $bl->status !== 1) {
            $this->clearBlacklistCache($bl);
            return;
        }

        $ttl = null;
        if (!empty($bl->expire_time)) {
            $ttl = max(1, \Carbon\Carbon::parse($bl->expire_time)->getTimestamp() - time());
        }

        $payload = [
            'id' => $bl->id,
            'type' => $bl->type,
            'value' => $bl->value,
            'reason' => $bl->reason,
            'add_time' => now()->toIso8601String(),
        ];

        if ((int) $bl->type === Blacklist::TYPE_USER) {
            Cache::put('blacklist_user_' . $bl->value, $payload, $ttl);
        } elseif ((int) $bl->type === Blacklist::TYPE_IP) {
            Cache::put('blacklist_ip_' . $bl->value, $payload, $ttl);
        }
    }

    public function clearBlacklistCache(Blacklist $bl): void
    {
        if ((int) $bl->type === Blacklist::TYPE_USER) {
            Cache::forget('blacklist_user_' . $bl->value);
        } elseif ((int) $bl->type === Blacklist::TYPE_IP) {
            Cache::forget('blacklist_ip_' . $bl->value);
        }
    }

    /**
     * 加入黑名单
     */
    public function addToBlacklist(User $user, string $reason, int $days = 0): void
    {
        $expire = $days > 0 ? now()->addDays($days) : null;
        $bl = Blacklist::create([
            'type' => Blacklist::TYPE_USER,
            'value' => (string) $user->id,
            'reason' => $reason,
            'expire_time' => $expire,
            'status' => 1,
            'operator_id' => 0,
        ]);
        $this->syncBlacklistCache($bl);

        Log::warning('用户加入黑名单', [
            'user_id' => $user->id,
            'reason' => $reason,
            'days' => $days
        ]);
    }

    /**
     * 移出黑名单
     */
    public function removeFromBlacklist(User $user): void
    {
        Blacklist::where('type', Blacklist::TYPE_USER)
            ->where('value', (string) $user->id)
            ->where('status', 1)
            ->update(['status' => 0]);
        Cache::forget('blacklist_user_' . $user->id);

        Log::info('用户移出黑名单', ['user_id' => $user->id]);
    }

    /**
     * 信用分规则配置
     */
    public static function getCreditRules(): array
    {
        return [
            'add' => [
                'transaction_complete' => ['points' => 0.5, 'desc' => '交易完成'],
                'good_review' => ['points' => 0.2, 'desc' => '获得好评'],
                'excellent_service' => ['points' => 1.0, 'desc' => '优质服务'],
                'no_violation_30days' => ['points' => 2.0, 'desc' => '连续30天无违规'],
            ],
            'subtract' => [
                'bad_review' => ['points' => -1.0, 'desc' => '获得差评'],
                'appeal_failed' => ['points' => -5.0, 'desc' => '仲裁败诉'],
                'account_recovered' => ['points' => -10.0, 'desc' => '账号找回'],
                'fake_description' => ['points' => -5.0, 'desc' => '虚假描述'],
                'malicious_behavior' => ['points' => -20.0, 'desc' => '恶意刷单'],
            ]
        ];
    }
}