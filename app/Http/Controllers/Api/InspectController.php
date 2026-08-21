<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Order;
use App\Models\InspectReport;
use App\Services\InspectService;
use Illuminate\Http\Request;

class InspectController extends Controller
{
    use ApiResponse;

    protected InspectService $inspectService;

    public function __construct(InspectService $inspectService)
    {
        $this->inspectService = $inspectService;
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
            $order = Order::findOrFail($orderId);
            
            if ($order->status !== Order::STATUS_PENDING_INSPECT) {
                return $this->error('订单状态异常');
            }

            $order->inspector_id = $user->id;
            $order->save();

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
            $order = Order::findOrFail($request->order_id);
            
            if ($order->status !== Order::STATUS_PENDING_INSPECT) {
                return $this->error('订单状态异常');
            }

            // 创建验号报告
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

            // 更新订单状态
            $order->inspect_status = $request->inspect_result;
            $order->inspect_report_id = $report->id;
            $order->inspect_time = now();

            if ($request->inspect_result == 1) {
                // 验号通过
                $order->status = Order::STATUS_INSPECTED;
            } else {
                // 验号不符
                $order->status = Order::STATUS_INSPECT_MISMATCH;
            }

            $order->save();

            // 更新账号验号状态
            $account = $order->account;
            if (!$account) {
                return $this->error('关联账号不存在，无法更新验号状态', 422);
            }
            $account->inspect_status = $request->inspect_result;
            $account->inspect_report_id = $report->id;
            $account->save();

            return $this->success($report, '验号报告提交成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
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