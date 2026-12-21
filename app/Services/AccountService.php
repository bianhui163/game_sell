<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountService
{
    public function publish(int $sellerId, array $data): Account
    {
        return DB::transaction(function () use ($sellerId, $data) {
            $seller = User::findOrFail($sellerId);

            if (!$seller->is_real_name) {
                throw new \Exception('请先完成实名认证');
            }

            if ($seller->role != 2) {
                $seller->role = 2;
                $seller->save();
            }

            $game = Game::findOrFail($data['game_id']);

            $account = Account::create([
                'seller_id' => $sellerId,
                'game_id' => $data['game_id'],
                'game_name' => $game->name,
                'server_name' => $data['server_name'] ?? '',
                'role_name' => $data['role_name'] ?? '',
                'password' => encrypt($data['password'] ?? ''),
                'rank' => $data['rank'] ?? '',
                'level' => $data['level'] ?? 0,
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'origin_price' => $data['origin_price'] ?? null,
                'cover_image' => $data['cover_image'] ?? '',
                'images' => $data['images'] ?? [],
                'bind_phone' => $data['bind_phone'] ?? 1,
                'bind_email' => $data['bind_email'] ?? 1,
                'bind_real_name' => $data['bind_real_name'] ?? 1,
                'can_bind_desc' => $data['can_bind_desc'] ?? null,
                // 默认进待审；仅 AUTO_PASS_AUDIT_ON_PUBLISH=true 时实名卖家可直通上架
                'sale_status' => (
                    config('platform.auto_pass_audit_on_publish') && $seller->is_real_name
                ) ? 2 : 1,
                'audit_status' => (
                    config('platform.auto_pass_audit_on_publish') && $seller->is_real_name
                ) ? 1 : 0,
            ]);

            return $account;
        });
    }

    public function audit(int $accountId, int $status, string $remark = ''): Account
    {
        $account = Account::findOrFail($accountId);

        if ($status == 1) {
            $account->audit_status = 1;
            $account->sale_status = 2;
            $account->audit_remark = null;
        } elseif ($status == 2) {
            $account->audit_status = 2;
            $account->sale_status = 6;
            $account->audit_remark = $remark;
        }

        $account->save();
        return $account;
    }

    public function auditAccount(int $accountId, int $status, string $remark = ''): Account
    {
        return $this->audit($accountId, $status, $remark);
    }

    public function update(int $accountId, int $sellerId, array $data): Account
    {
        $account = Account::where('id', $accountId)
            ->where('seller_id', $sellerId)
            ->firstOrFail();

        $fillable = ['price', 'description', 'cover_image', 'images', 'rank', 'level', 'can_bind_desc'];

        foreach ($fillable as $field) {
            if (isset($data[$field])) {
                $account->$field = $data[$field];
            }
        }

        $account->save();
        return $account;
    }

    public function toggleTop(int $accountId, int $sellerId, bool $isTop): Account
    {
        $account = Account::where('id', $accountId)
            ->where('seller_id', $sellerId)
            ->firstOrFail();

        $account->is_top = $isTop ? 1 : 0;
        $account->top_expire_time = $isTop ? now()->addDays(7) : null;
        $account->save();

        return $account;
    }

    public function offShelf(int $accountId, int $sellerId): Account
    {
        $account = Account::where('id', $accountId)
            ->where('seller_id', $sellerId)
            ->firstOrFail();

        if ($account->sale_status == 5) {
            throw new \Exception('账号已出售，无法操作');
        }

        if ((int) $account->sale_status === 4) {
            throw new \Exception('账号交易锁定中，无法下架');
        }

        $account->sale_status = 3;
        $account->save();
        return $account;
    }

    public function onShelf(int $accountId, int $sellerId): Account
    {
        $account = Account::where('id', $accountId)
            ->where('seller_id', $sellerId)
            ->firstOrFail();

        if ($account->audit_status != 1) {
            throw new \Exception('账号审核未通过，无法上架');
        }

        if ((int) $account->sale_status === 4) {
            throw new \Exception('账号交易锁定中，无法上架');
        }

        $account->sale_status = 2;
        $account->save();
        return $account;
    }

    public function lock(int $accountId): Account
    {
        $account = Account::lockForUpdate()->findOrFail($accountId);
        if (!in_array($account->sale_status, [2, 3])) {
            throw new \Exception('当前状态不可锁定');
        }
        $account->sale_status = 4;
        $account->save();
        return $account;
    }

    public function unlock(int $accountId): Account
    {
        $account = Account::lockForUpdate()->findOrFail($accountId);

        // 非锁定态说明锁已被其它流程释放，跳过并记日志，避免整单事务回滚
        if ((int) $account->sale_status !== 4) {
            Log::warning('账号未处于锁定状态，跳过解锁', [
                'account_id' => $accountId,
                'sale_status' => $account->sale_status,
            ]);
            return $account;
        }

        if ($account->audit_status == 1) {
            $account->sale_status = 2;
        } else {
            $account->sale_status = 3;
        }
        $account->save();
        return $account;
    }

    public function markSold(int $accountId): Account
    {
        $account = Account::lockForUpdate()->findOrFail($accountId);
        if ($account->sale_status != 4) {
            throw new \Exception('账号未处于交易锁定状态，无法标记为已售');
        }
        $account->sale_status = 5;
        $account->sales_count = $account->sales_count + 1;
        $account->save();
        return $account;
    }

    public function incrementView(int $accountId): Account
    {
        $account = Account::findOrFail($accountId);
        $account->view_count = $account->view_count + 1;
        $account->save();
        return $account;
    }

    public function getAccountList(array $filters, int $perPage = 20)
    {
        $query = Account::with(['seller:id,nickname,avatar,credit_score,positive_rate'])
            ->where('is_delete', 0)
            ->where('sale_status', 2)
            ->where('audit_status', 1);

        if (!empty($filters['game_id'])) {
            $query->where('game_id', $filters['game_id']);
        }

        if (!empty($filters['seller_id'])) {
            $query->where('seller_id', $filters['seller_id']);
        }

        if (!empty($filters['keyword'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('role_name', 'like', "%{$filters['keyword']}%")
                  ->orWhere('description', 'like', "%{$filters['keyword']}%")
                  ->orWhere('game_name', 'like', "%{$filters['keyword']}%");
            });
        }

        if (!empty($filters['server_name'])) {
            $query->where('server_name', 'like', "%{$filters['server_name']}%");
        }

        if (!empty($filters['rank'])) {
            $query->where('rank', 'like', "%{$filters['rank']}%");
        }

        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['has_real_name']) && $filters['has_real_name'] !== '' && $filters['has_real_name'] !== null) {
            $query->where('bind_real_name', (int) $filters['has_real_name'] ? 1 : 0);
        }

        if (!empty($filters['has_inspect'])) {
            $query->where('inspect_status', 1);
        }

        // 账号表无独立包赔字段；筛选项保留兼容，当前无可用列时不额外过滤

        $sortField = $filters['sort_field'] ?? 'create_time';
        $sortDir = $filters['sort_dir'] ?? 'desc';

        if ($sortField === 'positive_rate') {
            $query->orderBy(
                User::select('positive_rate')
                    ->whereColumn('t_user.id', 't_account.seller_id')
                    ->limit(1),
                $sortDir
            );
        } else {
            $query->orderBy($sortField, $sortDir);
        }

        return $query->paginate($perPage);
    }

    public function getAdminList(array $filters, int $perPage = 20)
    {
        $query = Account::with(['seller:id,nickname,phone']);

        if (!empty($filters['audit_status'])) {
            $query->where('audit_status', $filters['audit_status']);
        }

        if (!empty($filters['sale_status'])) {
            $query->where('sale_status', $filters['sale_status']);
        }

        if (!empty($filters['seller_id'])) {
            $query->where('seller_id', $filters['seller_id']);
        }

        if (!empty($filters['game_id'])) {
            $query->where('game_id', $filters['game_id']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }
}
