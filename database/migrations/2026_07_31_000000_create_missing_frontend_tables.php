<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMissingFrontendTables extends Migration
{
    public function up()
    {
        // 优惠券表
        if (!Schema::hasTable('t_coupon')) {
            Schema::create('t_coupon', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64)->comment('券名称');
                $table->tinyInteger('type')->default(1)->comment('1满减 2折扣 3现金');
                $table->decimal('value', 10, 2)->default(0)->comment('面额/折扣值');
                $table->decimal('min_amount', 10, 2)->default(0)->comment('最低使用金额');
                $table->tinyInteger('scope')->default(1)->comment('1全场 2指定游戏');
                $table->unsignedBigInteger('game_id')->nullable()->comment('适用游戏ID');
                $table->integer('total')->default(0)->comment('发放总量');
                $table->integer('received')->default(0)->comment('已领取数量');
                $table->dateTime('start_time')->nullable()->comment('生效时间');
                $table->dateTime('end_time')->nullable()->comment('失效时间');
                $table->tinyInteger('status')->default(1)->comment('1启用 0禁用');
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
            });
        }

        // 用户优惠券表
        if (!Schema::hasTable('t_user_coupon')) {
            Schema::create('t_user_coupon', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('coupon_id');
                $table->string('status', 20)->default('available')->comment('available/used/expired');
                $table->dateTime('use_time')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('user_id');
                $table->index('coupon_id');
            });
        }

        // 聊天会话表
        if (!Schema::hasTable('t_chat_session')) {
            Schema::create('t_chat_session', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('buyer_id');
                $table->unsignedBigInteger('seller_id');
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('last_message', 255)->nullable()->comment('最后一条消息');
                $table->dateTime('last_time')->nullable()->comment('最后消息时间');
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('buyer_id');
                $table->index('seller_id');
            });
        }

        // 聊天消息表
        if (!Schema::hasTable('t_chat_message')) {
            Schema::create('t_chat_message', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id');
                $table->unsignedBigInteger('sender_id');
                $table->text('content')->nullable();
                $table->string('type', 20)->default('text')->comment('text/image');
                $table->tinyInteger('is_read')->default(0);
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('session_id');
            });
        }

        // 登录设备表
        if (!Schema::hasTable('t_login_device')) {
            Schema::create('t_login_device', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('device_name', 128)->nullable()->comment('设备名称');
                $table->string('ip', 45)->nullable();
                $table->dateTime('last_login_time')->nullable();
                $table->tinyInteger('is_current')->default(0);
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('user_id');
            });
        }

        // 登录日志表
        if (!Schema::hasTable('t_login_log')) {
            Schema::create('t_login_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('ip', 45)->nullable();
                $table->string('device', 128)->nullable();
                $table->string('location', 128)->nullable();
                $table->string('status', 20)->default('success')->comment('success/failed');
                $table->dateTime('login_time')->nullable();
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('user_id');
            });
        }

        // 换绑信息表
        if (!Schema::hasTable('t_bind_transfer')) {
            Schema::create('t_bind_transfer', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->string('current_phone', 20)->nullable()->comment('当前绑定手机号');
                $table->string('current_email', 64)->nullable()->comment('当前绑定邮箱');
                $table->tinyInteger('bind_method')->default(1)->comment('1手机号 2邮箱 3官方客服');
                $table->text('bind_guide')->nullable()->comment('换绑操作说明');
                $table->string('verify_code', 64)->nullable()->comment('验证码/密码');
                $table->text('notice')->nullable()->comment('注意事项');
                $table->tinyInteger('seller_confirmed')->default(0);
                $table->tinyInteger('buyer_confirmed')->default(0);
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
                $table->index('order_id');
            });
        }

        // 用户安全设置表
        if (!Schema::hasTable('t_user_security_setting')) {
            Schema::create('t_user_security_setting', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->tinyInteger('device_lock')->default(0)->comment('登录设备锁');
                $table->tinyInteger('remote_alert')->default(0)->comment('异地登录提醒');
                $table->dateTime('create_time')->nullable();
                $table->dateTime('update_time')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('t_user_security_setting');
        Schema::dropIfExists('t_bind_transfer');
        Schema::dropIfExists('t_login_log');
        Schema::dropIfExists('t_login_device');
        Schema::dropIfExists('t_chat_message');
        Schema::dropIfExists('t_chat_session');
        Schema::dropIfExists('t_user_coupon');
        Schema::dropIfExists('t_coupon');
    }
}
