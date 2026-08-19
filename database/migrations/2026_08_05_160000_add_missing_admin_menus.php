<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddMissingAdminMenus extends Migration
{
    public function up()
    {
        if (!DB::getSchemaBuilder()->hasTable('sys_admin_menu')) {
            return;
        }

        $now = now();
        $systemId = DB::table('sys_admin_menu')->where('path', 'system')->where('parent_id', 0)->value('id');

        $topMenus = [
            ['title' => '公告管理', 'path' => 'announcements', 'component' => 'Announcements', 'icon' => 'Bell', 'permission' => 'announcement.manage', 'sort' => 115],
            ['title' => '优惠券', 'path' => 'coupons', 'component' => 'Coupons', 'icon' => 'Ticket', 'permission' => 'coupon.manage', 'sort' => 118],
        ];

        foreach ($topMenus as $menu) {
            $exists = DB::table('sys_admin_menu')->where('path', $menu['path'])->where('parent_id', 0)->exists();
            if ($exists) {
                continue;
            }
            DB::table('sys_admin_menu')->insert([
                'parent_id' => 0,
                'title' => $menu['title'],
                'path' => $menu['path'],
                'component' => $menu['component'],
                'icon' => $menu['icon'],
                'permission' => $menu['permission'],
                'sort' => $menu['sort'],
                'is_menu' => 1,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }

        if (!$systemId) {
            return;
        }

        $subMenus = [
            ['title' => '操作日志', 'path' => 'audit-logs', 'component' => 'AuditLogs', 'icon' => 'Document', 'permission' => 'system.audit', 'sort' => 5],
            ['title' => '敏感词', 'path' => 'sensitive-words', 'component' => 'SensitiveWords', 'icon' => 'Warning', 'permission' => 'system.sensitive', 'sort' => 6],
            ['title' => '代码生成', 'path' => 'generate', 'component' => 'Generate', 'icon' => 'Cpu', 'permission' => 'system.generate', 'sort' => 7],
        ];

        foreach ($subMenus as $menu) {
            $exists = DB::table('sys_admin_menu')
                ->where('path', $menu['path'])
                ->where('parent_id', $systemId)
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('sys_admin_menu')->insert([
                'parent_id' => $systemId,
                'title' => $menu['title'],
                'path' => $menu['path'],
                'component' => $menu['component'],
                'icon' => $menu['icon'],
                'permission' => $menu['permission'],
                'sort' => $menu['sort'],
                'is_menu' => 1,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
    }

    public function down()
    {
        DB::table('sys_admin_menu')->whereIn('path', [
            'announcements', 'coupons', 'audit-logs', 'sensitive-words', 'generate',
        ])->delete();
    }
}
