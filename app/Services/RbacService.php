<?php

namespace App\Services;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RbacService
{
    /**
     * 获取用户的权限列表
     */
    public function getUserPermissions(User $user): array
    {
        if ($user->role != 3) {
            return [];
        }

        // 未分配角色的管理员视为超管（兼容早期种子数据）
        if (!$user->admin_role_id) {
            return AdminRole::getAllPermissionSlugs();
        }

        $role = AdminRole::find($user->admin_role_id);
        if (!$role || $role->status != 1) {
            return [];
        }

        // 超级管理员拥有所有权限
        if ($role->isSuperAdmin()) {
            return AdminRole::getAllPermissionSlugs();
        }

        return $role->permissions ?? [];
    }

    /**
     * 检查用户是否拥有指定权限
     */
    public function hasPermission(User $user, string $permission): bool
    {
        $permissions = $this->getUserPermissions($user);
        return in_array($permission, $permissions, true);
    }

    /**
     * 是否拥有任一权限
     */
    public function hasAnyPermission(User $user, array $need): bool
    {
        if (empty($need)) {
            return true;
        }
        $have = $this->getUserPermissions($user);
        foreach ($need as $perm) {
            if (in_array($perm, $have, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 角色列表（分页）
     */
    public function listRoles(array $filters, int $perPage = 20)
    {
        $query = AdminRole::query();

        if (!empty($filters['keyword'])) {
            $kw = $filters['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', "%{$kw}%")
                  ->orWhere('slug', 'like', "%{$kw}%");
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('create_time', 'desc')->paginate($perPage);
    }

    /**
     * 获取所有启用的角色（下拉选择用）
     */
    public function getActiveRoles()
    {
        return AdminRole::where('status', 1)
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'slug', 'description']);
    }

    /**
     * 创建角色
     */
    public function createRole(array $data, int $creatorId): AdminRole
    {
        $slug = $data['slug'] ?? '';
        if (AdminRole::where('slug', $slug)->exists()) {
            throw new \Exception('角色标识已存在');
        }

        // 过滤合法权限
        $validSlugs = AdminRole::getAllPermissionSlugs();
        $permissions = array_values(array_intersect($data['permissions'] ?? [], $validSlugs));

        return AdminRole::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? '',
            'permissions' => $permissions,
            'status' => $data['status'] ?? 1,
            'creator_id' => $creatorId,
        ]);
    }

    /**
     * 更新角色
     */
    public function updateRole(int $id, array $data): AdminRole
    {
        $role = AdminRole::findOrFail($id);

        if ($role->isSuperAdmin()) {
            // 超级管理员只允许修改描述，权限不可改
            $role->description = $data['description'] ?? $role->description;
            $role->save();
            return $role;
        }

        if (isset($data['name'])) {
            $role->name = $data['name'];
        }
        if (isset($data['description'])) {
            $role->description = $data['description'];
        }
        if (isset($data['status'])) {
            $role->status = $data['status'];
        }

        if (isset($data['permissions'])) {
            $validSlugs = AdminRole::getAllPermissionSlugs();
            $role->permissions = array_values(array_intersect($data['permissions'], $validSlugs));
        }

        $role->save();
        return $role;
    }

    /**
     * 删除角色
     */
    public function deleteRole(int $id): void
    {
        $role = AdminRole::findOrFail($id);

        if ($role->isSuperAdmin()) {
            throw new \Exception('超级管理员角色不可删除');
        }

        // 检查是否有用户关联
        $userCount = User::where('admin_role_id', $id)->count();
        if ($userCount > 0) {
            throw new \Exception("该角色下还有 {$userCount} 个管理员，请先解除关联");
        }

        $role->delete();
    }

    /**
     * 创建管理员
     */
    public function createAdmin(array $data): User
    {
        if (User::where('phone', $data['phone'])->exists()) {
            throw new \Exception('手机号已存在');
        }

        $role = AdminRole::find($data['admin_role_id'] ?? 0);
        if (!$role) {
            throw new \Exception('请选择有效的管理员角色');
        }

        return User::create([
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'nickname' => $data['nickname'] ?? '管理员' . substr($data['phone'], -4),
            'role' => 3,
            'admin_role_id' => $role->id,
            'credit_score' => 100,
            'credit_level' => 3,
            'status' => 1,
        ]);
    }

    /**
     * 更新管理员信息
     */
    public function updateAdmin(int $id, array $data): User
    {
        $admin = User::where('id', $id)->where('role', 3)->firstOrFail();

        if (isset($data['nickname'])) {
            $admin->nickname = $data['nickname'];
        }
        if (isset($data['admin_role_id'])) {
            $role = AdminRole::find($data['admin_role_id']);
            if (!$role) {
                throw new \Exception('管理员角色不存在');
            }
            $admin->admin_role_id = $role->id;
        }
        if (isset($data['status'])) {
            $admin->status = $data['status'];
        }

        $admin->save();
        return $admin;
    }

    /**
     * 重置管理员密码
     */
    public function resetPassword(int $id, string $newPassword): void
    {
        $admin = User::where('id', $id)->where('role', 3)->firstOrFail();
        $admin->password = Hash::make($newPassword);
        $admin->save();
    }

    /**
     * 管理员列表（分页）
     */
    public function listAdmins(array $filters, int $perPage = 20)
    {
        $query = User::where('role', 3)->with('adminRole:id,name,slug');

        if (!empty($filters['keyword'])) {
            $kw = $filters['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('phone', 'like', "%{$kw}%")
                  ->orWhere('nickname', 'like', "%{$kw}%");
            });
        }

        if (isset($filters['admin_role_id']) && $filters['admin_role_id']) {
            $query->where('admin_role_id', $filters['admin_role_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('create_time', 'desc')->paginate($perPage);
    }

    /**
     * 删除管理员（降级为普通用户）
     */
    public function deleteAdmin(int $id): void
    {
        $admin = User::where('id', $id)->where('role', 3)->firstOrFail();

        // 不能删除自己
        if (request()->user() && request()->user()->id == $id) {
            throw new \Exception('不能删除当前登录的管理员');
        }

        $admin->role = 1;
        $admin->admin_role_id = null;
        $admin->save();
    }
}
