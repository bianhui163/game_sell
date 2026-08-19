<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('sys_admin_menu')) {
            Schema::create('sys_admin_menu', function (Blueprint $table) {
                $table->bigInteger('id', false, true)->autoIncrement()->comment('菜单ID');
                $table->unsignedBigInteger('parent_id')->default(0)->comment('父级ID 0=顶级');
                $table->string('title', 50)->comment('菜单标题');
                $table->string('path', 100)->default('')->comment('路由路径(相对/admin，如 dashboard)');
                $table->string('component', 100)->default('')->comment('组件路径(相对@/views/admin/，如 Dashboard；目录型留空)');
                $table->string('icon', 50)->default('')->comment('Element Plus 图标名称');
                $table->string('permission', 50)->default('')->comment('所需权限标识');
                $table->unsignedSmallInteger('sort')->default(0)->comment('排序(升序)');
                $table->unsignedTinyInteger('is_menu')->default(1)->comment('是否菜单 1=是 0=否');
                $table->unsignedTinyInteger('visible')->default(1)->comment('是否可见 1=是 0=隐藏');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
                $table->dateTime('create_time')->useCurrent()->comment('创建时间');
                $table->dateTime('update_time')->useCurrent()->comment('更新时间');

                $table->index('parent_id', 'idx_parent');
                $table->index('sort', 'idx_sort');
                $table->index('status', 'idx_status');
            });
        }

        if (DB::table('sys_admin_menu')->count() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $menus = [
            ['parent_id' => 0, 'title' => '工作台',    'path' => 'dashboard',    'component' => 'Dashboard',   'icon' => 'Odometer',          'permission' => 'dashboard.view', 'sort' => 1],
            ['parent_id' => 0, 'title' => '用户管理',   'path' => 'users',        'component' => 'Users',       'icon' => 'User',              'permission' => 'user.view',      'sort' => 10],
            ['parent_id' => 0, 'title' => '账号审核',   'path' => 'accounts',     'component' => 'Accounts',    'icon' => 'Box',               'permission' => 'account.view',   'sort' => 20],
            ['parent_id' => 0, 'title' => '验号管理',   'path' => 'inspect',      'component' => 'Inspect',     'icon' => 'Document',          'permission' => 'inspect.view',   'sort' => 30],
            ['parent_id' => 0, 'title' => '订单管理',   'path' => 'orders',       'component' => 'Orders',      'icon' => 'List',              'permission' => 'order.view',     'sort' => 40],
            ['parent_id' => 0, 'title' => '换绑管理',   'path' => 'bindings',     'component' => 'Bindings',    'icon' => 'Connection',        'permission' => 'order.view',     'sort' => 50],
            ['parent_id' => 0, 'title' => '申诉仲裁',   'path' => 'appeals',      'component' => 'Appeals',     'icon' => 'ChatLineRound',     'permission' => 'appeal.view',    'sort' => 60],
            ['parent_id' => 0, 'title' => '评价管理',   'path' => 'reviews',      'component' => 'Reviews',     'icon' => 'Star',              'permission' => 'review.view',    'sort' => 70],
            ['parent_id' => 0, 'title' => '财务管理',   'path' => 'finance',      'component' => 'Finance',     'icon' => 'Money',             'permission' => 'finance.view',   'sort' => 80],
            ['parent_id' => 0, 'title' => '风控中心',   'path' => 'risk-control', 'component' => 'RiskControl', 'icon' => 'WarnTriangleFilled','permission' => 'risk.view',      'sort' => 90],
            ['parent_id' => 0, 'title' => '游戏配置',   'path' => 'games',        'component' => 'Games',       'icon' => 'Grid',              'permission' => 'game.manage',    'sort' => 100],
            ['parent_id' => 0, 'title' => 'Banner管理', 'path' => 'banners',      'component' => 'Banners',     'icon' => 'Picture',           'permission' => 'banner.manage',  'sort' => 110],
            ['parent_id' => 0, 'title' => '客服工单',   'path' => 'tickets',      'component' => 'Tickets',     'icon' => 'Service',           'permission' => 'ticket.view',    'sort' => 120],
            ['parent_id' => 0,    'title' => '系统管理', 'path' => 'system',         'component' => '',         'icon' => 'Setting',           'permission' => '',                          'sort' => 200, 'is_menu' => 1],
            ['parent_id' => 14,   'title' => '管理员管理','path' => 'admins',        'component' => 'Admins',    'icon' => 'UserFilled',        'permission' => 'system.admin',               'sort' => 1],
            ['parent_id' => 14,   'title' => '角色权限', 'path' => 'roles',          'component' => 'Roles',     'icon' => 'Key',               'permission' => 'system.role',                'sort' => 2],
            ['parent_id' => 14,   'title' => '菜单管理', 'path' => 'menus',          'component' => 'Menus',     'icon' => 'Menu',              'permission' => 'system.menu',                'sort' => 3],
            ['parent_id' => 14,   'title' => '系统设置', 'path' => 'settings',       'component' => 'Settings',  'icon' => 'Tools',             'permission' => 'system.config',              'sort' => 4],
        ];

        foreach ($menus as $menu) {
            DB::table('sys_admin_menu')->insert(array_merge($menu, [
                'is_menu' => $menu['is_menu'] ?? 1,
                'visible' => 1,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]));
        }
    }

    public function down()
    {
        Schema::dropIfExists('sys_admin_menu');
    }
};
