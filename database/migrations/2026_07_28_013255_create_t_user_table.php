<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_user', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('用户ID');
            $table->string('phone', 11)->comment('手机号');
            $table->string('password', 255)->comment('密码（加密存储）');
            $table->string('pay_password', 255)->nullable()->comment('支付密码（加密存储）');
            $table->string('nickname', 20)->default('')->comment('昵称');
            $table->string('avatar', 500)->default('')->comment('头像URL');
            $table->string('real_name', 20)->nullable()->comment('真实姓名');
            $table->string('id_card', 500)->nullable()->comment('身份证号（AES加密存储）');
            $table->string('id_card_last4', 4)->nullable()->comment('身份证后4位');
            $table->boolean('is_real_name')->default(0)->comment('是否实名 0=否 1=是');
            $table->dateTime('real_name_time')->nullable()->comment('实名时间');
            $table->unsignedTinyInteger('role')->default(1)->comment('角色 1=买家 2=卖家 3=管理员');
            $table->integer('credit_score')->default(100)->comment('信用分');
            $table->unsignedTinyInteger('credit_level')->default(3)->comment('信用等级 1-5');
            $table->decimal('balance', 10, 2)->default(0)->comment('可用余额');
            $table->decimal('frozen_amount', 10, 2)->default(0)->comment('冻结金额');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=正常 2=冻结 3=封禁');
            $table->dateTime('last_login_time')->nullable()->comment('最后登录时间');
            $table->string('last_login_ip', 45)->nullable()->comment('最后登录IP');
            $table->unsignedTinyInteger('register_source')->default(1)->comment('注册来源 1=手机号 2=微信 3=QQ');
            $table->unsignedBigInteger('inviter_id')->nullable()->comment('邀请人ID');
            $table->boolean('is_delete')->default(0)->comment('软删除 0=否 1=是');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->unique('phone', 'uk_phone');
            $table->index('role', 'idx_role');
            $table->index('credit_score', 'idx_credit');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_user');
    }
};
