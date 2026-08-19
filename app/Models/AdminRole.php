<?php

namespace App\Models;

class AdminRole extends BaseModel
{
    protected $table = 't_admin_role';

    protected $fillable = [
        'name', 'slug', 'description', 'permissions', 'status', 'creator_id',
    ];

    protected $casts = [
        'permissions' => 'array',
        'status' => 'integer',
    ];

    // 超级管理员标识，不可删除
    const SUPER_ADMIN_SLUG = 'super_admin';

    /**
     * 权限定义（分组）
     */
    public static function getPermissionDefinitions(): array
    {
        return [
            'dashboard' => [
                'name' => '工作台',
                'items' => [
                    'dashboard.view' => '查看工作台',
                ],
            ],
            'user' => [
                'name' => '用户管理',
                'items' => [
                    'user.view' => '查看用户列表',
                    'user.status' => '修改用户状态',
                    'user.credit' => '调整信用分',
                    'user.role' => '修改用户角色',
                ],
            ],
            'account' => [
                'name' => '账号管理',
                'items' => [
                    'account.view' => '查看账号列表',
                    'account.audit' => '账号审核',
                ],
            ],
            'inspect' => [
                'name' => '验号管理',
                'items' => [
                    'inspect.view' => '查看验号列表',
                    'inspect.create' => '创建验号报告',
                ],
            ],
            'order' => [
                'name' => '订单管理',
                'items' => [
                    'order.view' => '查看订单',
                    'order.operate' => '订单操作',
                ],
            ],
            'appeal' => [
                'name' => '申诉管理',
                'items' => [
                    'appeal.view' => '查看申诉',
                    'appeal.handle' => '处理申诉',
                ],
            ],
            'finance' => [
                'name' => '财务管理',
                'items' => [
                    'finance.view' => '查看财务',
                    'finance.withdraw' => '审核提现',
                ],
            ],
            'config' => [
                'name' => '配置管理',
                'items' => [
                    'game.manage' => '游戏配置',
                    'banner.manage' => 'Banner管理',
                    'announcement.manage' => '公告管理',
                    'coupon.manage' => '优惠券管理',
                ],
            ],
            'review' => [
                'name' => '评价管理',
                'items' => [
                    'review.view' => '查看评价列表',
                    'review.manage' => '管理评价（删除/回复）',
                ],
            ],
            'risk' => [
                'name' => '风控中心',
                'items' => [
                    'risk.view' => '查看风控数据',
                    'risk.manage' => '管理黑名单',
                ],
            ],
            'ticket' => [
                'name' => '客服工单',
                'items' => [
                    'ticket.view' => '查看工单列表',
                    'ticket.handle' => '处理工单',
                ],
            ],
            'system' => [
                'name' => '系统管理',
                'items' => [
                    'system.admin' => '管理员管理',
                    'system.role' => '角色权限管理',
                    'system.menu' => '菜单管理',
                    'system.config' => '系统设置',
                    'system.audit' => '操作日志',
                    'system.sensitive' => '敏感词管理',
                    'system.generate' => '代码生成',
                ],
            ],
        ];
    }

    /**
     * 获取所有权限标识的扁平数组
     */
    public static function getAllPermissionSlugs(): array
    {
        $slugs = [];
        foreach (self::getPermissionDefinitions() as $group) {
            foreach ($group['items'] as $key => $label) {
                $slugs[] = $key;
            }
        }
        return $slugs;
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPER_ADMIN_SLUG;
    }
}
