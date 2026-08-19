<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_transaction', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('流水ID');
            $table->unsignedBigInteger('order_id')->nullable()->comment('订单ID');
            $table->string('order_no', 32)->nullable()->comment('订单号');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedTinyInteger('type')->comment('交易类型 1=支付 2=退款 3=佣金 4=结算 5=提现 6=充值 7=包赔');
            $table->unsignedTinyInteger('direction')->comment('交易方向 1=收入 2=支出');
            $table->decimal('amount', 10, 2)->comment('交易金额');
            $table->decimal('balance_before', 10, 2)->comment('交易前余额');
            $table->decimal('balance_after', 10, 2)->comment('交易后余额');
            $table->unsignedTinyInteger('channel')->nullable()->comment('支付渠道 1=微信 2=支付宝 3=余额 4=银行卡');
            $table->string('channel_order_no', 64)->nullable()->comment('第三方订单号');
            $table->decimal('fee', 10, 2)->default(0)->comment('手续费');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=成功 2=失败 3=处理中');
            $table->string('remark', 200)->nullable()->comment('备注');
            $table->string('operator', 20)->default('system')->comment('操作人');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('order_id', 'idx_order');
            $table->index('user_id', 'idx_user');
            $table->index('type', 'idx_type');
            $table->index('create_time', 'idx_create_time');
            $table->index(['user_id', 'type', 'create_time'], 'idx_user_type_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_transaction');
    }
};
