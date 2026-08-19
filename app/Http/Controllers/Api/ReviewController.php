<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Review;
use App\Models\Order;
use App\Models\Account;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    use ApiResponse;

    protected CreditService $creditService;

    public function __construct(CreditService $creditService)
    {
        $this->creditService = $creditService;
    }

    public function create(Request $request)
    {
        $this->validate($request, [
            'order_id' => 'required|integer',
            'score' => 'required|integer|min:1|max:5',
            'content' => 'sometimes|string|max:200',
            'images' => 'sometimes|array',
            'item_score' => 'sometimes|array',
            'item_scores' => 'sometimes|array',
        ]);

        try {
            $order = Order::findOrFail($request->input('order_id'));

            if ($order->status != Order::STATUS_COMPLETED) {
                throw new \Exception('订单未完成，无法评价');
            }

            if ($order->complete_time && $order->complete_time < now()->subDays(7)) {
                throw new \Exception('订单完成超过7天，无法评价');
            }

            $existing = Review::where('order_id', $order->id)->first();
            if ($existing) {
                throw new \Exception('该订单已评价');
            }

            $user = $request->user();
            $isBuyer = $order->buyer_id == $user->id;
            $isSeller = $order->seller_id == $user->id;

            if (!$isBuyer && !$isSeller) {
                throw new \Exception('无权评价');
            }

            $reviewerId = $isBuyer ? $user->id : $order->seller_id;
            $revieweeId = $isBuyer ? $order->seller_id : $order->buyer_id;

            // 评价防刷：30天内同一买家对同一卖家只能评价一次
            $recentReview = Review::where('reviewer_id', $reviewerId)
                ->where('reviewee_id', $revieweeId)
                ->where('create_time', '>=', now()->subDays(30))
                ->exists();
            if ($recentReview) {
                throw new \Exception('30天内已对该用户评价过，请稍后再评');
            }

            $review = Review::create([
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'account_id' => $order->account_id,
                'reviewer_id' => $reviewerId,
                'reviewee_id' => $revieweeId,
                'score' => $request->input('score'),
                'item_score' => $request->input('item_score', $request->input('item_scores')),
                'content' => $request->input('content'),
                'images' => $request->input('images', []),
                'status' => 1,
            ]);

            // 信用分联动：买家评价卖家，好评+0.2，差评-1.0
            if ($isBuyer) {
                $score = (int) $request->input('score');
                if ($score >= 4) {
                    $this->creditService->addLog($revieweeId, 2, '获得好评', 0.2, 'review', $review->id);
                } elseif ($score <= 2) {
                    $this->creditService->addLog($revieweeId, 3, '获得差评', -1.0, 'review', $review->id);
                }

                // 更新卖家好评率
                $this->updatePositiveRate($revieweeId);
            }

            return $this->success($review, '评价成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function accountReviews(Request $request, int $accountId)
    {
        $perPage = $request->input('page_size', 20);
        $list = Review::where('account_id', $accountId)
            ->where('status', 1)
            ->with(['reviewer:id,nickname,avatar'])
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function sellerReviews(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $sellerId = $request->input('seller_id');

        $query = Review::where('status', 1)
            ->with(['reviewer:id,nickname,avatar']);

        if ($sellerId) {
            $query->where('reviewee_id', $sellerId);
        } else {
            $query->where('reviewee_id', $request->user()->id);
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function myReviews(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $list = Review::where('reviewer_id', $request->user()->id)
            ->with(['reviewee:id,nickname,avatar'])
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return $this->successPaginate($list);
    }

    protected function updatePositiveRate(int $userId): void
    {
        $total = Review::where('reviewee_id', $userId)->where('status', 1)->count();
        if ($total === 0) {
            User::where('id', $userId)->update(['positive_rate' => 100.00]);
            return;
        }
        $good = Review::where('reviewee_id', $userId)->where('status', 1)->where('score', '>=', 4)->count();
        $rate = round(($good / $total) * 100, 2);
        User::where('id', $userId)->update(['positive_rate' => $rate]);
    }

    public function reply(Request $request, int $id)
    {
        $this->validate($request, [
            'reply' => 'required|string|max:500',
        ]);

        try {
            $review = Review::findOrFail($id);
            $user = $request->user();

            if ($review->reviewee_id != $user->id) {
                throw new \Exception('无权回复');
            }

            $review->reply = $request->input('reply');
            $review->reply_time = now();
            $review->save();

            return $this->success($review, '回复成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function append(Request $request, int $id)
    {
        $this->validate($request, [
            'append_content' => 'required|string|max:500',
        ]);

        try {
            $review = Review::findOrFail($id);
            $user = $request->user();

            if ($review->reviewer_id != $user->id) {
                throw new \Exception('无权追评');
            }

            if ($review->create_time && $review->create_time < now()->subDays(30)) {
                throw new \Exception('评价超过30天，无法追评');
            }

            $review->append_content = $request->input('append_content');
            $review->append_time = now();
            $review->save();

            return $this->success($review, '追评成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}