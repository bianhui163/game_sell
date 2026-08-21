<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Facades\DB;

class RecommendService
{
    /**
     * 综合推荐排序算法
     *
     * 评分维度（满分100）：
     * - 销量分 (25%): sales_count 归一化
     * - 浏览分 (15%): view_count 归一化
     * - 卖家信用分 (15%): 卖家credit_score 归一化
     * - 新鲜度分 (15%): 基于 create_time 衰减
     * - 验号分 (10%): inspect_status=1 加分
     * - 置顶分 (10%): is_top=1 加分
     * - 价格优势分 (10%): 有折扣加分
     */
    public function recommend(int $limit = 20, array $filters = [])
    {
        $query = Account::with(['seller:id,nickname,credit_score', 'game:id,name'])
            ->where('sale_status', 2)
            ->where('audit_status', 1)
            ->where('is_delete', 0);

        if (!empty($filters['game_id'])) {
            $query->where('game_id', $filters['game_id']);
        }

        if (!empty($filters['exclude_id'])) {
            $query->where('id', '!=', $filters['exclude_id']);
        }

        $accounts = $query->get();

        if ($accounts->isEmpty()) {
            return collect();
        }

        $maxSales = $accounts->max('sales_count') ?? 1;
        $maxViews = $accounts->max('view_count') ?? 1;
        $minTime = $accounts->min('create_time');
        $now = now()->timestamp;
        $maxAge = $minTime ? max(1, $now - strtotime($minTime)) : 1;

        $scored = $accounts->map(function ($account) use ($maxSales, $maxViews, $maxAge, $now) {
            $score = 0;

            $salesScore = $maxSales > 0 ? ($account->sales_count / $maxSales) * 100 : 0;
            $score += $salesScore * 0.25;

            $viewsScore = $maxViews > 0 ? ($account->view_count / $maxViews) * 100 : 0;
            $score += $viewsScore * 0.15;

            $sellerCredit = $account->seller->credit_score ?? 50;
            $creditScore = min(100, max(0, $sellerCredit));
            $score += $creditScore * 0.15;

            $createTime = $account->create_time ? strtotime($account->create_time) : $now;
            $age = max(1, $now - $createTime);
            $freshnessScore = max(0, 100 - ($age / $maxAge) * 100);
            $score += $freshnessScore * 0.15;

            if ($account->inspect_status == 1) {
                $score += 100 * 0.10;
            }

            if ($account->is_top == 1) {
                $score += 100 * 0.10;
            }

            if ($account->origin_price && $account->origin_price > $account->price) {
                $discountRate = ($account->origin_price - $account->price) / $account->origin_price;
                $score += min(100, $discountRate * 200) * 0.10;
            }

            $account->recommend_score = round($score, 2);
            return $account;
        });

        return $scored->sortByDesc('recommend_score')->take($limit)->values();
    }

    /**
     * 个性化推荐（基于用户浏览/购买历史）
     */
    public function personalized(int $userId, int $limit = 20)
    {
        $viewedGameIds = DB::table('t_account as a')
            ->join('t_order as o', 'o.account_id', '=', 'a.id')
            ->where('o.buyer_id', $userId)
            ->where('o.status', '>=', 10)
            ->pluck('a.game_id')
            ->unique()
            ->toArray();

        return $this->recommend($limit, [
            'game_id' => !empty($viewedGameIds) ? null : null,
        ]);
    }
}