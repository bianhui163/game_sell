<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Order;
use App\Models\InspectReport;
use App\Services\OrderService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InspectController extends Controller
{
    use ApiResponse;

    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * 待验号订单列表（管理员）
     */
    public function pendingList(Request $request)
    {
        $user = $request->user();
        
        if ($user->role !== 3) {
            return $this->error('无权访问', 403);
        }

        $orders = Order::with(['buyer:id,nickname,phone', 'seller:id,nickname,phone', 'account:id,game_name,server_name,role_name'])
            ->where('status', Order::STATUS_PENDING_INSPECT)
            ->orderBy('create_time', 'asc')
            ->paginate(20);

        return $this->successPaginate($orders);
    }

    /**
     * 开始验号
     */
    public function start(Request $request, $orderId)
    {
        $user = $request->user();
        
        if ($user->role !== 3) {
            return $this->error('无权访问', 403);
        }

        try {
            // 开始验号仅登记验号员，状态迁移统一由主链维护
            $order = $this->orderService->startInspect((int) $orderId, (int) $user->id);

            return $this->success([
                'order' => $order,
                'account' => $order->account
            ], '开始验号');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 完成验号提交报告
     */
    public function complete(Request $request)
    {
        $this->validate($request, [
            'order_id' => 'required|integer',
            'inspect_result' => 'required|integer|in:1,2,3',
            'inspect_details' => 'required|array',
            'diff_items' => 'array',
            'security_assessment' => 'array',
            'summary' => 'required|string|max:500',
            'suggestion' => 'string|max:500',
            'images' => 'array'
        ]);

        $user = $request->user();
        
        if ($user->role !== 3) {
            return $this->error('无权访问', 403);
        }

        try {
            $order = Order::find($request->order_id);

            if (!$order) {
                return $this->error('订单不存在', 404);
            }

            if ($order->status !== Order::STATUS_PENDING_INSPECT) {
                return $this->error('订单状态异常');
            }

            if (!$order->account) {
                return $this->error('关联账号不存在，无法更新验号状态', 422);
            }

            // 一个订单仅允许一份验号报告（t_inspect_report.uk_order_id）
            if (InspectReport::where('order_id', $order->id)->exists()) {
                return $this->error('该订单已提交验号报告，请勿重复提交', 409);
            }

            // 报告落库与状态迁移同事务，避免主链失败后留下孤儿报告
            $report = DB::transaction(function () use ($order, $request, $user) {
                $report = InspectReport::create([
                    'order_id' => $order->id,
                    'account_id' => $order->account_id,
                    'inspector_id' => $user->id,
                    'inspector_name' => $user->nickname,
                    'inspect_result' => $request->inspect_result,
                    'inspect_details' => $request->inspect_details,
                    'diff_items' => $request->diff_items ?? [],
                    'security_assessment' => $request->security_assessment ?? [],
                    'summary' => $request->summary,
                    'suggestion' => $request->suggestion,
                    'start_time' => now(),
                    'end_time' => now(),
                    'duration' => 0,
                    'images' => $request->images ?? []
                ]);

                // 订单/账号状态迁移统一委托主链（1 通过 / 2 不符 / 3 存疑转人工）
                $this->orderService->confirmInspect(
                    (int) $order->id,
                    (int) $user->id,
                    (int) $request->inspect_result,
                    ['id' => $report->id]
                );

                return $report;
            });

            return $this->success($report, '验号报告提交成功', 201);
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                return $this->error('该订单已提交验号报告，请勿重复提交', 409);
            }

            Log::error('验号报告提交失败', [
                'order_id' => $request->order_id,
                'error' => $e->getMessage(),
            ]);
            return $this->error('验号报告提交失败，请稍后重试', 500);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 是否唯一索引冲突（MySQL 23000 / 1062）
     */
    protected function isDuplicateKey(QueryException $e): bool
    {
        return (string) $e->getCode() === '23000'
            || (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    /**
     * 查看验号报告
     */
    public function report(Request $request, $orderId)
    {
        $order = Order::with('inspectReport')->findOrFail($orderId);
        
        // 验证权限（买家、卖家、管理员可查看）
        $userId = $request->user()->id;
        $userRole = $request->user()->role;
        
        if ($order->buyer_id !== $userId && $order->seller_id !== $userId && $userRole !== 3) {
            return $this->error('无权查看', 403);
        }

        $report = $order->inspectReport;
        
        if (!$report) {
            return $this->error('验号报告不存在');
        }

        return $this->success($report);
    }

    /**
     * 验号报告列表（管理员）
     */
    public function reportList(Request $request)
    {
        $user = $request->user();
        
        if ($user->role !== 3) {
            return $this->error('无权访问', 403);
        }

        $query = InspectReport::with(['order:id,order_no', 'inspector:id,nickname']);

        if ($request->has('inspect_result')) {
            $query->where('inspect_result', $request->inspect_result);
        }

        if ($request->has('inspector_id')) {
            $query->where('inspector_id', $request->inspector_id);
        }

        $reports = $query->orderBy('create_time', 'desc')->paginate(20);

        return $this->successPaginate($reports);
    }
}