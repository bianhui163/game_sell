<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\AccountService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    use ApiResponse;

    protected AccountService $accountService;

    public function __construct(AccountService $accountService)
    {
        $this->accountService = $accountService;
    }

    public function index(Request $request)
    {
        $filters = $request->only([
            'game_id', 'keyword', 'status', 'min_price', 'max_price',
            'sort_field', 'sort_dir', 'server_name', 'rank',
            'has_real_name', 'has_compensate', 'has_inspect',
        ]);
        $perPage = $request->input('page_size', 20);
        $list = $this->accountService->getAccountList($filters, $perPage);
        return $this->successPaginate($list);
    }

    public function show(Request $request, $id)
    {
        $account = \App\Models\Account::with(['seller:id,nickname,avatar,credit_score,positive_rate'])
            ->where('is_delete', 0)
            ->findOrFail($id);

        $user = $request->user();
        $isOwner = $user && (int) $user->id === (int) $account->seller_id;
        $isAdmin = $user && (int) $user->role === 3;
        $isPublic = (int) $account->sale_status === 2 && (int) $account->audit_status === 1;

        if (!$isPublic && !$isOwner && !$isAdmin) {
            return $this->error('账号不存在或已下架', 404);
        }

        $this->accountService->incrementView($id);
        return $this->success($account);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'game_id' => 'required|integer',
            'server_name' => 'required|string|max:50',
            'password' => 'required|string|max:500',
            'price' => 'required|numeric|min:0.01',
            'rank' => 'sometimes|string|max:30',
            'level' => 'sometimes|integer',
            'description' => 'sometimes|string',
            'cover_image' => 'required|string|max:500',
            'images' => 'sometimes|array',
        ]);

        try {
            $account = $this->accountService->publish($request->user()->id, $request->all());
            return $this->success($account, '发布成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function update(Request $request, int $id)
    {
        $this->validate($request, [
            'price' => 'sometimes|numeric|min:0.01',
            'description' => 'sometimes|string',
            'cover_image' => 'sometimes|string|max:500',
        ]);

        try {
            $account = $this->accountService->update($id, $request->user()->id, $request->all());
            return $this->success($account, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function myAccounts(Request $request)
    {
        $filters = $request->only(['status']);
        $perPage = $request->input('page_size', 20);
        $query = \App\Models\Account::where('seller_id', $request->user()->id);

        if (!empty($filters['status'])) {
            $query->where('sale_status', $filters['status']);
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function toggleTop(Request $request, int $id)
    {
        $this->validate($request, [
            'is_top' => 'required|boolean',
        ]);

        try {
            $account = $this->accountService->toggleTop($id, $request->user()->id, $request->input('is_top'));
            return $this->success($account);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function offShelf(Request $request, int $id)
    {
        try {
            $account = $this->accountService->offShelf($id, $request->user()->id);
            return $this->success($account, '已下架');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function onShelf(Request $request, int $id)
    {
        try {
            $account = $this->accountService->onShelf($id, $request->user()->id);
            return $this->success($account, '已上架');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function toggleFavorite(Request $request, int $id)
    {
        $user = $request->user();
        $favorite = \App\Models\Favorite::where('user_id', $user->id)
            ->where('account_id', $id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            return $this->success(['favorited' => false], '已取消收藏');
        }

        \App\Models\Favorite::create([
            'user_id' => $user->id,
            'account_id' => $id,
        ]);

        return $this->success(['favorited' => true], '收藏成功');
    }

    public function myFavorites(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $list = \App\Models\Favorite::where('user_id', $request->user()->id)
            ->with(['account.seller:id,nickname'])
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return $this->successPaginate($list);
    }
}
