<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\MessageService;
use App\Services\FinanceService;
use App\Services\PaymentService;
use App\Models\CreditLog;
use App\Models\LoginDevice;
use App\Models\LoginLog;
use App\Models\UserSecuritySetting;
use App\Models\User;
use App\Models\Order;
use App\Models\Appeal;
use Illuminate\Http\Request;

class UserCenterController extends Controller
{
    use ApiResponse;

    protected MessageService $messageService;
    protected FinanceService $financeService;
    protected PaymentService $paymentService;

    public function __construct(
        MessageService $messageService,
        FinanceService $financeService,
        PaymentService $paymentService
    ) {
        $this->messageService = $messageService;
        $this->financeService = $financeService;
        $this->paymentService = $paymentService;
    }

    public function messages(Request $request)
    {
        $filters = $request->only(['type', 'is_read']);
        $perPage = $request->input('page_size', 20);
        $list = $this->messageService->listMessages($request->user()->id, $filters, $perPage);
        return $this->successPaginate($list);
    }

    public function unreadCount(Request $request)
    {
        $count = $this->messageService->getUnreadCount($request->user()->id);
        return $this->success(['count' => $count]);
    }

    public function markRead(Request $request, int $id)
    {
        $this->messageService->markAsRead($id, $request->user()->id);
        return $this->success(null, '已标记为已读');
    }

    public function markAllRead(Request $request)
    {
        $count = $this->messageService->markAllAsRead($request->user()->id);
        return $this->success(['count' => $count]);
    }

    public function transactions(Request $request)
    {
        $filters = $request->only(['type', 'direction', 'start_time', 'end_time']);
        $perPage = $request->input('page_size', 20);
        $list = $this->financeService->getTransactionList($request->user()->id, $filters, $perPage);
        return $this->successPaginate($list);
    }

    public function withdraws(Request $request)
    {
        $query = \App\Models\Withdraw::where('user_id', $request->user()->id);
        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function applyWithdraw(Request $request)
    {
        $this->validate($request, [
            'amount' => 'required|numeric|min:0.01',
            'channel' => 'required|integer|in:1,2,3',
            'account' => 'required|string|max:100',
            'account_name' => 'sometimes|string|max:50',
            'bank_name' => 'sometimes|string|max:50',
            'pay_password' => 'required|string|min:6|max:32',
        ]);

        try {
            $withdraw = $this->financeService->applyWithdraw(
                $request->user()->id,
                $request->input('amount'),
                $request->input('channel'),
                $request->input('account'),
                $request->input('account_name', ''),
                $request->input('bank_name', ''),
                $request->input('pay_password')
            );
            return $this->success($withdraw, '提现申请成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function balance(Request $request)
    {
        $user = $request->user();
        $totalIncome = Order::where('seller_id', $user->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->sum('seller_income');
        $rules = $this->financeService->getWithdrawRules();

        return $this->success([
            'balance' => $user->balance,
            'frozen_amount' => $user->frozen_amount,
            'total' => $user->balance + $user->frozen_amount,
            'total_income' => (float) $totalIncome,
            'min_withdraw_amount' => $rules['min_withdraw_amount'],
            'withdraw_fee' => $rules['withdraw_fee'],
        ]);
    }

    public function recharge(Request $request)
    {
        $this->validate($request, [
            'amount' => 'required|numeric|min:1|max:10000',
            'pay_channel' => 'required|integer|in:1,2',
        ]);

        try {
            $result = $this->paymentService->createRecharge(
                $request->user()->id,
                (float) $request->input('amount'),
                (int) $request->input('pay_channel')
            );

            return $this->success($result, '请完成支付');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function creditRecords(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $list = CreditLog::where('user_id', $request->user()->id)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function credit(Request $request)
    {
        $userId = $request->user()->id;
        $user = User::findOrFail($userId);

        $totalOrders = Order::where('seller_id', $userId)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();

        $goodReviews = \App\Models\Review::where('reviewee_id', $userId)
            ->where('score', '>=', 4)
            ->count();

        $totalReviews = \App\Models\Review::where('reviewee_id', $userId)->count();
        $goodRate = $totalReviews > 0 ? round(($goodReviews / $totalReviews) * 100) . '%' : '100%';

        $appealCount = Appeal::whereHas('order', function ($q) use ($userId) {
            $q->where('seller_id', $userId);
        })->count();

        $complainCount = Appeal::whereHas('order', function ($q) use ($userId) {
            $q->where('seller_id', $userId);
        })->where('appeal_type', 2)->count();

        $score = $user->credit_score ?? 100;
        $level = $user->credit_level ?? 1;
        if ($score >= 120) $level = 5;
        elseif ($score >= 100) $level = 4;
        elseif ($score >= 80) $level = 3;
        elseif ($score >= 60) $level = 2;
        else $level = 1;

        return $this->success([
            'score' => $score,
            'level' => $level,
            'total_orders' => $totalOrders,
            'good_rate' => $goodRate,
            'appeal_count' => $appealCount,
            'complain_count' => $complainCount,
        ]);
    }

    public function devices(Request $request)
    {
        $list = LoginDevice::where('user_id', $request->user()->id)
            ->orderBy('last_login_time', 'desc')
            ->get();

        return $this->success($list);
    }

    public function deleteDevice(Request $request, int $id)
    {
        $device = LoginDevice::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$device) {
            return $this->error('设备不存在', 404);
        }

        $device->delete();

        return $this->success(null, '设备已强制下线');
    }

    public function loginLogs(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $list = LoginLog::where('user_id', $request->user()->id)
            ->orderBy('login_time', 'desc')
            ->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function sellerStats(Request $request)
    {
        $userId = $request->user()->id;
        $today = now()->startOfDay();

        // 待结算订单的 seller_income 尚未计算，使用 order_amount 近似（实际结算时会扣除佣金）
        $pendingSettlement = \App\Models\Order::where('seller_id', $userId)
            ->whereIn('status', [\App\Models\Order::STATUS_PENDING_INSPECT, \App\Models\Order::STATUS_PENDING_BIND, \App\Models\Order::STATUS_PENDING_CONFIRM])
            ->sum('order_amount');

        $todayEarnings = \App\Models\Order::where('seller_id', $userId)
            ->where('status', \App\Models\Order::STATUS_COMPLETED)
            ->where('complete_time', '>=', $today)
            ->sum('seller_income');

        $totalSold = \App\Models\Order::where('seller_id', $userId)
            ->where('status', \App\Models\Order::STATUS_COMPLETED)
            ->count();

        $totalIncome = \App\Models\Order::where('seller_id', $userId)
            ->where('status', \App\Models\Order::STATUS_COMPLETED)
            ->sum('seller_income');

        return $this->success([
            'pending_settlement' => (float) $pendingSettlement,
            'today_earnings' => (float) $todayEarnings,
            'total_sold' => (int) $totalSold,
            'total_income' => (float) $totalIncome,
        ]);
    }

    public function securitySettings(Request $request)
    {
        $userId = $request->user()->id;

        if ($request->isMethod('GET')) {
            $setting = UserSecuritySetting::where('user_id', $userId)->first();

            if (!$setting) {
                $setting = UserSecuritySetting::create([
                    'user_id' => $userId,
                    'device_lock' => 0,
                    'remote_alert' => 0,
                ]);
            }

            $data = $setting->toArray();
            $data['remote_login_alert'] = $setting->remote_alert;

            return $this->success($data);
        }

        if ($request->isMethod('PUT')) {
            $this->validate($request, [
                'device_lock' => 'sometimes|integer|in:0,1',
                'remote_alert' => 'sometimes|integer|in:0,1',
                'remote_login_alert' => 'sometimes|integer|in:0,1',
            ]);

            $data = $request->only(['device_lock', 'remote_alert', 'remote_login_alert']);
            if (isset($data['remote_login_alert']) && !isset($data['remote_alert'])) {
                $data['remote_alert'] = $data['remote_login_alert'];
            }
            unset($data['remote_login_alert']);

            $setting = UserSecuritySetting::where('user_id', $userId)->first();

            if (!$setting) {
                $setting = UserSecuritySetting::create(array_merge([
                    'user_id' => $userId,
                    'device_lock' => 0,
                    'remote_alert' => 0,
                ], $data));
            } else {
                $setting->update($data);
            }

            $result = $setting->fresh()->toArray();
            $result['remote_login_alert'] = $setting->remote_alert;

            return $this->success($result, '安全设置已更新');
        }
    }
}
