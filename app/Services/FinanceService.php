<?php

namespace App\Services;

use App\Models\SysConfig;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Withdraw;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function recordTransaction(
        string $orderNo,
        int $userId,
        int $type,
        int $direction,
        float $amount,
        int $channel = 3,
        string $remark = '',
        string $operator = 'system'
    ): Transaction {
        return DB::transaction(function () use ($orderNo, $userId, $type, $direction, $amount, $channel, $remark, $operator) {
            $user = User::lockForUpdate()->findOrFail($userId);
            $balanceBefore = $user->balance;
            $balanceAfter = $direction == Transaction::DIRECTION_IN
                ? $balanceBefore + $amount
                : $balanceBefore - $amount;

            if ($direction == Transaction::DIRECTION_OUT && $balanceBefore < $amount) {
                throw new \Exception('余额不足');
            }

            $user->balance = $balanceAfter;
            $user->save();

            return Transaction::create([
                'order_no' => $orderNo,
                'user_id' => $userId,
                'type' => $type,
                'direction' => $direction,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'channel' => $channel,
                'status' => 1,
                'remark' => $remark,
                'operator' => $operator,
            ]);
        });
    }

    public function recharge(int $userId, float $amount, int $channel = 1, string $payOrderNo = '', string $channelOrderNo = ''): Transaction
    {
        $orderNo = $payOrderNo ?: ('REC' . date('YmdHis') . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT));

        return DB::transaction(function () use ($userId, $amount, $channel, $orderNo, $channelOrderNo) {
            $existing = Transaction::where('order_no', $orderNo)
                ->where('type', Transaction::TYPE_RECHARGE)
                ->where('status', 1)
                ->first();
            if ($existing) {
                return $existing;
            }

            return $this->recordTransaction(
                $orderNo,
                $userId,
                Transaction::TYPE_RECHARGE,
                Transaction::DIRECTION_IN,
                $amount,
                $channel,
                '余额充值' . ($channelOrderNo ? " ({$channelOrderNo})" : '')
            );
        });
    }

    public function settle(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            $already = Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_SETTLE)
                ->where('status', 1)
                ->exists();
            if ($already) {
                return;
            }

            // 卖家收入 = 账号售价 - 佣金（服务费）；验号费和包赔费归平台
            $sellerIncome = $order->order_amount - $order->service_fee;
            $platformIncome = $order->service_fee + $order->inspect_fee + $order->compensate_fee;

            $order->seller_income = $sellerIncome;
            $order->platform_income = $platformIncome;
            $order->save();

            // 余额支付订单结算时需解冻 frozen_amount（支付时钱从余额转入冻结池）
            if ((int) $order->pay_channel === Order::PAY_BALANCE) {
                $buyer = User::lockForUpdate()->find($order->buyer_id);
                if ($buyer) {
                    $buyer->frozen_amount = max(0, $buyer->frozen_amount - (float) $order->pay_amount);
                    $buyer->save();
                }
            }

            // 结算给卖家
            $this->recordTransaction(
                $order->order_no,
                $order->seller_id,
                Transaction::TYPE_SETTLE,
                Transaction::DIRECTION_IN,
                $sellerIncome,
                3,
                '订单结算'
            );
        });
    }

    public function refund(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            $already = Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_REFUND)
                ->where('status', 1)
                ->exists();
            if ($already) {
                return;
            }

            if ((int) $order->pay_channel === Order::PAY_BALANCE) {
                $buyer = User::lockForUpdate()->findOrFail($order->buyer_id);
                $buyer->frozen_amount = max(0, $buyer->frozen_amount - (float) $order->pay_amount);
                $buyer->save();

                $this->recordTransaction(
                    $order->order_no,
                    $order->buyer_id,
                    Transaction::TYPE_REFUND,
                    Transaction::DIRECTION_IN,
                    $order->pay_amount,
                    $order->pay_channel,
                    '订单退款-余额退回'
                );
            } else {
                Transaction::create([
                    'order_no' => $order->order_no,
                    'user_id' => $order->buyer_id,
                    'type' => Transaction::TYPE_REFUND,
                    'direction' => Transaction::DIRECTION_IN,
                    'amount' => $order->pay_amount,
                    'balance_before' => 0,
                    'balance_after' => 0,
                    'channel' => $order->pay_channel,
                    'status' => 1,
                    'remark' => '订单退款-原路退回',
                    'operator' => 'system',
                ]);
            }
        });
    }

    public function partialRefund(Order $order, float $amount): void
    {
        if ($amount <= 0) {
            throw new \Exception('退款金额无效');
        }

        DB::transaction(function () use ($order, $amount) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            $refunded = (float) Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_REFUND)
                ->where('status', 1)
                ->sum('amount');
            if ($refunded + $amount > (float) $order->pay_amount + 0.01) {
                throw new \Exception('退款金额超过可退额度');
            }

            if ((int) $order->pay_channel === Order::PAY_BALANCE) {
                $buyer = User::lockForUpdate()->findOrFail($order->buyer_id);
                $buyer->frozen_amount = max(0, $buyer->frozen_amount - $amount);
                $buyer->save();

                $this->recordTransaction(
                    $order->order_no,
                    $order->buyer_id,
                    Transaction::TYPE_REFUND,
                    Transaction::DIRECTION_IN,
                    $amount,
                    $order->pay_channel,
                    '部分退款-余额退回'
                );
            } else {
                Transaction::create([
                    'order_no' => $order->order_no,
                    'user_id' => $order->buyer_id,
                    'type' => Transaction::TYPE_REFUND,
                    'direction' => Transaction::DIRECTION_IN,
                    'amount' => $amount,
                    'balance_before' => 0,
                    'balance_after' => 0,
                    'channel' => $order->pay_channel,
                    'status' => 1,
                    'remark' => '部分退款-原路退回',
                    'operator' => 'system',
                ]);
            }
        });
    }

    public function compensate(Order $order, ?float $amount = null): void
    {
        $payAmount = $amount !== null ? (float) $amount : (float) $order->order_amount;
        if ($payAmount <= 0) {
            throw new \Exception('包赔金额无效');
        }

        DB::transaction(function () use ($order, $payAmount) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $already = Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_COMPENSATE)
                ->where('status', 1)
                ->exists();
            if ($already) {
                return;
            }

            $this->recordTransaction(
                $order->order_no,
                $order->buyer_id,
                Transaction::TYPE_COMPENSATE,
                Transaction::DIRECTION_IN,
                $payAmount,
                3,
                '找回包赔'
            );
        });
    }

    /**
     * @return array{min_withdraw_amount: float, withdraw_fee: float}
     */
    public function getWithdrawRules(): array
    {
        SysConfig::ensureDefaults();
        return [
            'min_withdraw_amount' => (float) SysConfig::getValue('min_withdraw_amount', '50'),
            'withdraw_fee' => (float) SysConfig::getValue('withdraw_fee', '0'),
        ];
    }

    public function applyWithdraw(
        int $userId,
        float $amount,
        int $channel,
        string $account,
        string $accountName = '',
        string $bankName = '',
        ?string $payPassword = null
    ): Withdraw {
        /** @var UserService $userService */
        $userService = app(UserService::class);
        $userService->assertPayPassword($userId, $payPassword);

        return DB::transaction(function () use ($userId, $amount, $channel, $account, $accountName, $bankName) {
            $user = User::lockForUpdate()->findOrFail($userId);
            $rules = $this->getWithdrawRules();
            $minAmount = $rules['min_withdraw_amount'];
            $fee = round($rules['withdraw_fee'], 2);

            if ($amount < $minAmount) {
                throw new \Exception("最低提现金额为{$minAmount}元");
            }

            if ($user->balance < $amount) {
                throw new \Exception('余额不足');
            }

            $actualAmount = round($amount - $fee, 2);
            if ($actualAmount <= 0) {
                throw new \Exception('提现金额须大于手续费');
            }

            // 申请时即扣减余额并冻结
            $user->balance = $user->balance - $amount;
            $user->frozen_amount = $user->frozen_amount + $amount;
            $user->save();

            return Withdraw::create([
                'user_id' => $userId,
                'amount' => $amount,
                'fee' => $fee,
                'actual_amount' => $actualAmount,
                'channel' => $channel,
                'account' => $account,
                'account_name' => $accountName,
                'bank_name' => $bankName,
                'status' => 0,
            ]);
        });
    }

    public function approveWithdraw(int $withdrawId, int $reviewerId, bool $approved, string $remark = ''): Withdraw
    {
        $withdraw = DB::transaction(function () use ($withdrawId, $reviewerId, $approved, $remark) {
            $withdraw = Withdraw::lockForUpdate()->findOrFail($withdrawId);

            if ($withdraw->status != 0) {
                throw new \Exception('该提现申请已处理，不可重复审批');
            }

            $withdraw->status = $approved ? 1 : 2;
            $withdraw->reviewer_id = $reviewerId;
            $withdraw->review_time = now();
            $withdraw->review_remark = $remark;
            $withdraw->save();

            $user = User::lockForUpdate()->findOrFail($withdraw->user_id);
            $user->frozen_amount = max(0, $user->frozen_amount - $withdraw->amount);

            if ($approved) {
                // 审核通过：余额已在申请时扣减，这里只解冻；打款结果见后续 payout
                $user->save();

                Transaction::create([
                    'user_id' => $withdraw->user_id,
                    'type' => Transaction::TYPE_WITHDRAW,
                    'direction' => Transaction::DIRECTION_OUT,
                    'amount' => $withdraw->amount,
                    'balance_before' => $user->balance + $withdraw->amount,
                    'balance_after' => $user->balance,
                    'channel' => $withdraw->channel,
                    'status' => 1,
                    'remark' => '提现审批通过',
                    'operator' => 'admin',
                ]);
            } else {
                $user->balance = $user->balance + $withdraw->amount;
                $user->save();
            }

            return $withdraw->fresh();
        });

        if ($approved) {
            $withdraw = $this->dispatchPayout($withdraw);
        }

        return $withdraw;
    }

    /**
     * 发起/重试打款
     */
    public function dispatchPayout(Withdraw $withdraw): Withdraw
    {
        if ((int) $withdraw->status === 3) {
            return $withdraw;
        }
        if ((int) $withdraw->status !== 1) {
            throw new \Exception('仅「已通过待打款」的提现可发起打款');
        }

        /** @var WithdrawPayoutService $payout */
        $payout = app(WithdrawPayoutService::class);
        $result = $payout->payout($withdraw);

        $withdraw->payout_message = $result['message'] ?? '';
        $withdraw->payout_no = $result['payout_no'] ?? $withdraw->payout_no;
        $withdraw->payout_status = !empty($result['ok']) && (int) ($result['status'] ?? 0) === 3 ? 2 : (!empty($result['ok']) ? 1 : 3);
        $withdraw->status = (int) ($result['status'] ?? 1);
        if ((int) $withdraw->status === 3) {
            $withdraw->arrival_time = now();
            $withdraw->payout_time = now();
            $withdraw->payout_status = 2;
        }
        $withdraw->save();

        return $withdraw->fresh();
    }

    /**
     * 人工确认到账（manual 模式）
     */
    public function markWithdrawPaid(int $withdrawId, int $operatorId, string $remark = ''): Withdraw
    {
        return DB::transaction(function () use ($withdrawId, $operatorId, $remark) {
            $withdraw = Withdraw::lockForUpdate()->findOrFail($withdrawId);
            if ((int) $withdraw->status === 2) {
                throw new \Exception('已驳回的提现不能标记到账');
            }
            if ((int) $withdraw->status === 3) {
                return $withdraw;
            }
            if ((int) $withdraw->status !== 1) {
                throw new \Exception('请先审批通过再标记到账');
            }

            $withdraw->status = 3;
            $withdraw->payout_status = 2;
            $withdraw->payout_time = now();
            $withdraw->arrival_time = now();
            $withdraw->payout_no = $withdraw->payout_no ?: ('MANUAL' . $withdraw->id);
            $withdraw->payout_message = $remark !== '' ? $remark : ('人工确认到账 by#' . $operatorId);
            $withdraw->save();

            return $withdraw;
        });
    }

    public function getTransactionList(int $userId, array $filters, int $perPage = 20)
    {
        $query = Transaction::where('user_id', $userId);

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        if (!empty($filters['start_time'])) {
            $query->where('create_time', '>=', $filters['start_time']);
        }

        if (!empty($filters['end_time'])) {
            $query->where('create_time', '<=', $filters['end_time']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function getAdminTransactionList(array $filters, int $perPage = 20)
    {
        $query = Transaction::with(['user:id,nickname,phone']);

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function getWithdrawList(array $filters, int $perPage = 20)
    {
        $query = Withdraw::with(['user:id,nickname,phone']);

        if (array_key_exists('status', $filters) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }
}
