<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('t_user_coupon')) {
            return;
        }

        try {
            Schema::table('t_user_coupon', function (Blueprint $table) {
                $table->unique(['user_id', 'coupon_id'], 'uk_user_coupon');
            });
        } catch (\Throwable $e) {
            // 索引已存在则忽略
        }
    }

    public function down()
    {
        if (!Schema::hasTable('t_user_coupon')) {
            return;
        }

        try {
            Schema::table('t_user_coupon', function (Blueprint $table) {
                $table->dropUnique('uk_user_coupon');
            });
        } catch (\Throwable $e) {
            // 索引不存在则忽略
        }
    }
};
