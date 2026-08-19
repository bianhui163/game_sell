<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Appeal;
use App\Models\Order;
use Illuminate\Http\Request;

class AppealController extends Controller
{
    use ApiResponse;

    /**
     * 发起申诉
     */
    public function create(Request $request)
    {
        $this->validate($request, [
            'order_id' => 'required|integer',
            'appeal_type' => 'required|integer|in:1,2,3,4,5',
            'reason' => 'required|string|max:500',
            'evidence' => 'array|max:9',
            'evidence.*' => 'string|max:500',
            'is_compensate_claim' => 'sometimes|boolean',
            'compensate_type' => 'sometimes|integer|in:7,15',
            'expected_amount' => 'nullable|numeric|min:0',
            'claim_type' => 'sometimes|integer',
            'expected' => 'sometimes|integer', // 前端别名 → claim_type
            'found_time' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        $order = Order::findOrFail($request->order_id);

        // 验证订单状态
        if (!in_array($order->status, [Order::STATUS_PENDING_CONFIRM, Order::STATUS_COMPLETED])) {
            return $this->error('当前订单状态无法申诉');
        }

        // 验证是否是订单相关方
        $userId = $request->user()->id;
        $userType = 0;
        if ($order->buyer_id === $userId) {
            $userType = 1;
        } elseif ($order->seller_id === $userId) {
            $userType = 2;
        } else {
            return $this->error('无权操作此订单', 403);
        }

        // 检查是否已有未处理申诉
        $existingAppeal = Appeal::where('order_id', $order->id)
            ->where('status', 0)
            ->first();

        if ($existingAppeal) {
            return $this->error('该订单已有待处理申诉');
        }

        $meta = [
            'original_status' => $order->status,
            'is_compensate_claim' => (bool) $request->input('is_compensate_claim', false),
            'compensate_type' => $request->input('compensate_type'),
            'expected_amount' => $request->input('expected_amount'),
            'claim_type' => $request->input('claim_type', $request->input('expected')),
            'found_time' => $request->input('found_time'),
            'contact_phone' => $request->input('contact_phone'),
        ];

        $appeal = Appeal::create([
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'user_id' => $userId,
            'user_type' => $userType,
            'defendant_id' => $userType == 1 ? $order->seller_id : $order->buyer_id,
            'appeal_type' => $request->appeal_type,
            'reason' => $request->reason,
            'evidence' => $request->evidence ?? [],
            'status' => 0,
            'verdict_detail' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);

        $order->status = Order::STATUS_APPEAL;
        $order->save();

        return $this->success($appeal, '申诉提交成功', 201);
    }

    /**
     * 我的申诉列表
     */
    public function list(Request $request)
    {
        $user = $request->user();

        $query = Appeal::with(['order:id,order_no,status', 'defendant:id,nickname'])
            ->where('user_id', $user->id);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', (int) $request->input('status'));
        }

        $perPage = (int) $request->input('page_size', 20);
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $appeals = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($appeals);
    }

    /**
     * 申诉详情
     */
    public function detail(Request $request, $id)
    {
        $appeal = Appeal::with(['order', 'defendant:id,nickname,avatar'])
            ->findOrFail($id);

        // 验证权限
        $userId = $request->user()->id;
        if ($appeal->user_id !== $userId && $appeal->defendant_id !== $userId) {
            return $this->error('无权查看此申诉', 403);
        }

        return $this->success($appeal);
    }

    /**
     * 补充举证材料
     */
    public function addEvidence(Request $request, $id)
    {
        $this->validate($request, [
            'evidence' => 'required|array|max:5'
        ]);

        $appeal = Appeal::findOrFail($id);

        // 验证权限
        if ($appeal->user_id !== $request->user()->id) {
            return $this->error('无权操作此申诉', 403);
        }

        if ($appeal->status !== 0) {
            return $this->error('申诉已处理，无法补充材料');
        }

        // 合并证据
        $existingEvidence = $appeal->evidence ?? [];
        $newEvidence = array_merge($existingEvidence, $request->evidence);
        
        $appeal->evidence = $newEvidence;
        $appeal->reply_count++;
        $appeal->save();

        return $this->success($appeal, '证据补充成功');
    }

    /**
     * 撤销申诉
     */
    public function cancel(Request $request, $id)
    {
        $appeal = Appeal::findOrFail($id);

        // 验证权限
        if ($appeal->user_id !== $request->user()->id) {
            return $this->error('无权操作此申诉', 403);
        }

        if ($appeal->status !== 0) {
            return $this->error('申诉已处理，无法撤销');
        }

        $appeal->status = 3; // 已撤销
        $appeal->save();

        // 恢复订单原始状态
        $order = Order::find($appeal->order_id);
        if ($order) {
            $originalStatus = Order::STATUS_PENDING_CONFIRM;
            if (!empty($appeal->verdict_detail)) {
                $decoded = json_decode($appeal->verdict_detail, true);
                if (is_array($decoded) && isset($decoded['original_status'])) {
                    $originalStatus = (int) $decoded['original_status'];
                } elseif (str_starts_with((string) $appeal->verdict_detail, 'original_status:')) {
                    $originalStatus = (int) substr($appeal->verdict_detail, strlen('original_status:'));
                }
            }
            if ($originalStatus === Order::STATUS_APPEAL) {
                $originalStatus = Order::STATUS_COMPLETED;
            }
            $order->status = $originalStatus;
            $order->save();
        }

        return $this->success(null, '申诉已撤销');
    }
}