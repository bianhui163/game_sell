<?php

namespace App\Console\Commands;

use App\Models\CreditLog;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreditRestoreCommand extends Command
{
    protected $signature = 'credit:restore';

    protected $description = '周期性恢复信用分（连续无违规用户加分）';

    public function handle(CreditService $creditService): int
    {
        $days = (int) config('risk.credit.restore_days', 30);
        $points = (float) config('risk.credit_rules.add.no_violation_30days', config('risk.credit.restore_points', 2));
        $maxScore = (float) config('risk.credit.max_score', 200);

        $this->info("Credit restore: days={$days}, points={$points}");

        $users = User::where('status', 1)
            ->where('credit_score', '<', $maxScore)
            ->where('is_delete', 0)
            ->get();

        $restored = 0;

        foreach ($users as $user) {
            $hasViolation = CreditLog::where('user_id', $user->id)
                ->where('change_value', '<', 0)
                ->where('create_time', '>=', now()->subDays($days))
                ->exists();

            if ($hasViolation) {
                continue;
            }

            // 同一周期内不重复发放
            $already = CreditLog::where('user_id', $user->id)
                ->where('rule_name', '连续无违规恢复')
                ->where('create_time', '>=', now()->subDays($days))
                ->exists();

            if ($already) {
                continue;
            }

            DB::transaction(function () use ($creditService, $user, $points) {
                $creditService->addPositive(
                    $user->id,
                    '连续无违规恢复',
                    $points,
                    'credit_restore'
                );
            });
            $restored++;
        }

        $this->info("Restored {$restored} users");
        return 0;
    }
}
