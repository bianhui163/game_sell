<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\UserService;
use App\Services\AccountService;
use App\Services\OrderService;
use App\Models\Appeal;
use App\Models\InspectReport;
use App\Services\InspectService;
use App\Services\FinanceService;
use App\Services\RbacService;
use App\Services\MessageService;
use App\Models\AdminRole;
use App\Models\Blacklist;
use App\Models\SysConfig;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\CreditLog;
use App\Models\AdminMenu;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    use ApiResponse;

    protected UserService $userService;
    protected AccountService $accountService;
    protected OrderService $orderService;
    protected InspectService $inspectService;
    protected FinanceService $financeService;
    protected RbacService $rbacService;
    protected MessageService $messageService;

    public function __construct(
        UserService $userService,
        AccountService $accountService,
        OrderService $orderService,
        InspectService $inspectService,
        FinanceService $financeService,
        RbacService $rbacService,
        MessageService $messageService
    ) {
        $this->userService = $userService;
        $this->accountService = $accountService;
        $this->orderService = $orderService;
        $this->inspectService = $inspectService;
        $this->financeService = $financeService;
        $this->rbacService = $rbacService;
        $this->messageService = $messageService;
    }

    /**
     * 操作审计日志辅助方法
     */
    private function auditLog(Request $request, string $module, string $action, array $context = []): void
    {
        $user = $request->user();
        app(\App\Services\AuditLogService::class)->record(
            $user->id,
            $user->nickname ?? $user->phone ?? 'admin',
            $module,
            $action,
            array_merge($context, [
                'detail' => $context['detail'] ?? $request->all(),
            ]),
            $request
        );
    }

    public function userList(Request $request)
    {
        $filters = $request->only(['keyword', 'role', 'status', 'start_time', 'end_time']);
        // 用户管理只展示买家和卖家，管理员在单独的管理员管理页面
        $filters['exclude_admin'] = true;
        $perPage = $request->input('page_size', 20);
        $list = $this->userService->listUsers($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function updateUserStatus(Request $request, int $id)
    {
        $this->validate($request, ['status' => 'required|integer|in:1,2,3']);
        try {
            $user = $this->userService->updateStatus($id, $request->input('status'));
            $this->auditLog($request, 'user', 'update_status', ['target_type' => 'user', 'target_id' => $id]);
            return $this->success($user);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function changeUserRole(Request $request, int $id)
    {
        $this->validate($request, ['role' => 'required|integer|in:1,2']);
        try {
            $user = $this->userService->changeRole($id, $request->input('role'));
            $this->auditLog($request, 'user', 'change_role', ['target_type' => 'user', 'target_id' => $id]);
            return $this->success($user);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function adjustCredit(Request $request, int $id)
    {
        $this->validate($request, [
            'change_value' => 'required|numeric',
            'reason' => 'required|string|max:200',
        ]);

        try {
            $changeValue = (float) $request->input('change_value');
            $reason = $request->input('reason');
            $operator = $request->user()->nickname ?? 'admin';

            // 统一通过 CreditService 记录（带并发锁 + 等级阈值一致）
            $creditLog = app(\App\Services\CreditService::class)->addLog(
                $id,
                0,
                '管理员调整',
                $changeValue,
                'admin',
                null,
                $operator,
                $reason
            );

            $this->auditLog($request, 'user', 'adjust_credit', ['target_type' => 'user', 'target_id' => $id, 'detail' => ['change_value' => $changeValue, 'reason' => $reason]]);

            return $this->success([
                'credit_score' => $creditLog->after_score,
                'credit_level' => app(\App\Services\CreditService::class)->calculateLevel((float) $creditLog->after_score),
                'before_score' => $creditLog->before_score,
                'change' => $changeValue,
            ], '信用分调整成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function resetUserPassword(Request $request, int $id)
    {
        $this->validate($request, [
            'password' => 'required|string|min:6|max:32',
        ]);

        try {
            $user = \App\Models\User::findOrFail($id);
            $user->password = bcrypt($request->input('password'));
            $user->save();
            $this->auditLog($request, 'user', 'reset_password', ['target_type' => 'user', 'target_id' => $id]);
            return $this->success(null, '密码重置成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function violationOffShelf(Request $request, int $id)
    {
        $this->validate($request, [
            'reason' => 'required|string|max:500',
        ]);

        try {
            $account = \App\Models\Account::findOrFail($id);
            $account->sale_status = 7; // 违规下架
            $account->audit_status = 2;
            $account->audit_remark = $request->input('reason');
            $account->save();
            $this->auditLog($request, 'account', 'violation_off_shelf', ['target_type' => 'account', 'target_id' => $id, 'detail' => ['reason' => $request->input('reason')]]);
            return $this->success($account, '已违规下架');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function toggleRecommend(Request $request, int $id)
    {
        $this->validate($request, [
            'is_top' => 'required|boolean',
        ]);

        try {
            $account = \App\Models\Account::findOrFail($id);
            $account->is_top = $request->input('is_top') ? 1 : 0;
            $account->top_expire_time = $request->input('is_top') ? now()->addDays(7) : null;
            $account->save();
            $this->auditLog($request, 'account', 'toggle_recommend', ['target_type' => 'account', 'target_id' => $id, 'detail' => ['is_top' => $account->is_top]]);
            return $this->success($account, $account->is_top ? '已设为推荐' : '已取消推荐');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function userCreditDetail(Request $request, int $id)
    {
        $user = \App\Models\User::findOrFail($id);

        $totalOrders = \App\Models\Order::where('seller_id', $id)
            ->where('status', \App\Models\Order::STATUS_COMPLETED)
            ->count();

        $goodReviews = \App\Models\Review::where('reviewee_id', $id)
            ->where('score', '>=', 4)
            ->count();

        $totalReviews = \App\Models\Review::where('reviewee_id', $id)->count();
        $goodRate = $totalReviews > 0 ? round(($goodReviews / $totalReviews) * 100) . '%' : '100%';

        $recentLogs = \App\Models\CreditLog::where('user_id', $id)
            ->orderBy('create_time', 'desc')
            ->limit(20)
            ->get();

        return $this->success([
            'user_id' => $id,
            'nickname' => $user->nickname,
            'phone' => $user->phone,
            'score' => $user->credit_score,
            'level' => $user->credit_level,
            'total_orders' => $totalOrders,
            'good_rate' => $goodRate,
            'recent_logs' => $recentLogs,
        ]);
    }

    public function accountList(Request $request)
    {
        $filters = $request->only(['audit_status', 'sale_status', 'seller_id', 'game_id', 'keyword']);
        $perPage = $request->input('page_size', 20);
        $list = $this->accountService->getAdminList($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function auditAccount(Request $request, int $id)
    {
        $this->validate($request, [
            'status' => 'required|integer|in:1,2',
            'remark' => 'sometimes|string|max:500',
        ]);

        try {
            $account = $this->accountService->auditAccount($id, $request->input('status'), $request->input('remark', ''));
            $this->auditLog($request, 'account', 'audit', ['target_type' => 'account', 'target_id' => $id, 'detail' => ['status' => $request->input('status'), 'remark' => $request->input('remark')]]);
            return $this->success($account, '审核完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function orderList(Request $request)
    {
        $filters = $request->only(['status', 'buyer_id', 'seller_id', 'keyword']);
        $perPage = $request->input('page_size', 20);
        $list = $this->orderService->listAdminOrders($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function inspectList(Request $request)
    {
        $filters = $request->only(['inspect_result', 'inspector_id']);
        $perPage = $request->input('page_size', 20);
        $list = $this->inspectService->listReports($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function inspectPending(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $list = $this->inspectService->listPending(null, $perPage);
        return $this->successPaginate($list);
    }

    public function createInspectReport(Request $request, int $orderId)
    {
        $this->validate($request, [
            'inspect_result' => 'required|integer|in:1,2,3',
            'inspect_details' => 'sometimes|array',
            'diff_items' => 'sometimes|array',
            'summary' => 'sometimes|string',
        ]);

        // 一个订单仅允许一份验号报告（t_inspect_report.uk_order_id）
        if (InspectReport::where('order_id', $orderId)->exists()) {
            return $this->error('该订单已提交验号报告，请勿重复提交', 409);
        }

        try {
            // 报告落库与状态迁移同事务，避免主链失败后留下孤儿报告
            $report = DB::transaction(function () use ($request, $orderId) {
                $report = $this->inspectService->createReport(
                    $orderId,
                    $request->user()->id,
                    $request->user()->nickname ?? '验号员',
                    $request->all()
                );

                $this->orderService->confirmInspect(
                    $orderId,
                    $request->user()->id,
                    $request->input('inspect_result'),
                    ['id' => $report->id]
                );

                return $report;
            });

            return $this->success($report, '验号报告已生成', 201);
        } catch (QueryException $e) {
            if (InspectReport::isDuplicateOrderError($e)) {
                return $this->error('该订单已提交验号报告，请勿重复提交', 409);
            }

            Log::error('验号报告生成失败', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return $this->error('验号报告生成失败，请稍后重试', 500);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function handleAppeal(Request $request, int $appealId)
    {
        $this->validate($request, [
            'verdict' => 'required|integer|in:1,2,3,4',
            'verdict_amount' => 'sometimes|numeric',
            'detail' => 'sometimes|string|max:500',
        ]);

        try {
            $order = $this->orderService->handleAppeal(
                $appealId,
                $request->user()->id,
                $request->input('verdict'),
                $request->input('verdict_amount', 0),
                $request->input('detail', '')
            );
            $this->auditLog($request, 'appeal', 'handle', ['target_type' => 'appeal', 'target_id' => $appealId, 'detail' => $request->only(['verdict', 'verdict_amount', 'verdict_detail'])]);
            return $this->success($order, '仲裁完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function appealList(Request $request)
    {
        $filters = $request->only(['status', 'verdict', 'keyword']);
        $perPage = $request->input('page_size', 20);

        $query = Appeal::with(['order:id,order_no,status,order_amount,pay_amount', 'user:id,nickname,phone', 'defendant:id,nickname,phone']);

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int) $filters['status']);
        }
        if (isset($filters['verdict']) && $filters['verdict'] !== '' && $filters['verdict'] !== null) {
            $query->where('verdict', (int) $filters['verdict']);
        }
        if (!empty($filters['keyword'])) {
            $kw = $filters['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', "%{$kw}%")
                    ->orWhere('reason', 'like', "%{$kw}%");
            });
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function appealDetail(Request $request, int $id)
    {
        $appeal = Appeal::with(['order', 'user:id,nickname,phone,avatar', 'defendant:id,nickname,phone,avatar'])
            ->findOrFail($id);
        return $this->success($appeal);
    }

    public function transactionList(Request $request)
    {
        $filters = $request->only(['type', 'user_id', 'direction', 'start_time', 'end_time']);
        $perPage = $request->input('page_size', 20);
        $list = $this->financeService->getAdminTransactionList($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function withdrawList(Request $request)
    {
        $filters = $request->only(['status', 'user_id']);
        $perPage = $request->input('page_size', 20);
        $list = $this->financeService->getWithdrawList($filters, $perPage);
        // 管理员可见提现账号敏感信息
        $list->getCollection()->transform(function ($item) {
            return $item->makeVisible(['account', 'account_name', 'bank_name']);
        });
        return $this->successPaginate($list);
    }

    public function approveWithdraw(Request $request, int $id)
    {
        $this->validate($request, [
            'approved' => 'required|boolean',
            'remark' => 'sometimes|string|max:500',
        ]);

        try {
            $withdraw = $this->financeService->approveWithdraw(
                $id,
                $request->user()->id,
                $request->input('approved'),
                $request->input('remark', '')
            );
            $this->auditLog($request, 'finance', 'approve_withdraw', ['target_type' => 'withdraw', 'target_id' => $id, 'detail' => $request->only(['approved', 'remark'])]);
            return $this->success($withdraw);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function markWithdrawPaid(Request $request, int $id)
    {
        $this->validate($request, [
            'remark' => 'sometimes|string|max:500',
        ]);

        try {
            $withdraw = $this->financeService->markWithdrawPaid(
                $id,
                $request->user()->id,
                $request->input('remark', '')
            );
            $this->auditLog($request, 'finance', 'mark_withdraw_paid', ['target_type' => 'withdraw', 'target_id' => $id, 'detail' => $request->only(['remark'])]);
            return $this->success($withdraw, '已标记到账');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function retryWithdrawPayout(Request $request, int $id)
    {
        try {
            $withdraw = \App\Models\Withdraw::findOrFail($id);
            $withdraw = $this->financeService->dispatchPayout($withdraw);
            $this->auditLog($request, 'finance', 'retry_withdraw_payout', ['target_type' => 'withdraw', 'target_id' => $id]);
            return $this->success($withdraw, $withdraw->payout_message ?: '打款已发起');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function expireOrders()
    {
        try {
            $count = $this->orderService->expirePendingOrders();
            return $this->success(['expired_count' => $count], '处理完成');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    public function forceInspect(Request $request, int $id)
    {
        try {
            $order = \App\Models\Order::findOrFail($id);
            // 终态订单不可强制验号；待支付订单需先支付
            $terminalStates = [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_REFUNDED, \App\Models\Order::STATUS_CANCELLED];
            if (in_array($order->status, $terminalStates)) {
                return $this->error('当前订单状态不支持此操作', 422);
            }
            if ($order->status == \App\Models\Order::STATUS_PENDING_PAY) {
                return $this->error('未支付订单不可强制验号', 422);
            }
            if ($order->status != \App\Models\Order::STATUS_PENDING_INSPECT) {
                $order->status = \App\Models\Order::STATUS_PENDING_INSPECT;
                $order->save();
                $this->messageService->sendOrder($order->seller_id, 2, '强制验号通知', "订单{$order->order_no}已被管理员强制进入验号流程", $order->id);
                $this->auditLog($request, 'order', 'force_inspect', ['target_type' => 'order', 'target_id' => $id]);
                return $this->success($order, '已强制进入验号');
            }
            return $this->error('订单已在验号流程中', 422);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function forceFinish(Request $request, int $id)
    {
        try {
            $order = DB::transaction(function () use ($id, $request) {
                $order = \App\Models\Order::lockForUpdate()->findOrFail($id);
                if ($order->status == \App\Models\Order::STATUS_PENDING_PAY) {
                    throw new \Exception('未支付订单不可强制完成');
                }
                if ($order->status === \App\Models\Order::STATUS_COMPLETED || $order->status === \App\Models\Order::STATUS_CANCELLED) {
                    throw new \Exception('当前订单状态不支持此操作');
                }
                if ($order->status === \App\Models\Order::STATUS_REFUNDED) {
                    throw new \Exception('已退款订单不可强制完成');
                }

                $order->status = \App\Models\Order::STATUS_COMPLETED;
                $order->complete_time = now();
                $order->save();
                $this->accountService->markSold($order->account_id);
                $this->financeService->settle($order);
                $this->messageService->sendOrder($order->seller_id, 2, '订单强制完成', "订单{$order->order_no}已被管理员强制完成，货款已结算", $order->id);
                $this->messageService->sendOrder($order->buyer_id, 1, '订单强制完成', "订单{$order->order_no}已被管理员强制完成", $order->id);
                $this->auditLog($request, 'order', 'force_finish', ['target_type' => 'order', 'target_id' => $order->id]);
                return $order;
            });
            return $this->success($order, '已强制完成订单');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function forceCancel(Request $request, int $id)
    {
        $this->validate($request, [
            'confirm_text' => 'required|in:CONFIRM_CANCEL',
        ]);

        try {
            $order = DB::transaction(function () use ($id, $request) {
                $order = \App\Models\Order::lockForUpdate()->findOrFail($id);
                if ($order->status === \App\Models\Order::STATUS_CANCELLED || $order->status === \App\Models\Order::STATUS_COMPLETED) {
                    throw new \Exception('当前订单状态不支持此操作');
                }
                if ($order->status === \App\Models\Order::STATUS_REFUNDED) {
                    throw new \Exception('订单已退款');
                }

                if ((int) $order->pay_status === 1) {
                    // 渠道退款 + 记账，状态仍记为取消（非 REFUNDED）
                    app(\App\Services\PaymentService::class)->refund(
                        $order,
                        '管理员强制取消',
                        false,
                        false
                    );
                    $order->refresh();
                    $order->refund_reason = '管理员强制取消';
                }
                $order->status = \App\Models\Order::STATUS_CANCELLED;
                $order->cancel_time = now();
                $order->cancel_reason = '管理员强制取消';
                $order->save();
                $this->accountService->unlock($order->account_id);
                $this->auditLog($request, 'order', 'force_cancel', [
                    'target_type' => 'order',
                    'target_id' => $order->id,
                    'detail' => [
                        'paid' => (int) $order->pay_status === 1,
                        'confirm_text' => $request->input('confirm_text'),
                    ],
                ]);
                return $order;
            });
            return $this->success($order, '已强制取消订单');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function dashboard()
    {
        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        $orderCount = \App\Models\Order::count();
        $todayOrderCount = \App\Models\Order::where('create_time', '>=', $today)->count();
        $monthOrderCount = \App\Models\Order::where('create_time', '>=', $monthStart)->count();

        $transactionTotal = \App\Models\Transaction::where('direction', 1)->sum('amount');
        $transactionOut = \App\Models\Transaction::where('direction', 2)->sum('amount');
        $platformIncome = \App\Models\Order::where('status', 40)->sum('platform_income');

        $userCount = \App\Models\User::count();
        $sellerCount = \App\Models\User::where('role', 2)->count();
        $buyerCount = \App\Models\User::where('role', 1)->count();
        $todayNewUsers = \App\Models\User::where('create_time', '>=', $today)->count();

        $accountOnSale = \App\Models\Account::where('sale_status', 2)->count();
        $accountSold = \App\Models\Account::where('sale_status', 5)->count();

        $pendingAudit = \App\Models\Account::where('audit_status', 0)->count();
        $pendingInspect = \App\Models\Order::where('status', \App\Models\Order::STATUS_PENDING_INSPECT)->count();
        $pendingWithdraw = \App\Models\Withdraw::where('status', 0)->count();

        $statusDist = \App\Models\Order::selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $recentOrders = \App\Models\Order::with(['buyer:id,nickname', 'seller:id,nickname'])
            ->orderBy('create_time', 'desc')
            ->limit(10)
            ->get();

        return $this->success([
            'order_stats' => [
                'total' => $orderCount,
                'today' => $todayOrderCount,
                'this_month' => $monthOrderCount,
                'status_distribution' => $statusDist,
            ],
            'finance_stats' => [
                'total_transaction_in' => $transactionTotal,
                'total_transaction_out' => $transactionOut,
                'platform_income' => $platformIncome,
            ],
            'user_stats' => [
                'total' => $userCount,
                'sellers' => $sellerCount,
                'buyers' => $buyerCount,
                'today_new' => $todayNewUsers,
            ],
            'account_stats' => [
                'on_sale' => $accountOnSale,
                'sold' => $accountSold,
            ],
            'pending_tasks' => [
                'audit_accounts' => $pendingAudit,
                'inspect_orders' => $pendingInspect,
                'withdraws' => $pendingWithdraw,
            ],
            'recent_orders' => $recentOrders,
        ]);
    }

    public function financeStats(Request $request)
    {
        $monthStart = now()->startOfMonth();

        $platformIncome = \App\Models\Order::where('status', \App\Models\Order::STATUS_COMPLETED)
            ->sum('platform_income');

        $pendingSettlement = \App\Models\Order::whereIn('status', [
            \App\Models\Order::STATUS_PENDING_INSPECT,
            \App\Models\Order::STATUS_PENDING_BIND,
            \App\Models\Order::STATUS_PENDING_CONFIRM,
        ])->sum('pay_amount');

        $totalWithdraw = \App\Models\Withdraw::where('status', 1)->sum('amount');
        $pendingWithdraw = \App\Models\Withdraw::where('status', 0)->sum('amount');

        $monthCommission = \App\Models\Order::where('status', \App\Models\Order::STATUS_COMPLETED)
            ->where('complete_time', '>=', $monthStart)
            ->sum('platform_income');

        $totalTransaction = \App\Models\Transaction::where('direction', \App\Models\Transaction::DIRECTION_IN)
            ->sum('amount');

        return $this->success([
            'platform_income' => (float) $platformIncome,
            'pending_settlement' => (float) $pendingSettlement,
            'total_withdraw' => (float) $totalWithdraw,
            'pending_withdraw' => (float) $pendingWithdraw,
            'month_commission' => (float) $monthCommission,
            'total_transaction' => (float) $totalTransaction,
        ]);
    }

    // ==================== 管理员管理 ====================

    public function adminList(Request $request)
    {
        $filters = $request->only(['keyword', 'admin_role_id', 'status']);
        $perPage = $request->input('page_size', 20);
        $list = $this->rbacService->listAdmins($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function createAdmin(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|size:11',
            'password' => 'required|string|min:6|max:32',
            'nickname' => 'sometimes|string|max:20',
            'admin_role_id' => 'required|integer',
        ]);

        try {
            $admin = $this->rbacService->createAdmin($request->only(['phone', 'password', 'nickname', 'admin_role_id']));
            return $this->success($admin, '管理员创建成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function updateAdmin(Request $request, int $id)
    {
        $this->validate($request, [
            'nickname' => 'sometimes|string|max:20',
            'admin_role_id' => 'sometimes|integer',
            'status' => 'sometimes|integer|in:1,2,3',
        ]);

        try {
            $admin = $this->rbacService->updateAdmin($id, $request->only(['nickname', 'admin_role_id', 'status']));
            return $this->success($admin, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function resetAdminPassword(Request $request, int $id)
    {
        $this->validate($request, [
            'password' => 'required|string|min:6|max:32',
        ]);

        try {
            $this->rbacService->resetPassword($id, $request->input('password'));
            return $this->success(null, '密码重置成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function deleteAdmin(int $id)
    {
        try {
            $this->rbacService->deleteAdmin($id);
            return $this->success(null, '管理员已移除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // ==================== 角色权限管理 ====================

    public function roleList(Request $request)
    {
        $filters = $request->only(['keyword', 'status']);
        $perPage = $request->input('page_size', 20);
        $list = $this->rbacService->listRoles($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function activeRoles()
    {
        $roles = $this->rbacService->getActiveRoles();
        return $this->success($roles);
    }

    public function createRole(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|alpha_dash',
            'description' => 'sometimes|string|max:200',
            'permissions' => 'sometimes|array',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $role = $this->rbacService->createRole($request->all(), $request->user()->id);
            return $this->success($role, '角色创建成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function updateRole(Request $request, int $id)
    {
        $this->validate($request, [
            'name' => 'sometimes|string|max:50',
            'description' => 'sometimes|string|max:200',
            'permissions' => 'sometimes|array',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $role = $this->rbacService->updateRole($id, $request->all());
            return $this->success($role, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function deleteRole(int $id)
    {
        try {
            $this->rbacService->deleteRole($id);
            return $this->success(null, '角色已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function permissionList()
    {
        return $this->success(AdminRole::getPermissionDefinitions());
    }

    /**
     * 获取当前管理员的权限信息
     */
    public function myPermissions(Request $request)
    {
        $user = $request->user();
        $permissions = $this->rbacService->getUserPermissions($user);
        $role = $user->adminRole;

        return $this->success([
            'permissions' => $permissions,
            'role' => $role ? ['id' => $role->id, 'name' => $role->name, 'slug' => $role->slug] : null,
        ]);
    }

    // ==================== 评价管理 ====================

    public function reviewList(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = Review::with([
            'reviewer:id,nickname,phone,avatar',
            'reviewee:id,nickname,phone',
            'account:id,game_name,role_name,cover_image',
        ]);

        // 评分筛选
        $scoreFilter = $request->input('score_filter');
        if ($scoreFilter === 'good') {
            $query->where('score', '>=', 4);
        } elseif ($scoreFilter === 'mid') {
            $query->where('score', 3);
        } elseif ($scoreFilter === 'bad') {
            $query->where('score', '<=', 2);
        }

        // 状态筛选
        $status = $request->input('status');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        // 关键词搜索
        $keyword = $request->input('keyword');
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                  ->orWhere('content', 'like', "%{$keyword}%");
            });
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function deleteReview(int $id)
    {
        try {
            $review = Review::findOrFail($id);
            $review->status = 0;
            $review->save();
            return $this->success(null, '评价已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function replyReview(Request $request, int $id)
    {
        $this->validate($request, [
            'reply' => 'required|string|max:500',
        ]);

        try {
            $review = Review::findOrFail($id);
            $review->reply = $request->input('reply');
            $review->reply_time = now();
            $review->save();
            return $this->success($review, '回复成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // ==================== 换绑进度管理 ====================

    public function bindingList(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = \App\Models\Order::with([
            'buyer:id,nickname,phone',
            'seller:id,nickname,phone',
            'account:id,game_name,role_name,cover_image',
        ])->whereIn('status', [20, 30]); // 待换绑、待确认收货

        $bindStatus = $request->input('bind_status');
        if ($bindStatus !== null && $bindStatus !== '') {
            $query->where('bind_status', $bindStatus);
        }

        $keyword = $request->input('keyword');
        if (!empty($keyword)) {
            $query->where('order_no', 'like', "%{$keyword}%");
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function updateBindStatus(Request $request, int $orderId)
    {
        $this->validate($request, [
            'bind_status' => 'required|integer|in:1,2,3',
            'remark' => 'sometimes|string|max:500',
        ]);

        try {
            $order = \App\Models\Order::findOrFail($orderId);
            $order->bind_status = $request->input('bind_status');
            if ($request->input('bind_status') === 2) {
                $order->status = 30; // 待确认收货
            }
            $order->save();
            return $this->success($order, '换绑状态已更新');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // ==================== 风控安全中心 ====================

    public function creditLogs(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = CreditLog::with('user:id,nickname,phone');

        $userId = $request->input('user_id');
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function riskOrders(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = \App\Models\Order::with([
            'buyer:id,nickname,phone',
            'seller:id,nickname,phone',
        ]);

        // 风险类型筛选
        $riskType = $request->input('risk_type');
        switch ($riskType) {
            case 'large_amount':
                $query->where('pay_amount', '>=', 5000);
                break;
            case 'new_user':
                $query->whereHas('buyer', function ($q) {
                    $q->where('create_time', '>=', now()->subDays(7));
                })->where('pay_amount', '>=', 1000);
                break;
            case 'high_freq':
                $buyerIds = \App\Models\Order::select('buyer_id')
                    ->where('create_time', '>=', now()->subDay())
                    ->groupBy('buyer_id')
                    ->havingRaw('COUNT(*) >= 10')
                    ->pluck('buyer_id');
                $query->whereIn('buyer_id', $buyerIds);
                break;
            case 'high_refund':
                $query->where('status', 60); // 已退款
                break;
            default:
                // 默认展示大额订单 + 新用户大额
                $query->where(function ($q) {
                    $q->where('pay_amount', '>=', 5000)
                      ->orWhereIn('buyer_id', function ($sub) {
                          $sub->select('id')
                              ->from('t_user')
                              ->where('create_time', '>=', now()->subDays(7));
                      });
                });
        }

        $list = $query->orderBy('pay_amount', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function blacklistList(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = Blacklist::query();

        $type = $request->input('type');
        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }

        $status = $request->input('status');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        $keyword = $request->input('keyword');
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('value', 'like', "%{$keyword}%")
                  ->orWhere('reason', 'like', "%{$keyword}%");
            });
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function addBlacklist(Request $request)
    {
        $this->validate($request, [
            'type' => 'required|integer|in:1,2,3,4',
            'value' => 'required|string|max:200',
            'reason' => 'required|string|max:500',
            'expire_time' => 'sometimes|nullable|date',
        ]);

        try {
            $bl = Blacklist::create([
                'type' => $request->input('type'),
                'value' => $request->input('value'),
                'reason' => $request->input('reason'),
                'expire_time' => $request->input('expire_time'),
                'operator_id' => $request->user()->id,
                'status' => 1,
            ]);
            app(\App\Services\RiskControlService::class)->syncBlacklistCache($bl);
            return $this->success($bl, '已添加黑名单', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function removeBlacklist(int $id)
    {
        try {
            $bl = Blacklist::findOrFail($id);
            $bl->status = 0;
            $bl->save();
            app(\App\Services\RiskControlService::class)->clearBlacklistCache($bl);
            return $this->success(null, '已解除黑名单');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // ==================== 系统设置 ====================

    public function getConfigs(Request $request)
    {
        // 确保默认配置项已初始化到数据库
        SysConfig::ensureDefaults();

        $group = $request->input('group');
        $query = SysConfig::query();
        if ($group) {
            $query->where('group', $group);
        }
        $configs = $query->get(['key', 'value', 'group', 'description']);

        // 按 group 分组返回
        $grouped = [];
        foreach ($configs as $config) {
            $grouped[$config->group][$config->key] = $config->value;
        }

        return $this->success($grouped);
    }

    public function updateConfigs(Request $request)
    {
        $this->validate($request, [
            'configs' => 'required|array',
            'configs.*.key' => 'required|string',
            'configs.*.value' => 'present',
        ]);

        try {
            foreach ($request->input('configs') as $item) {
                $value = $item['value'];
                // 数组/对象转为 JSON，其他统一转为字符串存储
                if (is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                } elseif (!is_string($value)) {
                    $value = (string) $value;
                }
                SysConfig::where('key', $item['key'])->update(['value' => $value]);
            }
            $this->auditLog($request, 'config', 'update', ['target_type' => 'config']);
            return $this->success(null, '配置已更新');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function payDiagnostics(Request $request)
    {
        /** @var \App\Services\PaymentDiagnosticsService $svc */
        $svc = app(\App\Services\PaymentDiagnosticsService::class);
        return $this->success($svc->getReport());
    }

    public function payTestCallbackVerify(Request $request)
    {
        $this->validate($request, [
            'channel' => 'required|in:wechat,alipay,mock',
            'payload' => 'required|array',
        ]);

        try {
            /** @var \App\Services\PaymentDiagnosticsService $svc */
            $svc = app(\App\Services\PaymentDiagnosticsService::class);
            $result = $svc->testCallbackVerify(
                $request->input('channel'),
                $request->input('payload')
            );
            $this->auditLog($request, 'config', 'pay_test_verify', [
                'target_type' => 'config',
                'detail' => ['channel' => $request->input('channel'), 'verified' => $result['verified']],
            ]);
            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // ==================== 菜单管理 ====================

    /**
     * 菜单列表（树形，管理用）
     */
    public function menuTree(Request $request)
    {
        $all = AdminMenu::getAllOrdered();
        $tree = AdminMenu::buildTree($all, 0);
        return $this->success($tree);
    }

    /**
     * 新增菜单
     */
    public function menuStore(Request $request)
    {
        $this->validate($request, [
            'parent_id' => 'sometimes|integer|min:0',
            'title' => 'required|string|max:50',
            'path' => 'required|string|max:100',
            'component' => 'sometimes|string|max:100',
            'icon' => 'sometimes|string|max:50',
            'permission' => 'sometimes|string|max:50',
            'sort' => 'sometimes|integer|min:0',
            'is_menu' => 'sometimes|integer|in:0,1',
            'visible' => 'sometimes|integer|in:0,1',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $menu = AdminMenu::create([
                'parent_id' => $request->input('parent_id', 0),
                'title' => $request->input('title'),
                'path' => $request->input('path'),
                'component' => $request->input('component', ''),
                'icon' => $request->input('icon', ''),
                'permission' => $request->input('permission', ''),
                'sort' => $request->input('sort', 0),
                'is_menu' => $request->input('is_menu', 1),
                'visible' => $request->input('visible', 1),
                'status' => $request->input('status', 1),
            ]);
            return $this->success($menu, '菜单已创建', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 编辑菜单
     */
    public function menuUpdate(Request $request, int $id)
    {
        $menu = AdminMenu::findOrFail($id);

        $this->validate($request, [
            'parent_id' => 'sometimes|integer|min:0',
            'title' => 'sometimes|string|max:50',
            'path' => 'sometimes|string|max:100',
            'component' => 'sometimes|string|max:100',
            'icon' => 'sometimes|string|max:50',
            'permission' => 'sometimes|string|max:50',
            'sort' => 'sometimes|integer|min:0',
            'is_menu' => 'sometimes|integer|in:0,1',
            'visible' => 'sometimes|integer|in:0,1',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        // 不能将自己设为自己的父级
        if ($request->has('parent_id') && (int) $request->input('parent_id') === $id) {
            return $this->error('不能将菜单的父级设为自身', 422);
        }

        try {
            $menu->update($request->only([
                'parent_id', 'title', 'path', 'component', 'icon',
                'permission', 'sort', 'is_menu', 'visible', 'status',
            ]));
            return $this->success($menu, '菜单已更新');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 删除菜单
     */
    public function menuDestroy(int $id)
    {
        $menu = AdminMenu::findOrFail($id);

        // 检查是否有子菜单
        $childCount = AdminMenu::where('parent_id', $id)->count();
        if ($childCount > 0) {
            return $this->error("该菜单下还有 {$childCount} 个子菜单，请先删除子菜单", 422);
        }

        try {
            $menu->delete();
            return $this->success(null, '菜单已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 获取当前管理员可见的菜单树（基于权限过滤）
     */
    public function myMenus(Request $request)
    {
        $user = $request->user();
        $permissions = $this->rbacService->getUserPermissions($user);
        $role = $user->adminRole;
        // 未分配角色的管理员按超管可见全部菜单
        $isSuperAdmin = ($role && $role->isSuperAdmin()) || ($user->role == 3 && !$user->admin_role_id);

        $all = AdminMenu::getActiveOrdered();
        $tree = AdminMenu::buildTree($all, 0);
        $filtered = AdminMenu::filterByPermissions($tree, $permissions, $isSuperAdmin);

        return $this->success([
            'menus' => $filtered,
            'permissions' => $permissions,
            'role' => $role ? ['id' => $role->id, 'name' => $role->name, 'slug' => $role->slug] : null,
        ]);
    }

    // ==================== 公告管理 ====================

    public function announcementList(Request $request)
    {
        $query = \App\Models\Announcement::query();

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('title', 'like', "%{$keyword}%");
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== null) {
            $query->where('status', $request->input('status'));
        }

        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('is_top', 'desc')->orderBy('sort', 'desc')->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function announcementCreate(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|string|max:100',
            'content' => 'required|string',
            'type' => 'required|string|in:notice,activity,maintenance',
            'status' => 'sometimes|integer|in:0,1',
            'is_top' => 'sometimes|integer|in:0,1',
            'start_time' => 'sometimes|nullable|date',
            'end_time' => 'sometimes|nullable|date',
            'sort' => 'sometimes|integer|min:0',
        ]);

        try {
            $announcement = \App\Models\Announcement::create([
                'title' => $request->input('title'),
                'content' => $request->input('content'),
                'type' => $request->input('type'),
                'status' => $request->input('status', 1),
                'is_top' => $request->input('is_top', 0),
                'start_time' => $request->input('start_time'),
                'end_time' => $request->input('end_time'),
                'sort' => $request->input('sort', 0),
                'admin_id' => $request->user()->id,
            ]);
            return $this->success($announcement, '公告创建成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function announcementUpdate(Request $request, int $id)
    {
        $announcement = \App\Models\Announcement::findOrFail($id);

        $this->validate($request, [
            'title' => 'sometimes|string|max:100',
            'content' => 'sometimes|string',
            'type' => 'sometimes|string|in:notice,activity,maintenance',
            'status' => 'sometimes|integer|in:0,1',
            'is_top' => 'sometimes|integer|in:0,1',
            'start_time' => 'sometimes|nullable|date',
            'end_time' => 'sometimes|nullable|date',
            'sort' => 'sometimes|integer|min:0',
        ]);

        try {
            $announcement->update($request->only([
                'title', 'content', 'type', 'status', 'is_top',
                'start_time', 'end_time', 'sort',
            ]));
            return $this->success($announcement, '公告更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function announcementDestroy(int $id)
    {
        $announcement = \App\Models\Announcement::findOrFail($id);
        try {
            $announcement->delete();
            return $this->success(null, '公告已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function announcementDetail(int $id)
    {
        $announcement = \App\Models\Announcement::findOrFail($id);
        $announcement->increment('view_count');
        return $this->success($announcement);
    }

    // ==================== 敏感词管理 ====================

    public function sensitiveWordList(Request $request)
    {
        $query = \App\Models\SensitiveWord::query();

        if ($request->filled('keyword')) {
            $query->where('word', 'like', '%' . $request->input('keyword') . '%');
        }
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }
        if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== null) {
            $query->where('status', $request->input('status'));
        }

        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function sensitiveWordCreate(Request $request)
    {
        $this->validate($request, [
            'word' => 'required|string|max:50',
            'category' => 'sometimes|string|max:30',
            'replacement' => 'sometimes|string|max:20',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $word = \App\Models\SensitiveWord::create([
                'word' => $request->input('word'),
                'category' => $request->input('category', 'other'),
                'replacement' => $request->input('replacement', '***'),
                'status' => $request->input('status', 1),
            ]);
            app(\App\Services\SensitiveWordService::class)->clearCache();
            return $this->success($word, '敏感词添加成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function sensitiveWordUpdate(Request $request, int $id)
    {
        $word = \App\Models\SensitiveWord::findOrFail($id);

        $this->validate($request, [
            'word' => 'sometimes|string|max:50',
            'category' => 'sometimes|string|max:30',
            'replacement' => 'sometimes|string|max:20',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $word->update($request->only(['word', 'category', 'replacement', 'status']));
            app(\App\Services\SensitiveWordService::class)->clearCache();
            return $this->success($word, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function sensitiveWordDestroy(int $id)
    {
        $word = \App\Models\SensitiveWord::findOrFail($id);
        try {
            $word->delete();
            app(\App\Services\SensitiveWordService::class)->clearCache();
            return $this->success(null, '敏感词已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 导出订单列表（CSV格式）
     */
    public function orderExport(Request $request)
    {
        $filters = $request->only(['status', 'buyer_id', 'seller_id', 'keyword']);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="orders_' . date('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($filters) {
            $fh = fopen('php://output', 'w');
            // BOM for Excel UTF-8 compatibility
            fwrite($fh, "\xEF\xBB\xBF");

            fputcsv($fh, [
                '订单号', '买家', '卖家', '游戏', '区服',
                '订单金额', '验号费', '包赔费', '实付金额',
                '支付渠道', '订单状态', '创建时间', '支付时间', '完成时间',
            ]);

            $query = \App\Models\Order::with(['buyer:id,nickname,phone', 'seller:id,nickname,phone', 'account']);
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

            $query->orderBy('create_time', 'desc')->chunk(200, function ($orders) use ($fh) {
                $statusMap = [
                    0 => '待支付', 10 => '待验号', 15 => '验号通过', 16 => '验号不符',
                    20 => '待换绑', 30 => '待确认收货', 40 => '已完成',
                    50 => '申诉中', 60 => '已退款', 70 => '已取消',
                ];
                $channelMap = [1 => '微信', 2 => '支付宝', 3 => '余额'];

                foreach ($orders as $order) {
                    $buyerNickname = isset($order->buyer) ? $order->buyer->nickname : '';
                    $sellerNickname = isset($order->seller) ? $order->seller->nickname : '';
                    $accountGameName = isset($order->account) ? $order->account->game_name : '';
                    $accountServerName = isset($order->account) ? $order->account->server_name : '';
                    fputcsv($fh, [
                        $order->order_no,
                        $buyerNickname,
                        $sellerNickname,
                        $accountGameName,
                        $accountServerName,
                        $order->order_amount,
                        $order->inspect_fee,
                        $order->compensate_fee,
                        $order->pay_amount,
                        $channelMap[$order->pay_channel] ?? '-',
                        $statusMap[$order->status] ?? '未知',
                        $order->create_time,
                        $order->pay_time,
                        $order->complete_time,
                    ]);
                }
            });

            fclose($fh);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ==================== 操作日志审计 ====================

    public function auditLogList(Request $request)
    {
        $query = \App\Models\AuditLog::query();

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                  ->orWhere('module', 'like', "%{$keyword}%")
                  ->orWhere('action', 'like', "%{$keyword}%");
            });
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }
        if ($request->filled('module')) {
            $query->where('module', $request->input('module'));
        }
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }
        if ($request->filled('start_time')) {
            $query->where('create_time', '>=', $request->input('start_time'));
        }
        if ($request->filled('end_time')) {
            $query->where('create_time', '<=', $request->input('end_time'));
        }

        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }
}
