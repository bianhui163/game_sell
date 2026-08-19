<?php

namespace App\Services;

use App\Models\CreditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreditService
{
    public function addLog(int $userId, int $ruleId, string $ruleName, float $changeValue, string $bizType = '', ?int $bizId = null, string $operator = 'system', string $remark = ''): CreditLog
    {
        return DB::transaction(function () use ($userId, $ruleId, $ruleName, $changeValue, $bizType, $bizId, $operator, $remark) {
            $user = User::lockForUpdate()->findOrFail($userId);

            $beforeScore = (float) $user->credit_score;
            $afterScore = max(0, min(500, $beforeScore + $changeValue));

            $user->credit_score = $afterScore;
            $user->credit_level = $this->calculateLevel($afterScore);
            $user->save();

            return CreditLog::create([
                'user_id' => $userId,
                'rule_id' => $ruleId,
                'rule_name' => $ruleName,
                'change_value' => $changeValue,
                'before_score' => $beforeScore,
                'after_score' => $afterScore,
                'biz_type' => $bizType,
                'biz_id' => $bizId,
                'operator' => $operator,
                'remark' => $remark,
            ]);
        });
    }

    public function addPositive(int $userId, string $ruleName, float $value, string $bizType = '', ?int $bizId = null): CreditLog
    {
        return $this->addLog($userId, 0, $ruleName, abs($value), $bizType, $bizId);
    }

    public function addNegative(int $userId, string $ruleName, float $value, string $bizType = '', ?int $bizId = null): CreditLog
    {
        return $this->addLog($userId, 0, $ruleName, -abs($value), $bizType, $bizId);
    }

    public function calculateLevel(float $score): int
    {
        if ($score >= 200) return 5;
        if ($score >= 150) return 4;
        if ($score >= 100) return 3;
        if ($score >= 50) return 2;
        return 1;
    }

    public function checkRisk(int $userId): array
    {
        $user = User::findOrFail($userId);

        $risks = [];

        if ($user->credit_score < 50) {
            $risks[] = ['level' => 'high', 'msg' => '信用分过低'];
        }

        if ($user->status != 1) {
            $risks[] = ['level' => 'high', 'msg' => '账号状态异常'];
        }

        if (!$user->is_real_name) {
            $risks[] = ['level' => 'medium', 'msg' => '未实名认证'];
        }

        $recentLogs = CreditLog::where('user_id', $userId)
            ->where('change_value', '<', 0)
            ->where('create_time', '>=', now()->subDays(30))
            ->count();

        if ($recentLogs >= 3) {
            $risks[] = ['level' => 'medium', 'msg' => '近30天多次违规'];
        }

        return [
            'passed' => empty($risks),
            'risks' => $risks,
        ];
    }

    public function getCreditLogs(int $userId, int $limit = 20)
    {
        return CreditLog::where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->limit($limit)
            ->get();
    }
}
