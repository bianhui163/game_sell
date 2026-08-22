<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\OrderService;
use App\Services\InspectService;
use App\Models\BindTransfer;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponse;

    protected OrderService $orderService;
    protected InspectService $inspectService;

    public function __construct(OrderService $orderService, InspectService $inspectService)
    {
        $this->orderService = $orderService;
        $this->inspectService = $inspectService;
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'account_id' => 'required|integer',
            'pay_channel' => 'sometimes|integer|in:1,2,3',
            'inspect_fee' => 'sometimes|numeric|min:0',
            'compensate_fee' => 'sometimes|numeric|min:0',
            'compensate_type' => 'sometimes|integer|in:0,7,15',
        ]);

        try {
            $order = $this->orderService->create(
                $request->user()->id,
                $request->input('account_id'),
                $request->all()
            );
            return $this->success($order, '下单成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function pay(Request $request, int $id)
    {
        $this->validate($request, [
            'channel_order_no' => 'sometimes|string',
            'pay_channel' => 'sometimes|integer|in:1,2,3',
            'pay_password' => 'required_if:pay_channel,3|nullable|string|min:6|max:32',
        ]);

        try {
            $order = \App\Models\Order::findOrFail($id);
            if ($order->buyer_id !== $request->user()->id) {
                return $this->error('无权操作此订单', 403);
            }

            $result = $this->orderService->pay(
                $id,
                $request->input('channel_order_no', ''),
                $request->input('pay_channel'),
                $request->input('pay_password')
            );

            // 第三方返回支付参数；余额返回订单
            if (is_array($result)) {
                $paid = isset($result['pay_status']) && (int) $result['pay_status'] === 1;
                return $this->success($result, $paid ? '支付成功' : '请完成支付');
            }

            return $this->success($result, '支付成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function cancel(Request $request, int $id)
    {
        $this->validate($request, [
            'cancel_reason' => 'sometimes|string|max:200',
        ]);

        try {
            $order = $this->orderService->cancel($id, $request->user()->id, $request->input('cancel_reason', ''));
            return $this->success($order, '订单已取消');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function confirm(Request $request, int $id)
    {
        try {
            $order = $this->orderService->confirmReceive($id, $request->user()->id);
            return $this->success($order, '确认收货成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function show(Request $request, int $id)
    {
        try {
            $order = $this->orderService->getOrder($id, $request->user()->id);
            return $this->success($order);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 404);
        }
    }

    public function buyerOrders(Request $request)
    {
        $filters = $request->only(['status']);
        $perPage = $request->input('page_size', 20);
        $list = $this->orderService->listBuyerOrders($request->user()->id, $filters, $perPage);
        return $this->successPaginate($list);
    }

    public function sellerOrders(Request $request)
    {
        $filters = $request->only(['status']);
        $perPage = $request->input('page_size', 20);
        $list = $this->orderService->listSellerOrders($request->user()->id, $filters, $perPage);
        return $this->successPaginate($list);
    }

    public function createAppeal(Request $request, int $id)
    {
        $this->validate($request, [
            'appeal_type' => 'required|integer|in:1,2,3,4,5',
            'reason' => 'required|string|max:500',
            'evidence' => 'sometimes|array',
        ]);

        try {
            $order = \App\Models\Order::findOrFail($id);
            $userId = $request->user()->id;
            if ($order->buyer_id == $userId) {
                $userType = 1;
            } elseif ($order->seller_id == $userId) {
                $userType = 2;
            } else {
                return $this->error('无权操作此订单', 403);
            }

            $appeal = $this->orderService->createAppeal(
                $id,
                $userId,
                $userType,
                $request->all()
            );
            return $this->success($appeal, '申诉已提交', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function confirmInspect(Request $request, int $id)
    {
        if ((int) $request->user()->role !== 3) {
            return $this->error('无权操作，仅管理员可验号', 403);
        }

        $this->validate($request, [
            'inspect_result' => 'required|integer|in:1,2,3',
        ]);

        try {
            $order = $this->orderService->confirmInspect(
                $id,
                $request->user()->id,
                $request->input('inspect_result'),
                $request->all()
            );
            return $this->success($order, '验号完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function completeBind(Request $request, int $id)
    {
        try {
            $order = Order::findOrFail($id);
            $user = $request->user();
            $isSeller = (int) $user->id === (int) $order->seller_id;
            $isAdmin = (int) $user->role === 3;
            if (!$isSeller && !$isAdmin) {
                return $this->error('无权完成换绑', 403);
            }

            $order = $this->orderService->completeBind($id);
            return $this->success($order, '换绑完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function bindTransfer(Request $request, int $id)
    {
        $this->validate($request, [
            'current_phone' => 'sometimes|string|max:20',
            'current_email' => 'sometimes|string|max:100',
            'bind_method' => 'required|string|max:50',
            'bind_guide' => 'required|string|max:1000',
            'verify_code' => 'sometimes|string|max:20',
            'notice' => 'sometimes|string|max:500',
        ]);

        try {
            $order = Order::where('id', $id)
                ->where('seller_id', $request->user()->id)
                ->first();

            if (!$order) {
                return $this->error('订单不存在', 404);
            }

            if ($order->status != Order::STATUS_PENDING_BIND) {
                return $this->error('订单状态不是待换绑', 422);
            }

            $exists = BindTransfer::where('order_id', $id)->first();
            if ($exists) {
                $exists->update($request->only([
                    'current_phone', 'current_email', 'bind_method',
                    'bind_guide', 'verify_code', 'notice',
                ]));
                $transfer = $exists;
            } else {
                $transfer = BindTransfer::create(array_merge(
                    $request->only([
                        'current_phone', 'current_email', 'bind_method',
                        'bind_guide', 'verify_code', 'notice',
                    ]),
                    ['order_id' => $id, 'seller_confirmed' => 1]
                ));
            }

            return $this->success($transfer, '换绑信息已提交');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 查看订单账号凭证（买家换绑后 / 管理员验号）
     */
    public function credentials(Request $request, int $id)
    {
        try {
            $data = $this->orderService->revealCredentials($id, $request->user());
            return $this->success($data, '凭证已下发，请妥善保管');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 买家申请退款
     */
    public function requestRefund(Request $request, int $id)
    {
        $this->validate($request, [
            'reason' => 'required|string|max:500',
            'evidence' => 'sometimes|array|max:5',
            'evidence.*' => 'string|max:500',
        ]);

        try {
            $order = $this->orderService->requestRefund(
                $id,
                $request->user()->id,
                $request->input('reason'),
                $request->input('evidence', [])
            );
            return $this->success($order, '退款申请已提交，等待卖家处理');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 卖家同意退款
     */
    public function approveRefund(Request $request, int $id)
    {
        try {
            $order = $this->orderService->approveRefund($id, $request->user()->id);
            return $this->success($order, '退款已同意');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 卖家拒绝退款
     */
    public function rejectRefund(Request $request, int $id)
    {
        $this->validate($request, [
            'reason' => 'required|string|max:500',
        ]);

        try {
            $order = $this->orderService->rejectRefund($id, $request->user()->id, $request->input('reason'));
            return $this->success($order, '退款已拒绝，买家可发起申诉');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
