<?php

namespace App\Models;

class AdminMenu extends BaseModel
{
    protected $table = 'sys_admin_menu';

    protected $fillable = [
        'parent_id', 'title', 'path', 'component', 'icon',
        'permission', 'sort', 'is_menu', 'visible', 'status',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'sort' => 'integer',
        'is_menu' => 'integer',
        'visible' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 获取全部菜单（按排序）- 管理用
     */
    public static function getAllOrdered(): \Illuminate\Database\Eloquent\Collection
    {
        return self::orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * 获取启用的菜单（按排序）
     */
    public static function getActiveOrdered(): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('status', 1)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * 构建树形结构
     */
    public static function buildTree(\Illuminate\Database\Eloquent\Collection $menus, int $parentId = 0): array
    {
        $tree = [];
        foreach ($menus as $menu) {
            if ((int) $menu->parent_id === $parentId) {
                $item = $menu->toArray();
                $children = self::buildTree($menus, (int) $menu->id);
                if (!empty($children)) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }

    /**
     * 根据权限过滤菜单树
     */
    public static function filterByPermissions(array $tree, array $permissions, bool $isSuperAdmin = false): array
    {
        $result = [];
        foreach ($tree as $node) {
            // 权限校验：无 permission 或超管或权限包含则通过
            $permOk = $isSuperAdmin || empty($node['permission']) || in_array($node['permission'], $permissions);
            if (!$permOk) {
                continue;
            }
            // 不可见 / 禁用 / 非菜单项 跳过
            if ((int) $node['visible'] !== 1 || (int) $node['status'] !== 1 || (int) $node['is_menu'] !== 1) {
                continue;
            }
            $item = [
                'id' => $node['id'],
                'title' => $node['title'],
                'path' => $node['path'],
                'component' => $node['component'],
                'icon' => $node['icon'],
                'permission' => $node['permission'],
                'sort' => $node['sort'],
            ];
            if (!empty($node['children'])) {
                $children = self::filterByPermissions($node['children'], $permissions, $isSuperAdmin);
                if (!empty($children)) {
                    $item['children'] = $children;
                }
            }
            $result[] = $item;
        }
        return $result;
    }
}
