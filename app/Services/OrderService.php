<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    protected AccountService $accountService;
    protected FinanceService $financeService;
    protected CreditService $creditService;
    protected RiskControlService $riskControlService;
    protected MessageService $messageService;
    protected PaymentService $paymentService;

    public function __construct(
        AccountService $accountService,
        FinanceService $financeService,
        CreditService $creditService,
        RiskControlService $riskControlService,
        MessageService $messageService,
        PaymentService $paymentService
    ) {
        $this->accountService = $accountService;
        $this->financeService = $financeService;
        $this->creditService = $creditService;
        $this->riskControlService = $riskControlService;
        $this->messageService = $messageService;
        $this->paymentService = $paymentService;
    }

    public function create(int $buyerId, int $accountId, array $data): Order
    {
        $account = Account::with('seller')->findOrFail($accountId);

        if (!in_array($account->sale_status, [2])) {
            throw new \Exception('账号已被锁定或已出售');
        }

        // 禁止自买自卖
        if ($account->seller_id == $buyerId) {
            throw new \Exception('不能购买自己出售的账号');
        }

        $buyer = User::findOrFail($buyerId);

        // 风控检查
        $riskCheck = $this->riskControlService->checkCanOrder($buyer, $account->price);
        if (!$riskCheck['allowed']) {
            throw new \Exception($riskCheck['reason']);
        }

        return DB::transaction(function () use ($buyerId, $accountId, $data, $account, $buyer) {

            // 行锁防止一账号多单
            $lockedAccount = Account::lockForUpdate()->find($accountId);
            if (!$lockedAccount || $lockedAccount->sale_status != 2) {
                throw new \Exception('账号已被锁定或已出售');
            }

            $orderNo = 'ORD' . date('YmdHis') . Str::random(6);

            // 佣金比例：优先游戏配置，忽略客户端传入
            $game = $lockedAccount->game_id ? \App\Models\Game::find($lockedAccount->game_id) : null;
            $commissionRate = ($game && (float) $game->commission_rate > 0)
                ? (float) $game->commission_rate
                : 0.08;

            // 验号费：仅当客户端表示需要验号时，由服务端定价
            $wantInspect = (float) ($data['inspect_fee'] ?? 0) > 0;
            $inspectFee = $wantInspect ? 9.90 : 0;

            // 包赔：仅认 compensate_type 白名单，费用服务端计算
            $compensateType = (int) ($data['compensate_type'] ?? 0);
            if (!in_array($compensateType, [0, 7, 15], true)) {
                $compensateType = 0;
            }
            if ($compensateType === 7) {
                $compensateFee = round((float) $account->price * 0.03, 2);
            } elseif ($compensateType === 15) {
                $compensateFee = round((float) $account->price * 0.05, 2);
            } else {
                $compensateFee = 0.0;
            }

            $orderAmount = $account->price;
            $payAmount = $orderAmount + $inspectFee + $compensateFee;

            $order = Order::create([
                'order_no' => $orderNo,
                'buyer_id' => $buyerId,
                'seller_id' => $account->seller_id,
                'account_id' => $accountId,
                'account_snapshot' => $account->toArray(),
                'order_amount' => $orderAmount,
                'service_fee' => round($orderAmount * $commissionRate, 2),
                'inspect_fee' => $inspectFee,
                'compensate_fee' => $compensateFee,
                'compensate_type' => $compensateType,
                'pay_amount' => $payAmount,
                'pay_channel' => $data['pay_channel'] ?? 3,
                'status' => Order::STATUS_PENDING_PAY,
                'expire_time' => now()->addMinutes(30),
                'commission_rate' => $commissionRate,
            ]);

            $this->accountService->lock($accountId);

            return $order;
        });
    }

    /**
     * 仅支持余额即时支付；微信/支付宝请走 PaymentService::createPayment + 回调
     * @return Order|array 余额返回 Order；第三方返回支付参数数组
     */
    public function pay(int $orderId, string $channelOrderNo = '', ?int $payChannel = null, ?string $payPassword = null)
    {
        $order = Order::findOrFail($orderId);

        if ($order->status != Order::STATUS_PENDING_PAY) {
            throw new \Exception('订单状态异常');
        }

        if ($order->is_expired) {
            throw new \Exception('订单已过期');
        }

        $channel = $payChannel ?? (int) $order->pay_channel;

        // 第三方：创建支付单，不直接标记已付
        if (in_array($channel, [Order::PAY_WECHAT, Order::PAY_ALIPAY], true)) {
            /** @var PaymentService $paymentService */
            $paymentService = app(PaymentService::class);
            return $paymentService->createPayment($order, $channel);
        }

        /** @var UserService $userService */
        $userService = app(UserService::class);
        $userService->assertPayPassword($order->buyer_id, $payPassword);

        return DB::transaction(function () use ($orderId, $channel) {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if ($order->status != Order::STATUS_PENDING_PAY) {
                throw new \Exception('订单状态异常');
            }

            $buyer = User::lockForUpdate()->find($order->buyer_id);
            if (!$buyer || $buyer->balance < $order->pay_amount) {
                throw new \Exception('余额不足');
            }

            $this->financeService->recordTransaction(
                $order->order_no,
                $order->buyer_id,
                Transaction::TYPE_PAY,
                Transaction::DIRECTION_OUT,
                $order->pay_amount,
                Order::PAY_BALANCE
            );

            $buyer->frozen_amount += (float) $order->pay_amount;
            $buyer->save();

            $order->pay_channel = Order::PAY_BALANCE;
            $order->pay_status = 1;
            $order->pay_time = now();
            $order->status = Order::STATUS_PENDING_INSPECT;
            $order->save();

            $this->messageService->sendOrder($order->seller_id, 2, '收到新订单', "您的账号已被下单，订单号{$order->order_no}，请配合后续操作", $order->id);
            $this->messageService->sendOrder($order->buyer_id, 1, '支付成功', "订单{$order->order_no}支付成功，等待验号", $order->id);

            return $order;
        });
    }

    public function cancel(int $orderId, int $userId, string $reason = ''): Order
    {
        return DB::transaction(function () use ($orderId, $userId, $reason) {
            $order = Order::where('id', $orderId)
                ->where('buyer_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($order->status, [Order::STATUS_PENDING_PAY, Order::STATUS_PENDING_INSPECT])) {
                throw new \Exception('订单无法取消');
            }

            $order->status = Order::STATUS_CANCELLED;
            $order->cancel_time = now();
            $order->cancel_reason = $reason;
            $order->save();

            $this->accountService->unlock($order->account_id);

            if ($order->pay_status == 1) {
                // 统一退款入口：渠道退款 + 财务记账（余额分支由 PaymentService 内部处理）
                // 订单此时已是「已取消」，故放宽状态校验且不覆盖取消状态
                $this->paymentService->refund($order, $reason ?: '订单取消退款', false, false);
                // 标记退款幂等，防止并发下重复退款
                $order->pay_status = 2;
                $order->refund_status = 1;
                $order->save();
            }

            $this->messageService->sendOrder($order->seller_id, 2, '订单已取消', "订单{$order->order_no}已被买家取消", $order->id);

            return $order;
        });
    }

    public function confirmInspect(int $orderId, int $inspectorId, int $result, array $reportData = []): Order
    {
        return DB::transaction(function () use ($orderId, $inspectorId, $result, $reportData) {
            $order = Order::findOrFail($orderId);

            if ($order->status != Order::STATUS_PENDING_INSPECT) {
                throw new \Exception('订单状态异常，无法验号');
            }

            $inspector = User::find($inspectorId);
            if (!$inspector || (int) $inspector->role !== 3) {
                throw new \Exception('无权操作，仅管理员可验号');
            }

            $order->inspector_id = $inspectorId;
            $order->inspect_time = now();
            $order->inspect_status = $result;

            // 存疑：不做订单状态迁移，保持待验号转入人工复核
            if ((int) $result === 3) {
                $order->save();

                Account::where('id', $order->account_id)->update([
                    'inspect_status' => 3,
                    'inspect_report_id' => $reportData['id'] ?? null,
                ]);

                $this->messageService->sendOrder($order->buyer_id, 1, '验号结果通知', "订单{$order->order_no}验号存疑，平台正在人工复核", $order->id);

                return $order;
            }

            $order->status = $result == 1 ? Order::STATUS_PENDING_BIND : Order::STATUS_INSPECT_MISMATCH;

            if ($result == 1) {
                $order->bind_status = 0;
            }

            $order->save();

            Account::where('id', $order->account_id)->update([
                'inspect_status' => $result,
                'inspect_report_id' => $reportData['id'] ?? null,
            ]);

            if ($result == 2) {
                $this->accountService->unlock($order->account_id);
            }

            // 验号结果通知买家
            $inspectResultText = $result == 1 ? '验号通过' : '验号不符';
            $this->messageService->sendOrder($order->buyer_id, 1, '验号结果通知', "订单{$order->order_no}{$inspectResultText}", $order->id);
            if ($result == 1) {
                $this->messageService->sendOrder($order->seller_id, 2, '验号通过', "订单{$order->order_no}验号通过，请配合换绑", $order->id);
            }

            return $order;
        });
    }

    /**
     * 开始验号：仅登记验号员，订单保持「待验号」，不做状态迁移
     */
    public function startInspect(int $orderId, int $inspectorId): Order
    {
        $order = Order::findOrFail($orderId);

        if ($order->status != Order::STATUS_PENDING_INSPECT) {
            throw new \Exception('订单状态异常');
        }

        $order->inspector_id = $inspectorId;
        $order->save();

        return $order;
    }

    public function startBind(int $orderId): Order
    {
        $order = Order::findOrFail($orderId);

        if ($order->status != Order::STATUS_PENDING_BIND) {
            throw new \Exception('订单状态异常');
        }

        $order->bind_status = 1;
        $order->save();

        return $order;
    }

    public function completeBind(int $orderId): Order
    {
        $order = Order::findOrFail($orderId);

        if ($order->status != Order::STATUS_PENDING_BIND) {
            throw new \Exception('订单状态异常');
        }

        $order->bind_status = 2;
        $order->bind_time = now();
        $order->status = Order::STATUS_PENDING_CONFIRM;
        $order->save();

        $this->messageService->sendOrder($order->buyer_id, 1, '换绑完成', "订单{$order->order_no}换绑已完成，请确认收货", $order->id);

        return $order;
    }

    public function confirmReceive(int $orderId, int $userId): Order
    {
        return DB::transaction(function () use ($orderId, $userId) {
            $order = Order::where('id', $orderId)
                ->where('buyer_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status != Order::STATUS_PENDING_CONFIRM) {
                throw new \Exception('当前状态无法确认收货');
            }

            $order->status = Order::STATUS_COMPLETED;
            $order->confirm_time = now();
            $order->complete_time = now();
            $order->save();

            $this->financeService->settle($order);
            $this->creditService->addLog($order->buyer_id, 1, '交易完成', 0.5, 'order', $order->id);
            $this->creditService->addLog($order->seller_id, 1, '交易完成', 0.5, 'order', $order->id);

            $this->accountService->markSold($order->account_id);

            $this->messageService->sendOrder($order->seller_id, 2, '交易完成', "订单{$order->order_no}买家已确认收货，货款已结算", $order->id);
            $this->messageService->sendOrder($order->buyer_id, 1, '交易完成', "订单{$order->order_no}交易完成，请对本次交易进行评价", $order->id);

            return $order;
        });
    }

    /**
     * 买家申请退款（卖家审批流程）
     */
    public function requestRefund(int $orderId, int $userId, string $reason, array $evidence = []): Order
    {
        $order = Order::where('id', $orderId)
            ->where('buyer_id', $userId)
            ->firstOrFail();

        if (!in_array($order->status, [Order::STATUS_PENDING_INSPECT, Order::STATUS_INSPECT_MISMATCH, Order::STATUS_PENDING_BIND])) {
            throw new \Exception('当前状态无法申请退款');
        }

        $order->refund_reason = $reason;
        $order->refund_evidence = !empty($evidence) ? $evidence : null;
        $order->refund_status = 0; // 待卖家处理
        $order->save();

        $this->messageService->sendOrder($order->seller_id, 2, '退款申请', "买家申请退款，订单{$order->order_no}，请尽快处理", $order->id);

        return $order;
    }

    /**
     * 卖家同意退款（统一走渠道退款 + 财务记账）
     */
    public function approveRefund(int $orderId, int $sellerId): Order
    {
        return DB::transaction(function () use ($orderId, $sellerId) {
            $order = Order::where('id', $orderId)
                ->where('seller_id', $sellerId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $order->refund_status !== 0) {
                throw new \Exception('退款申请已处理');
            }

            $reason = $order->refund_reason ?: '卖家同意退款';
            $this->paymentService->refund($order, $reason, true, true);
            $this->accountService->unlock($order->account_id);

            $order = $order->fresh();
            $this->messageService->sendOrder($order->buyer_id, 1, '退款成功', "卖家已同意退款，订单{$order->order_no}退款已到账", $order->id);

            return $order;
        });
    }

    /**
     * 卖家拒绝退款（转入仲裁）
     */
    public function rejectRefund(int $orderId, int $sellerId, string $reason): Order
    {
        return DB::transaction(function () use ($orderId, $sellerId, $reason) {
            $order = Order::where('id', $orderId)
                ->where('seller_id', $sellerId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->refund_status !== 0) {
                throw new \Exception('退款申请已处理');
            }

            $order->refund_status = 2;
            $order->refund_reject_reason = $reason;
            $order->save();

            $this->messageService->sendOrder($order->buyer_id, 1, '退款被拒绝', "卖家拒绝了您的退款申请，订单{$order->order_no}，可发起申诉", $order->id);

            return $order;
        });
    }

    public function createAppeal(int $orderId, int $userId, int $userType, array $data): \App\Models\Appeal
    {
        $order = Order::findOrFail($orderId);

        if (!in_array($order->status, [Order::STATUS_PENDING_CONFIRM, Order::STATUS_COMPLETED])) {
            throw new \Exception('当前状态无法申诉');
        }

        if ($userType == 1 && $order->buyer_id != $userId) {
            throw new \Exception('无权操作');
        }
        if ($userType == 2 && $order->seller_id != $userId) {
            throw new \Exception('无权操作');
        }

        $appeal = \App\Models\Appeal::create([
            'order_id' => $orderId,
            'order_no' => $order->order_no,
            'user_id' => $userId,
            'user_type' => $userType,
            'defendant_id' => $userType == 1 ? $order->seller_id : $order->buyer_id,
            'appeal_type' => $data['appeal_type'] ?? 5,
            'reason' => $data['reason'],
            'evidence' => $data['evidence'] ?? [],
            'status' => 0,
        ]);

        $order->status = Order::STATUS_APPEAL;
        $order->save();

        return $appeal;
    }

    public function handleAppeal(int $appealId, int $handlerId, int $verdict, float $verdictAmount = 0, string $detail = ''): Order
    {
        return DB::transaction(function () use ($appealId, $handlerId, $verdict, $verdictAmount, $detail) {
            $appeal = \App\Models\Appeal::lockForUpdate()->findOrFail($appealId);
            $order = Order::lockForUpdate()->findOrFail($appeal->order_id);

            if ($appeal->status == 2) {
                throw new \Exception('该申诉已裁决，不可重复处理');
            }

            $meta = [];
            if (!empty($appeal->verdict_detail)) {
                $decoded = json_decode($appeal->verdict_detail, true);
                if (is_array($decoded)) {
                    $meta = $decoded;
                } elseif (preg_match('/original_status:(\d+)/', $appeal->verdict_detail, $m)) {
                    $meta['original_status'] = (int) $m[1];
                }
            }

            $meta['admin_detail'] = $detail;
            $meta['handled_at'] = now()->toIso8601String();
            $isCompensateClaim = !empty($meta['is_compensate_claim']);

            $appeal->status = 2;
            $appeal->handler_id = $handlerId;
            $appeal->verdict = $verdict;
            $appeal->verdict_amount = $verdictAmount;
            $appeal->verdict_detail = json_encode($meta, JSON_UNESCAPED_UNICODE);
            $appeal->verdict_time = now();
            $appeal->save();

            if ($isCompensateClaim && in_array($verdict, [1, 2], true)) {
                // 找回包赔：只发放包赔金，避免与退款叠加双倍赔付
                $order->status = Order::STATUS_REFUNDED;
                $order->remark = $verdict == 2
                    ? ('包赔部分赔付：' . $verdictAmount)
                    : '找回包赔已赔付';
                $order->save();

                $already = \App\Models\Transaction::where('order_no', $order->order_no)
                    ->where('type', \App\Models\Transaction::TYPE_COMPENSATE)
                    ->where('status', 1)
                    ->exists();
                if (!$already) {
                    $compensateAmount = null;
                    if ($verdict == 2 && $verdictAmount > 0) {
                        $compensateAmount = $verdictAmount;
                    } elseif (!empty($meta['expected_amount']) && (float) $meta['expected_amount'] > 0) {
                        $compensateAmount = (float) $meta['expected_amount'];
                    }
                    $this->financeService->compensate($order, $compensateAmount);
                }
            } elseif ($verdict == 1) {
                // 全额退款：走统一渠道退款
                $this->paymentService->refund($order, '申诉裁决全额退款', true, false);
                $this->accountService->unlock($order->account_id);
                $order = $order->fresh();
            } elseif ($verdict == 2) {
                // 部分退款：渠道按金额退 + 财务记账
                if ($verdictAmount <= 0) {
                    throw new \Exception('部分退款金额无效');
                }
                $this->paymentService->partialRefund($order, $verdictAmount, '申诉裁决部分退款', true);
                $this->accountService->unlock($order->account_id);
                $order = $order->fresh();
            } elseif ($verdict == 4) {
                $this->creditService->addLog($order->seller_id, 6, '保证金扣除', -5, 'appeal', $appealId);
            } else {
                // 驳回：恢复原订单状态（若有记录），否则完成
                $original = isset($meta['original_status']) ? (int) $meta['original_status'] : Order::STATUS_COMPLETED;
                $order->status = $original === Order::STATUS_APPEAL ? Order::STATUS_COMPLETED : $original;
                $order->save();
            }

            $order->handler_id = $handlerId;
            $order->save();

            return $order;
        });
    }

    public function getOrder(int $orderId, ?int $userId = null): Order
    {
        $query = Order::with(['buyer:id,nickname,avatar', 'seller:id,nickname,avatar', 'account', 'inspectReport', 'bindTransfer']);

        if ($userId !== null) {
            $query->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            });
        }

        return $query->findOrFail($orderId);
    }

    public function getOrderByNo(string $orderNo): Order
    {
        return Order::where('order_no', $orderNo)->firstOrFail();
    }

    public function listBuyerOrders(int $buyerId, array $filters, int $perPage = 20)
    {
        $query = Order::where('buyer_id', $buyerId)->with(['account', 'seller:id,nickname']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function listSellerOrders(int $sellerId, array $filters, int $perPage = 20)
    {
        $query = Order::where('seller_id', $sellerId)->with(['account', 'buyer:id,nickname']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function listAdminOrders(array $filters, int $perPage = 20)
    {
        $query = Order::with(['buyer:id,nickname,phone', 'seller:id,nickname,phone', 'account']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['buyer_id'])) {
            $query->where('buyer_id', $filters['buyer_id']);
        }

        if (!empty($filters['seller_id'])) {
            $query->where('seller_id', $filters['seller_id']);
        }

        if (!empty($filters['keyword'])) {
            $query->where('order_no', 'like', "%{$filters['keyword']}%");
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }

    public function expirePendingOrders(): int
    {
        $orders = Order::where('status', Order::STATUS_PENDING_PAY)
            ->where('expire_time', '<', now())
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            try {
                DB::transaction(function () use ($order, &$count) {
                    $order->status = Order::STATUS_CANCELLED;
                    $order->cancel_time = now();
                    $order->cancel_reason = '订单超时自动取消';
                    $order->save();

                    $this->accountService->unlock($order->account_id);
                    $count++;
                });
            } catch (\Exception $e) {
                \Log::error('订单过期处理失败', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            }
        }

        return $count;
    }

    /**
     * 订单阶段安全下发账号凭证（密码解密 + 审计）
     */
    public function revealCredentials(int $orderId, User $actor): array
    {
        $order = Order::with('account')->findOrFail($orderId);

        if ((int) $order->pay_status !== 1) {
            throw new \Exception('订单未支付，无法查看账号凭证');
        }

        $isBuyer = (int) $actor->id === (int) $order->buyer_id;
        $isAdmin = (int) $actor->role === 3;

        $buyerStatuses = [
            Order::STATUS_PENDING_BIND,
            Order::STATUS_PENDING_CONFIRM,
            Order::STATUS_COMPLETED,
        ];
        $adminStatuses = [
            Order::STATUS_PENDING_INSPECT,
            Order::STATUS_INSPECTED,
            Order::STATUS_INSPECT_MISMATCH,
            Order::STATUS_PENDING_BIND,
            Order::STATUS_PENDING_CONFIRM,
            Order::STATUS_COMPLETED,
            Order::STATUS_APPEAL,
        ];

        if ($isAdmin) {
            if (!in_array((int) $order->status, $adminStatuses, true)) {
                throw new \Exception('当前订单状态不允许查看凭证');
            }
        } elseif ($isBuyer) {
            if (!in_array((int) $order->status, $buyerStatuses, true)) {
                throw new \Exception('验号通过并进入换绑后才可查看账号密码');
            }
        } else {
            throw new \Exception('无权查看该订单凭证');
        }

        $account = $order->account;
        if (!$account) {
            throw new \Exception('关联账号不存在');
        }

        $password = '';
        try {
            $password = decrypt($account->password);
        } catch (\Throwable $e) {
            // 兼容历史明文
            $password = (string) $account->password;
        }

        app(AuditLogService::class)->record(
            (int) $actor->id,
            $actor->nickname ?? $actor->phone ?? 'user',
            'order',
            'reveal_credentials',
            [
                'target_type' => 'order',
                'target_id' => $order->id,
                'detail' => [
                    'account_id' => $account->id,
                    'actor_role' => $actor->role,
                ],
            ]
        );

        return [
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'game_name' => $account->game_name,
            'server_name' => $account->server_name,
            'role_name' => $account->role_name,
            'password' => $password,
            'revealed_at' => now()->toDateTimeString(),
        ];
    }
}
