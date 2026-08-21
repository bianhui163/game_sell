<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Order;
use App\Services\PaymentService;
use App\Services\FinanceService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    protected PaymentService $paymentService;
    protected FinanceService $financeService;

    public function __construct(PaymentService $paymentService, FinanceService $financeService)
    {
        $this->paymentService = $paymentService;
        $this->financeService = $financeService;
    }

    /**
     * 创建支付订单
     */
    public function create(Request $request)
    {
        $this->validate($request, [
            'order_id' => 'required|integer',
            'pay_channel' => 'required|integer|in:1,2,3'
        ]);

        try {
            $order = Order::findOrFail($request->order_id);
            
            // 验证订单所有权
            if ($order->buyer_id !== $request->user()->id) {
                return $this->error('无权操作此订单', 403);
            }

            $result = $this->paymentService->createPayment($order, $request->pay_channel);

            return $this->success($result, '支付订单创建成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 查询支付状态（订单号或充值单号 REC*）
     */
    public function query(Request $request, $orderNo)
    {
        try {
            if (strpos((string) $orderNo, 'REC') === 0) {
                $result = $this->paymentService->queryRechargeStatus((string) $orderNo, $request->user()->id);
                return $this->success($result);
            }

            $order = Order::where('order_no', $orderNo)->firstOrFail();

            if ($order->buyer_id !== $request->user()->id) {
                return $this->error('无权查询此订单', 403);
            }

            $result = $this->paymentService->queryPaymentStatus($order);

            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 支付回调（微信/支付宝）— 无需登录，需验签
     */
    public function callback(Request $request, string $channel)
    {
        try {
            $channel = in_array($channel, ['wechat', 'alipay'], true) ? $channel : 'wechat';
            $payload = $request->all();
            $result = $this->paymentService->handleVerifiedCallback($channel, $payload);

            return response()->json(['code' => 200, 'message' => $result ? 'success' : 'fail']);
        } catch (\Exception $e) {
            return response()->json(['code' => 500, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Mock 支付页：仅 PAYMENT_MODE=mock 可用
     */
    public function mockPay(Request $request)
    {
        if (config('payment.mode') !== 'mock' || app()->environment('production')) {
            return $this->error('仅 mock 模式可用', 403);
        }

        $this->validate($request, [
            'pay_order_no' => 'required|string',
            'amount' => 'required|numeric',
            'channel' => 'required|in:wechat,alipay',
        ]);

        $payload = [
            'pay_order_no' => $request->input('pay_order_no'),
            'channel_order_no' => 'MOCK' . date('YmdHis'),
            'amount' => $request->input('amount'),
        ];
        $payload['sign'] = $this->paymentService->getGateway()->mockSign($payload);

        try {
            $ok = $this->paymentService->handleVerifiedCallback($request->input('channel'), $payload);
            if ($request->expectsJson() || $request->wantsJson()) {
                return $this->success(['paid' => $ok], $ok ? '模拟支付成功' : '模拟支付失败');
            }
            return response(
                $ok
                    ? '<html><body><h2>模拟支付成功</h2><p>请返回页面刷新。</p></body></html>'
                    : '<html><body><h2>模拟支付失败</h2></body></html>',
                $ok ? 200 : 400
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 直接退款接口已废弃：请走订单退款申请/审批流程
     * POST /orders/{id}/refund-request → 卖家/管理员审批
     */
    public function refund(Request $request)
    {
        if ((int) $request->user()->role !== 3) {
            return $this->error('该接口已废弃，请使用订单退款申请流程', 410);
        }

        $this->validate($request, [
            'order_id' => 'required|integer',
            'reason' => 'required|string|max:200'
        ]);

        try {
            $order = Order::findOrFail($request->order_id);
            $result = $this->paymentService->refund($order, $request->reason);
            return $this->success($result, '退款成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 提现申请
     */
    public function withdraw(Request $request)
    {
        $this->validate($request, [
            'amount' => 'required|numeric|min:50',
            'channel' => 'required|integer|in:1,2,3',
            'account' => 'required|string|max:100',
            'account_name' => 'required_if:channel,3|string|max:50',
            'bank_name' => 'required_if:channel,3|string|max:50'
        ]);

        try {
            $user = $request->user();

            if ($user->balance < $request->amount) {
                return $this->error('余额不足');
            }

            $withdraw = $this->financeService->applyWithdraw(
                $user->id,
                $request->amount,
                $request->channel,
                $request->account,
                $request->input('account_name', ''),
                $request->input('bank_name', '')
            );

            return $this->success($withdraw, '提现申请已提交');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 提现记录
     */
    public function withdrawList(Request $request)
    {
        $user = $request->user();
        
        $withdraws = \App\Models\Withdraw::where('user_id', $user->id)
            ->orderBy('create_time', 'desc')
            ->paginate(20);

        // 用户可见自己的提现账号信息
        $withdraws->getCollection()->transform(function ($item) {
            return $item->makeVisible(['account', 'account_name', 'bank_name']);
        });

        return $this->successPaginate($withdraws);
    }

    /**
     * 余额查询
     */
    public function balance(Request $request)
    {
        $user = $request->user();

        return $this->success([
            'balance' => $user->balance,
            'frozen_amount' => $user->frozen_amount,
            'total_income' => $user->transactions()
                ->where('type', 4) // 结算类型
                ->sum('amount')
        ]);
    }

    /**
     * 充值：创建支付单，支付成功后回调入账
     */
    public function recharge(Request $request)
    {
        $this->validate($request, [
            'amount' => 'required|numeric|min:1|max:10000',
            'pay_channel' => 'required|integer|in:1,2'
        ]);

        try {
            $result = $this->paymentService->createRecharge(
                $request->user()->id,
                (float) $request->amount,
                (int) $request->pay_channel
            );

            return $this->success($result, '请完成支付');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}