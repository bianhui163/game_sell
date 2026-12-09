<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Transaction;
use App\Models\SysConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    protected FinanceService $financeService;
    protected PaymentGateway $gateway;
    protected MessageService $messageService;

    public function __construct(
        FinanceService $financeService,
        PaymentGateway $gateway,
        MessageService $messageService
    ) {
        $this->financeService = $financeService;
        $this->gateway = $gateway;
        $this->messageService = $messageService;
    }

    /**
     * 配置：优先 SysConfig，其次 config/payment.php
     */
    protected function getConfig(string $key, string $default = ''): string
    {
        $config = SysConfig::where('key', $key)->first();
        if ($config) {
            return (string) $config->value;
        }
        return (string) config('payment.' . $key, $default);
    }

    /**
     * 创建支付订单
     * 余额：即时扣款并更新订单
     * 微信/支付宝：仅创建支付单，待回调后入账
     */
    public function createPayment(Order $order, int $payChannel, ?string $payPassword = null): array
    {
        if ($order->status !== Order::STATUS_PENDING_PAY) {
            throw new \Exception('订单状态异常');
        }

        if ($order->is_expired) {
            throw new \Exception('订单已过期');
        }

        $payOrderNo = 'PAY' . date('YmdHis') . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);

        $order->pay_order_no = $payOrderNo;
        $order->pay_channel = $payChannel;
        $order->save();

        switch ($payChannel) {
            case Order::PAY_WECHAT:
                return $this->gateway->createWechat($order, $payOrderNo);
            case Order::PAY_ALIPAY:
                return $this->gateway->createAlipay($order, $payOrderNo);
            case Order::PAY_BALANCE:
                return $this->payWithBalance($order, $payPassword);
            default:
                throw new \Exception('支付方式不正确');
        }
    }

    protected function payWithBalance(Order $order, ?string $payPassword = null): array
    {
        /** @var UserService $userService */
        $userService = app(UserService::class);
        $userService->assertPayPassword($order->buyer_id, $payPassword);

        $buyer = User::findOrFail($order->buyer_id);

        if ($buyer->balance < $order->pay_amount) {
            throw new \Exception('余额不足');
        }

        DB::transaction(function () use ($order, $buyer) {
            $this->financeService->recordTransaction(
                $order->order_no,
                $order->buyer_id,
                Transaction::TYPE_PAY,
                Transaction::DIRECTION_OUT,
                $order->pay_amount,
                Order::PAY_BALANCE,
                '余额支付订单：' . $order->order_no
            );

            $buyer->refresh();
            $buyer->frozen_amount += $order->pay_amount;
            $buyer->save();

            $order->pay_status = 1;
            $order->pay_channel = Order::PAY_BALANCE;
            $order->pay_time = now();
            $order->status = Order::STATUS_PENDING_INSPECT;
            $order->save();
        });

        $this->notifyPaid($order);

        return [
            'pay_channel' => Order::PAY_BALANCE,
            'pay_order_no' => $order->pay_order_no,
            'amount' => (float) $order->pay_amount,
            'pay_status' => 1,
            'message' => '支付成功',
            'qr_code' => null,
            'pay_url' => null,
        ];
    }

    /**
     * 支付回调处理（幂等）
     * 微信/支付宝到账不扣平台余额，仅记流水并更新订单
     */
    public function handlePaymentCallback(string $payOrderNo, string $channelOrderNo, float $amount, int $payChannel): bool
    {
        $order = null;
        $ok = DB::transaction(function () use ($payOrderNo, $channelOrderNo, $amount, $payChannel, &$order) {
            $order = Order::where('pay_order_no', $payOrderNo)->lockForUpdate()->first();

            if (!$order) {
                Log::error('支付回调订单不存在', ['pay_order_no' => $payOrderNo]);
                return false;
            }

            if ($order->status !== Order::STATUS_PENDING_PAY || (int) $order->pay_status === 1) {
                Log::warning('订单已处理过支付回调', ['order_no' => $order->order_no, 'status' => $order->status]);
                return true;
            }

            if (abs((float) $order->pay_amount - $amount) > 0.01) {
                Log::error('支付金额不匹配', [
                    'order_no' => $order->order_no,
                    'expected' => $order->pay_amount,
                    'actual' => $amount,
                ]);
                return false;
            }

            $order->pay_status = 1;
            $order->pay_time = now();
            $order->pay_channel = $payChannel;
            if ($channelOrderNo) {
                $order->remark = trim(($order->remark ? $order->remark . ' | ' : '') . 'channel_order_no:' . $channelOrderNo);
            }
            $order->status = Order::STATUS_PENDING_INSPECT;
            $order->save();

            $user = User::find($order->buyer_id);
            Transaction::create([
                'order_no' => $order->order_no,
                'user_id' => $order->buyer_id,
                'type' => Transaction::TYPE_PAY,
                'direction' => Transaction::DIRECTION_OUT,
                'amount' => $order->pay_amount,
                'balance_before' => $user ? $user->balance : 0,
                'balance_after' => $user ? $user->balance : 0,
                'channel' => $payChannel,
                'status' => 1,
                'remark' => '第三方支付订单：' . $order->order_no . ($channelOrderNo ? " ({$channelOrderNo})" : ''),
                'operator' => 'system',
            ]);

            Log::info('支付回调处理成功', ['order_no' => $order->order_no]);
            return true;
        });

        if ($ok && $order && (int) $order->pay_status === 1) {
            $this->notifyPaid($order);
        }

        return (bool) $ok;
    }

    /**
     * 创建充值支付单（禁止直接加余额）
     */
    public function createRecharge(int $userId, float $amount, int $payChannel): array
    {
        if ($amount < 1 || $amount > 10000) {
            throw new \Exception('充值金额需在 1-10000 元之间');
        }
        if (!in_array($payChannel, [Order::PAY_WECHAT, Order::PAY_ALIPAY], true)) {
            throw new \Exception('充值仅支持微信或支付宝');
        }

        $payOrderNo = 'REC' . date('YmdHis') . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $expireMinutes = (int) config('payment.order.expire_minutes', 30);

        Cache::put('recharge_pending_' . $payOrderNo, [
            'user_id' => $userId,
            'amount' => round($amount, 2),
            'channel' => $payChannel,
            'status' => 'pending',
            'created_at' => now()->toIso8601String(),
        ], $expireMinutes * 60);

        $pseudo = new Order();
        $pseudo->pay_amount = $amount;
        $pseudo->order_no = $payOrderNo;

        $result = $payChannel === Order::PAY_WECHAT
            ? $this->gateway->createWechat($pseudo, $payOrderNo)
            : $this->gateway->createAlipay($pseudo, $payOrderNo);

        $result['biz_type'] = 'recharge';
        $result['pay_status'] = 0;
        $result['message'] = '请完成支付';

        return $result;
    }

    /**
     * 查询充值支付状态
     */
    public function queryRechargeStatus(string $payOrderNo, int $userId): array
    {
        $done = Transaction::where('order_no', $payOrderNo)
            ->where('user_id', $userId)
            ->where('type', Transaction::TYPE_RECHARGE)
            ->where('status', 1)
            ->first();

        if ($done) {
            return [
                'pay_status' => 1,
                'pay_order_no' => $payOrderNo,
                'amount' => (float) $done->amount,
                'biz_type' => 'recharge',
            ];
        }

        $pending = Cache::get('recharge_pending_' . $payOrderNo);
        if (!$pending || (int) ($pending['user_id'] ?? 0) !== $userId) {
            throw new \Exception('充值单不存在或已过期');
        }

        return [
            'pay_status' => 0,
            'pay_order_no' => $payOrderNo,
            'amount' => (float) $pending['amount'],
            'biz_type' => 'recharge',
        ];
    }

    public function handleRechargeCallback(string $payOrderNo, string $channelOrderNo, float $amount, int $payChannel): bool
    {
        // 短时互斥，避免并发回调双入账（file/redis Cache::add 均可）
        $lockKey = 'recharge_lock_' . $payOrderNo;
        if (!Cache::add($lockKey, 1, 30)) {
            usleep(150000);
            return Transaction::where('order_no', $payOrderNo)
                ->where('type', Transaction::TYPE_RECHARGE)
                ->where('status', 1)
                ->exists();
        }

        try {
            $exists = Transaction::where('order_no', $payOrderNo)
                ->where('type', Transaction::TYPE_RECHARGE)
                ->where('status', 1)
                ->exists();
            if ($exists) {
                Cache::forget('recharge_pending_' . $payOrderNo);
                return true;
            }

            $pending = Cache::get('recharge_pending_' . $payOrderNo);
            if (!$pending) {
                return false;
            }

            if (abs((float) $pending['amount'] - $amount) > 0.01) {
                Log::error('充值金额不匹配', ['pay_order_no' => $payOrderNo, 'expected' => $pending['amount'], 'actual' => $amount]);
                return false;
            }

            $this->financeService->recharge(
                (int) $pending['user_id'],
                (float) $pending['amount'],
                $payChannel,
                $payOrderNo,
                $channelOrderNo
            );

            Cache::forget('recharge_pending_' . $payOrderNo);
            Log::info('充值回调成功', ['pay_order_no' => $payOrderNo]);
            return true;
        } finally {
            Cache::forget($lockKey);
        }
    }

    /**
     * 带验签的回调入口
     */
    public function handleVerifiedCallback(string $channel, array $payload): bool
    {
        if (!$this->gateway->verifyCallback($channel, $payload)) {
            Log::error('支付回调验签失败', ['channel' => $channel, 'payload' => $payload]);
            throw new \Exception('签名校验失败');
        }

        $normalized = $this->normalizeCallbackBusinessFields($channel, $payload);

        $payOrderNo = (string) ($normalized['pay_order_no'] ?? '');
        $channelOrderNo = (string) ($normalized['channel_order_no'] ?? ('CH' . time()));
        $amount = (float) ($normalized['amount'] ?? 0);
        $payChannel = $channel === 'alipay' ? Order::PAY_ALIPAY : Order::PAY_WECHAT;

        if ($payOrderNo === '') {
            throw new \Exception('回调缺少商户单号');
        }

        if (strpos($payOrderNo, 'REC') === 0) {
            return $this->handleRechargeCallback($payOrderNo, $channelOrderNo, $amount, $payChannel);
        }

        return $this->handlePaymentCallback($payOrderNo, $channelOrderNo, $amount, $payChannel);
    }

    /**
     * 从 HTTP 请求组装验签 + 业务字段（微信 V3 需 headers + raw body）
     */
    public function buildCallbackPayload(Request $request, string $channel): array
    {
        $channel = strtolower($channel);
        if ($channel === 'wechat') {
            $body = (string) $request->getContent();
            $payload = [
                'timestamp' => (string) $request->header('Wechatpay-Timestamp', $request->header('WECHATPAY-TIMESTAMP', '')),
                'nonce' => (string) $request->header('Wechatpay-Nonce', $request->header('WECHATPAY-NONCE', '')),
                'signature' => (string) $request->header('Wechatpay-Signature', $request->header('WECHATPAY-SIGNATURE', '')),
                'serial' => (string) $request->header('Wechatpay-Serial', $request->header('WECHATPAY-SERIAL', '')),
                'body' => $body,
            ];
            $json = json_decode($body, true);
            if (is_array($json)) {
                $payload = array_merge($payload, $json);
                if (!empty($json['resource']) && is_array($json['resource'])) {
                    $decrypted = $this->gateway->decryptWechatResource($json['resource']);
                    if ($decrypted) {
                        $payload['resource_decrypted'] = $decrypted;
                        if (!empty($decrypted['out_trade_no'])) {
                            $payload['out_trade_no'] = $decrypted['out_trade_no'];
                        }
                        if (!empty($decrypted['transaction_id'])) {
                            $payload['transaction_id'] = $decrypted['transaction_id'];
                        }
                        if (isset($decrypted['amount']['total'])) {
                            $payload['amount_total'] = $decrypted['amount']['total'];
                        }
                    }
                }
            }
            return array_merge($payload, $request->all());
        }

        return $request->all();
    }

    protected function normalizeCallbackBusinessFields(string $channel, array $payload): array
    {
        $channel = strtolower($channel);
        $out = $payload;

        if ($channel === 'wechat') {
            $decrypted = $payload['resource_decrypted'] ?? null;
            if (is_array($decrypted)) {
                $out['pay_order_no'] = $decrypted['out_trade_no'] ?? ($out['pay_order_no'] ?? '');
                $out['channel_order_no'] = $decrypted['transaction_id'] ?? ($out['channel_order_no'] ?? '');
                if (isset($decrypted['amount']['total'])) {
                    $out['amount'] = ((int) $decrypted['amount']['total']) / 100;
                }
            } else {
                $out['pay_order_no'] = $payload['out_trade_no'] ?? ($payload['pay_order_no'] ?? '');
                $out['channel_order_no'] = $payload['transaction_id'] ?? ($payload['channel_order_no'] ?? '');
                if (isset($payload['amount_total'])) {
                    $out['amount'] = ((int) $payload['amount_total']) / 100;
                }
            }
        }

        if ($channel === 'alipay') {
            $out['pay_order_no'] = $payload['out_trade_no'] ?? ($payload['pay_order_no'] ?? '');
            $out['channel_order_no'] = $payload['trade_no'] ?? ($payload['channel_order_no'] ?? '');
            $out['amount'] = $payload['total_amount'] ?? ($payload['amount'] ?? 0);
        }

        if (empty($out['pay_order_no']) && !empty($payload['pay_order_no'])) {
            $out['pay_order_no'] = $payload['pay_order_no'];
        }
        if (empty($out['channel_order_no']) && !empty($payload['channel_order_no'])) {
            $out['channel_order_no'] = $payload['channel_order_no'];
        }
        if (!isset($out['amount']) && isset($payload['amount'])) {
            $out['amount'] = $payload['amount'];
        }

        return $out;
    }

    protected function notifyPaid(Order $order): void
    {
        try {
            $this->messageService->sendOrder(
                $order->seller_id,
                2,
                '收到新订单',
                "您的账号已被下单，订单号{$order->order_no}，请配合后续操作",
                $order->id
            );
            $this->messageService->sendOrder(
                $order->buyer_id,
                1,
                '支付成功',
                "订单{$order->order_no}支付成功，等待验号",
                $order->id
            );
        } catch (\Throwable $e) {
            Log::warning('支付成功通知失败: ' . $e->getMessage());
        }
    }

    /**
     * 渠道退款 + 财务记账（统一入口）
     *
     * @param  bool  $markRefunded  是否将订单置为已退款（强制取消场景可设 false，仅记账+渠道退）
     * @param  bool  $strictStatus  是否校验可退款状态（强制取消/申诉可放宽）
     */
    public function refund(Order $order, string $reason = '', bool $markRefunded = true, bool $strictStatus = true): array
    {
        return DB::transaction(function () use ($order, $reason, $markRefunded, $strictStatus) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ((int) $order->pay_status !== 1) {
                throw new \Exception('订单未支付，无需退款');
            }

            if ($strictStatus) {
                $refundableStatuses = [
                    Order::STATUS_PENDING_INSPECT,
                    Order::STATUS_INSPECTED,
                    Order::STATUS_INSPECT_MISMATCH,
                    Order::STATUS_PENDING_BIND,
                    Order::STATUS_PENDING_CONFIRM,
                    Order::STATUS_APPEAL,
                ];
                if (!in_array((int) $order->status, $refundableStatuses, true)) {
                    throw new \Exception('当前订单状态无法退款');
                }
            }

            if (in_array((int) $order->status, [Order::STATUS_REFUNDED, Order::STATUS_CANCELLED], true)
                && (int) $order->refund_status === 1) {
                throw new \Exception('订单已退款，请勿重复操作');
            }

            $already = Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_REFUND)
                ->where('status', 1)
                ->exists();
            if ($already) {
                throw new \Exception('订单已退款，请勿重复操作');
            }

            $refundNo = 'REF' . date('YmdHis') . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $result = ['amount' => (float) $order->pay_amount, 'status' => 'success', 'refund_no' => $refundNo];

            // 非余额：先走渠道退款，再记财务流水（避免只记账不退渠道）
            if ((int) $order->pay_channel !== Order::PAY_BALANCE) {
                switch ((int) $order->pay_channel) {
                    case Order::PAY_WECHAT:
                        $result = array_merge($result, $this->gateway->refundWechat($order, $refundNo));
                        break;
                    case Order::PAY_ALIPAY:
                        $result = array_merge($result, $this->gateway->refundAlipay($order, $refundNo));
                        break;
                    default:
                        throw new \Exception('支付渠道异常');
                }
            }

            $this->financeService->refund($order);

            $order->refund_status = 1;
            $order->refund_reason = $reason ?: ($order->refund_reason ?: '订单退款');
            if ($markRefunded) {
                $order->status = Order::STATUS_REFUNDED;
            }
            $order->save();

            return $result;
        });
    }

    /**
     * 部分退款：渠道按金额退 + 财务记账
     */
    public function partialRefund(Order $order, float $amount, string $reason = '', bool $markRefunded = true): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \Exception('退款金额无效');
        }

        return DB::transaction(function () use ($order, $amount, $reason, $markRefunded) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ((int) $order->pay_status !== 1) {
                throw new \Exception('订单未支付，无需退款');
            }

            $refunded = (float) Transaction::where('order_no', $order->order_no)
                ->where('type', Transaction::TYPE_REFUND)
                ->where('status', 1)
                ->sum('amount');
            if ($refunded + $amount > (float) $order->pay_amount + 0.01) {
                throw new \Exception('退款金额超过可退额度');
            }

            $refundNo = 'REF' . date('YmdHis') . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $result = ['amount' => $amount, 'status' => 'success', 'refund_no' => $refundNo];

            if ((int) $order->pay_channel !== Order::PAY_BALANCE) {
                switch ((int) $order->pay_channel) {
                    case Order::PAY_WECHAT:
                        $result = array_merge($result, $this->gateway->refundWechat($order, $refundNo, $amount));
                        break;
                    case Order::PAY_ALIPAY:
                        $result = array_merge($result, $this->gateway->refundAlipay($order, $refundNo, $amount));
                        break;
                    default:
                        throw new \Exception('支付渠道异常');
                }
            }

            $this->financeService->partialRefund($order, $amount);

            $order->refund_status = 1;
            $order->refund_reason = $reason ?: ($order->refund_reason ?: ('部分退款：' . $amount));
            $order->remark = trim(($order->remark ? $order->remark . '；' : '') . '部分退款：' . number_format($amount, 2, '.', ''));
            if ($markRefunded) {
                $order->status = Order::STATUS_REFUNDED;
            }
            $order->save();

            return $result;
        });
    }

    public function queryPaymentStatus(Order $order): array
    {
        switch ((int) $order->pay_channel) {
            case Order::PAY_WECHAT:
                return $this->gateway->queryWechat($order);
            case Order::PAY_ALIPAY:
                return $this->gateway->queryAlipay($order);
            default:
                return [
                    'pay_status' => (int) $order->pay_status,
                    'pay_time' => $order->pay_time,
                    'order_status' => (int) $order->status,
                    'pay_order_no' => $order->pay_order_no,
                ];
        }
    }

    public function getGateway(): PaymentGateway
    {
        return $this->gateway;
    }
}
