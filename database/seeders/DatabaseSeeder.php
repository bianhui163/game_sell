<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->createSuperAdminRole();
        $this->createAdmin();
        $this->createGames();
        $this->createBanners();
        $this->createDemoUsers();
        $this->createDemoAccounts();
    }

    protected function createSuperAdminRole()
    {
        $exists = DB::table('t_admin_role')->where('slug', 'super_admin')->exists();
        if ($exists) {
            return;
        }

        DB::table('t_admin_role')->insert([
            'name' => '超级管理员',
            'slug' => 'super_admin',
            'description' => '拥有全部后台权限',
            'permissions' => json_encode([]),
            'status' => 1,
            'creator_id' => 0,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    protected function createAdmin()
    {
        $roleId = DB::table('t_admin_role')->where('slug', 'super_admin')->value('id');

        $admin = DB::table('t_user')->where('phone', '13800000000')->first();
        if ($admin) {
            if ($roleId && empty($admin->admin_role_id)) {
                DB::table('t_user')->where('id', $admin->id)->update([
                    'admin_role_id' => $roleId,
                    'update_time' => now(),
                ]);
            }
            return;
        }

        DB::table('t_user')->insert([
            'phone' => '13800000000',
            'password' => Hash::make('admin123'),
            'nickname' => '超级管理员',
            'avatar' => '',
            'is_real_name' => 1,
            'real_name' => '管',
            'id_card' => encrypt('000000000000000000'),
            'id_card_last4' => '0000',
            'real_name_time' => now(),
            'role' => 3,
            'admin_role_id' => $roleId,
            'credit_score' => 500,
            'credit_level' => 5,
            'balance' => 0,
            'frozen_amount' => 0,
            'status' => 1,
            'register_source' => 1,
            'is_delete' => 0,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    protected function createGames()
    {
        $games = [
            ['id' => 1, 'parent_id' => 0, 'name' => '英雄联盟', 'icon' => '', 'sort' => 1, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 2, 'parent_id' => 0, 'name' => '王者荣耀', 'icon' => '', 'sort' => 2, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 3, 'parent_id' => 0, 'name' => '和平精英', 'icon' => '', 'sort' => 3, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 4, 'parent_id' => 0, 'name' => '原神', 'icon' => '', 'sort' => 4, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 5, 'parent_id' => 0, 'name' => '穿越火线', 'icon' => '', 'sort' => 5, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 6, 'parent_id' => 0, 'name' => 'CS2', 'icon' => '', 'sort' => 6, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 7, 'parent_id' => 0, 'name' => 'Steam账号', 'icon' => '', 'sort' => 7, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 8, 'parent_id' => 0, 'name' => '永劫无间', 'icon' => '', 'sort' => 8, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 9, 'parent_id' => 0, 'name' => 'DNF', 'icon' => '', 'sort' => 9, 'status' => 1, 'commission_rate' => 0.0800],
            ['id' => 10, 'parent_id' => 0, 'name' => '其他游戏', 'icon' => '', 'sort' => 99, 'status' => 1, 'commission_rate' => 0.0800],
        ];

        foreach ($games as $game) {
            DB::table('sys_game')->insertOrIgnore($game + [
                'required_fields' => null,
                'price_range' => null,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    protected function createBanners()
    {
        $banners = [
            [
                'title' => '新人专享',
                'image' => 'https://example.com/banner1.jpg',
                'link_type' => 'page',
                'link_value' => '/new-user',
                'sort' => 1,
                'position' => 'home',
                'status' => 1,
                'start_time' => null,
                'end_time' => null,
                'create_time' => now(),
                'update_time' => now(),
            ],
            [
                'title' => '官方验号保障',
                'image' => 'https://example.com/banner2.jpg',
                'link_type' => 'page',
                'link_value' => '/inspect',
                'sort' => 2,
                'position' => 'home',
                'status' => 1,
                'start_time' => null,
                'end_time' => null,
                'create_time' => now(),
                'update_time' => now(),
            ],
        ];

        foreach ($banners as $banner) {
            DB::table('sys_banner')->insertOrIgnore($banner);
        }
    }

    protected function createDemoUsers()
    {
        DB::table('t_user')->insertOrIgnore([
            [
                'phone' => '13600000001',
                'password' => Hash::make('demo123456'),
                'nickname' => '王者卖家',
                'avatar' => '',
                'is_real_name' => 1,
                'real_name' => '李',
                'id_card' => encrypt('110101199003071234'),
                'id_card_last4' => '1234',
                'real_name_time' => now(),
                'role' => 2,
                'credit_score' => 120,
                'credit_level' => 4,
                'balance' => 500,
                'frozen_amount' => 0,
                'status' => 1,
                'register_source' => 1,
                'is_delete' => 0,
                'create_time' => now(),
                'update_time' => now(),
            ],
            [
                'phone' => '13600000002',
                'password' => Hash::make('demo123456'),
                'nickname' => '荣耀买家',
                'avatar' => '',
                'is_real_name' => 1,
                'real_name' => '王',
                'id_card' => encrypt('110101199505151234'),
                'id_card_last4' => '1234',
                'real_name_time' => now(),
                'role' => 1,
                'credit_score' => 100,
                'credit_level' => 3,
                'balance' => 2000,
                'frozen_amount' => 0,
                'status' => 1,
                'register_source' => 1,
                'is_delete' => 0,
                'create_time' => now(),
                'update_time' => now(),
            ],
        ]);
    }

    protected function createDemoAccounts()
    {
        $sellerId = DB::table('t_user')->where('phone', '13600000001')->value('id');
        if (!$sellerId) return;

        $accounts = [
            [
                'seller_id' => $sellerId,
                'game_id' => 1,
                'game_name' => '英雄联盟',
                'server_name' => '电信一区',
                'role_name' => '峡谷之光',
                'password' => encrypt('demo_pass_lol'),
                'rank' => '钻石IV',
                'level' => 30,
                'description' => '英雄120个，皮肤360个，包含至臻×5，限定×12。符文全满，天赋全解锁。',
                'price' => 288.00,
                'origin_price' => 350.00,
                'cover_image' => 'https://example.com/lol_cover.jpg',
                'images' => json_encode(['https://example.com/lol1.jpg', 'https://example.com/lol2.jpg']),
                'bind_phone' => 1,
                'bind_email' => 1,
                'bind_real_name' => 1,
                'can_bind_desc' => '支持协助更换绑定手机/邮箱',
                'sale_status' => 2,
                'audit_status' => 1,
                'sales_count' => 23,
                'view_count' => 1520,
                'is_top' => 1,
                'top_expire_time' => now()->addDays(7),
                'inspect_status' => 1,
                'is_delete' => 0,
                'create_time' => now()->subDays(3),
                'update_time' => now(),
            ],
            [
                'seller_id' => $sellerId,
                'game_id' => 2,
                'game_name' => '王者荣耀',
                'server_name' => '安卓手Q区',
                'role_name' => '打野狂魔',
                'password' => encrypt('demo_pass_wzry'),
                'rank' => '最强王者',
                'level' => 30,
                'description' => '国服50星，全英雄满级，100+皮肤，赛季限定齐全。',
                'price' => 588.00,
                'origin_price' => 700.00,
                'cover_image' => 'https://example.com/wzry_cover.jpg',
                'images' => json_encode(['https://example.com/wzry1.jpg']),
                'bind_phone' => 1,
                'bind_email' => 0,
                'bind_real_name' => 1,
                'can_bind_desc' => '可换绑手机，邮箱未绑定',
                'sale_status' => 2,
                'audit_status' => 1,
                'sales_count' => 8,
                'view_count' => 430,
                'is_top' => 0,
                'inspect_status' => 0,
                'is_delete' => 0,
                'create_time' => now()->subDays(1),
                'update_time' => now(),
            ],
            [
                'seller_id' => $sellerId,
                'game_id' => 4,
                'game_name' => '原神',
                'server_name' => '天空岛',
                'role_name' => '旅行者',
                'password' => encrypt('demo_pass_ys'),
                'rank' => '冒险等级60',
                'level' => 60,
                'description' => '满命甘雨、满命胡桃、专武多把，角色池深度账号。',
                'price' => 1288.00,
                'origin_price' => 1500.00,
                'cover_image' => 'https://example.com/ys_cover.jpg',
                'images' => json_encode([]),
                'bind_phone' => 1,
                'bind_email' => 1,
                'bind_real_name' => 0,
                'can_bind_desc' => '未实名，可直接换绑',
                'sale_status' => 2,
                'audit_status' => 1,
                'sales_count' => 2,
                'view_count' => 890,
                'is_top' => 0,
                'inspect_status' => 1,
                'is_delete' => 0,
                'create_time' => now()->subHours(12),
                'update_time' => now(),
            ],
        ];

        foreach ($accounts as $acc) {
            DB::table('t_account')->insertOrIgnore($acc);
        }
    }
}