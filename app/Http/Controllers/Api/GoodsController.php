<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Account;
use App\Models\Game;
use App\Services\RecommendService;
use Illuminate\Http\Request;

class GoodsController extends Controller
{
    use ApiResponse;

    protected RecommendService $recommendService;

    public function __construct(RecommendService $recommendService)
    {
        $this->recommendService = $recommendService;
    }

    /**
     * 商品列表（买家浏览）
     */
    public function list(Request $request)
    {
        $query = Account::with(['seller:id,nickname,avatar,credit_score', 'game:id,name,icon'])
            ->where('sale_status', 2) // 已上架
            ->where('audit_status', 1)
            ->where('is_delete', 0);

        // 游戏筛选
        if ($request->has('game_id')) {
            $query->where('game_id', $request->game_id);
        }

        // 区服筛选
        if ($request->has('server_name')) {
            $query->where('server_name', 'like', "%{$request->server_name}%");
        }

        // 段位筛选
        if ($request->has('rank')) {
            $query->where('rank', $request->rank);
        }

        // 价格区间筛选
        if ($request->has('price_min')) {
            $query->where('price', '>=', $request->price_min);
        }
        if ($request->has('price_max')) {
            $query->where('price', '<=', $request->price_max);
        }

        // 实名状态筛选
        if ($request->has('bind_real_name')) {
            $query->where('bind_real_name', $request->bind_real_name);
        }

        // 包赔标识筛选
        if ($request->has('has_compensate') && $request->has_compensate) {
            $query->where('compensate_fee', '>', 0);
        }

        // 搜索关键词
        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('game_name', 'like', "%{$keyword}%")
                  ->orWhere('server_name', 'like', "%{$keyword}%")
                  ->orWhere('role_name', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        // 排序
        $sortField = $request->get('sort_field', 'create_time');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSortFields = ['price', 'sales_count', 'view_count', 'create_time'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortDir);
        }

        $pageSize = $request->get('page_size', 20);
        $accounts = $query->paginate($pageSize);

        // 格式化返回数据
        $items = $accounts->items();
        $formattedItems = array_map(function ($account) {
            return [
                'id' => $account->id,
                'title' => $account->game_name . ' ' . $account->server_name . ' ' . $account->role_name,
                'cover_image' => $account->cover_image,
                'game_name' => $account->game_name,
                'server_name' => $account->server_name,
                'rank' => $account->rank,
                'price' => $account->price,
                'seller_id' => $account->seller_id,
                'seller_credit' => $account->seller->credit_score ?? 0,
                'seller_sales' => $account->sales_count,
                'seller_review_rate' => $account->seller->reviews_avg ?? 0,
                'has_inspect' => $account->inspect_status == 1,
                'has_compensate_7d' => false, // 需要计算
                'sales_count' => $account->sales_count,
                'view_count' => $account->view_count,
            ];
        }, $items);

        return $this->successPaginate($accounts, '获取成功');
    }

    /**
     * 商品详情
     */
    public function detail($id)
    {
        $account = Account::with(['seller:id,nickname,avatar,credit_score', 'game:id,name,icon', 'inspectReport'])
            ->where('id', $id)
            ->where('is_delete', 0)
            ->where('sale_status', 2)
            ->where('audit_status', 1)
            ->firstOrFail();

        // 增加浏览次数
        $account->increment('view_count');

        $data = [
            'id' => $account->id,
            'game_name' => $account->game_name,
            'server_name' => $account->server_name,
            'role_name' => $account->role_name,
            'rank' => $account->rank,
            'level' => $account->level,
            'description' => $account->description,
            'price' => $account->price,
            'origin_price' => $account->origin_price,
            'cover_image' => $account->cover_image,
            'images' => $account->images,
            'bind_phone' => $account->bind_phone,
            'bind_email' => $account->bind_email,
            'bind_real_name' => $account->bind_real_name,
            'can_bind_desc' => $account->can_bind_desc,
            'seller' => [
                'id' => $account->seller->id,
                'nickname' => $account->seller->nickname,
                'avatar' => $account->seller->avatar,
                'credit_score' => $account->seller->credit_score,
            ],
            'sales_count' => $account->sales_count,
            'view_count' => $account->view_count,
            'inspect_report' => $account->inspectReport,
            'create_time' => $account->create_time,
        ];

        return $this->success($data);
    }

    /**
     * 搜索商品
     */
    public function search(Request $request)
    {
        $keyword = $request->get('keyword', '');
        
        if (empty($keyword)) {
            return $this->error('搜索关键词不能为空');
        }

        $accounts = Account::with(['seller:id,nickname,credit_score', 'game:id,name'])
            ->where('sale_status', 2)
            ->where('audit_status', 1)
            ->where('is_delete', 0)
            ->where(function ($query) use ($keyword) {
                $query->where('game_name', 'like', "%{$keyword}%")
                      ->orWhere('server_name', 'like', "%{$keyword}%")
                      ->orWhere('role_name', 'like', "%{$keyword}%")
                      ->orWhere('description', 'like', "%{$keyword}%");
            })
            ->orderBy('create_time', 'desc')
            ->paginate(20);

        return $this->successPaginate($accounts);
    }

    /**
     * 游戏分类列表
     */
    public function categories()
    {
        $games = Game::with('children')
            ->where('parent_id', 0)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->get();

        return $this->success($games);
    }

    /**
     * 推荐商品列表（综合排序）
     */
    public function recommend(Request $request)
    {
        $type = $request->get('type', 'composite');

        switch ($type) {
            case 'featured':
                $query = Account::with(['seller:id,nickname,credit_score', 'game:id,name'])
                    ->where('sale_status', 2)
                    ->where('audit_status', 1)
                    ->where('is_delete', 0)
                    ->where('inspect_status', 1)
                    ->where('is_top', 1)
                    ->orderBy('view_count', 'desc')
                    ->limit(20)
                    ->get();
                break;
            case 'discount':
                $query = Account::with(['seller:id,nickname,credit_score', 'game:id,name'])
                    ->where('sale_status', 2)
                    ->where('audit_status', 1)
                    ->where('is_delete', 0)
                    ->whereNotNull('origin_price')
                    ->whereColumn('origin_price', '>', 'price')
                    ->orderBy('create_time', 'desc')
                    ->limit(20)
                    ->get();
                break;
            case 'new':
                $query = Account::with(['seller:id,nickname,credit_score', 'game:id,name'])
                    ->where('sale_status', 2)
                    ->where('audit_status', 1)
                    ->where('is_delete', 0)
                    ->orderBy('create_time', 'desc')
                    ->limit(20)
                    ->get();
                break;
            case 'composite':
            default:
                $query = $this->recommendService->recommend(
                    $request->get('limit', 20),
                    $request->only(['game_id', 'exclude_id'])
                );
                break;
        }

        return $this->success($query);
    }
}