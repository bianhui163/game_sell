<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Coupon;
use App\Models\UserCoupon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CouponController extends Controller
{
    use ApiResponse;

    public function available(Request $request)
    {
        $list = Coupon::available()
            ->whereColumn('received', '<', 'total')
            ->with('game:id,name')
            ->orderBy('create_time', 'desc')
            ->get();

        return $this->success($list);
    }

    public function mine(Request $request)
    {
        $query = UserCoupon::with(['coupon.game:id,name'])
            ->where('user_id', $request->user()->id);

        $status = $request->input('status');
        if ($status && in_array($status, ['available', 'used', 'expired'])) {
            $query->where('status', $status);
        }

        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function receive(Request $request, int $id)
    {
        $userId = $request->user()->id;
        $couponId = $id;

        try {
            return DB::transaction(function () use ($userId, $couponId) {
                $coupon = Coupon::available()->lockForUpdate()->find($couponId);
                if (!$coupon) {
                    return $this->error('优惠券不存在或已失效', 422);
                }

                if ($coupon->received >= $coupon->total) {
                    return $this->error('优惠券已领完', 422);
                }

                $exists = UserCoupon::where('user_id', $userId)
                    ->where('coupon_id', $couponId)
                    ->exists();

                if ($exists) {
                    return $this->error('您已领取该优惠券', 422);
                }

                UserCoupon::create([
                    'user_id' => $userId,
                    'coupon_id' => $couponId,
                    'status' => 'available',
                ]);

                $coupon->increment('received');

                return $this->success(null, '领取成功');
            });
        } catch (\Exception $e) {
            return $this->error('领取失败，请重试', 422);
        }
    }

    // ==================== 后台管理 ====================

    public function adminList(Request $request)
    {
        $query = Coupon::with('game:id,name');

        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%' . $request->input('keyword') . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return $this->successPaginate($list);
    }

    public function adminCreate(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:50',
            'type' => 'required|integer|in:1,2,3',
            'value' => 'required|numeric|min:0',
            'min_amount' => 'sometimes|numeric|min:0',
            'scope' => 'sometimes|integer|in:1,2',
            'game_id' => 'sometimes|integer',
            'total' => 'required|integer|min:1',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $coupon = Coupon::create([
                'name' => $request->input('name'),
                'type' => $request->input('type'),
                'value' => $request->input('value'),
                'min_amount' => $request->input('min_amount', 0),
                'scope' => $request->input('scope', 1),
                'game_id' => $request->input('scope', 1) == 2 ? $request->input('game_id') : null,
                'total' => $request->input('total'),
                'received' => 0,
                'start_time' => $request->input('start_time'),
                'end_time' => $request->input('end_time'),
                'status' => $request->input('status', 1),
            ]);
            return $this->success($coupon, '优惠券创建成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function adminUpdate(Request $request, int $id)
    {
        $coupon = Coupon::findOrFail($id);

        $this->validate($request, [
            'name' => 'sometimes|string|max:50',
            'type' => 'sometimes|integer|in:1,2,3',
            'value' => 'sometimes|numeric|min:0',
            'min_amount' => 'sometimes|numeric|min:0',
            'scope' => 'sometimes|integer|in:1,2',
            'game_id' => 'sometimes|integer',
            'total' => 'sometimes|integer|min:1',
            'start_time' => 'sometimes|date',
            'end_time' => 'sometimes|date',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $data = $request->only(['name', 'type', 'value', 'min_amount', 'scope', 'total', 'start_time', 'end_time', 'status']);
            if ($request->has('scope') && $request->input('scope') == 2 && $request->has('game_id')) {
                $data['game_id'] = $request->input('game_id');
            } elseif ($request->has('scope') && $request->input('scope') == 1) {
                $data['game_id'] = null;
            }
            $coupon->update($data);
            return $this->success($coupon, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function adminDestroy(int $id)
    {
        $coupon = Coupon::findOrFail($id);
        try {
            $coupon->delete();
            return $this->success(null, '优惠券已删除');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
