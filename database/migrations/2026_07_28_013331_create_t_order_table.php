<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_order', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('订单ID');
            $table->string('order_no', 32)->comment('订单号');
            $table->unsignedBigInteger('buyer_id')->comment('买家ID');
            $table->unsignedBigInteger('seller_id')->comment('卖家ID');
            $table->unsignedBigInteger('account_id')->comment('账号ID');
            $table->json('account_snapshot')->nullable()->comment('下单时账号快照');
            $table->decimal('order_amount', 10, 2)->comment('订单金额');
            $table->decimal('service_fee', 10, 2)->default(0)->comment('平台佣金');
            $table->decimal('inspect_fee', 10, 2)->default(0)->comment('验号费');
            $table->decimal('compensate_fee', 10, 2)->default(0)->comment('包赔费');
            $table->decimal('pay_amount', 10, 2)->comment('实付金额');
            $table->unsignedTinyInteger('pay_channel')->comment('支付渠道 1=微信 2=支付宝 3=余额');
            $table->unsignedTinyInteger('pay_status')->default(0)->comment('支付状态 0=未付 1=已付 2=已退');
            $table->dateTime('pay_time')->nullable()->comment('支付时间');
            $table->string('pay_order_no', 64)->nullable()->comment('第三方支付订单号');
            $table->unsignedTinyInteger('status')->default(0)->comment('订单状态 0=待付 10=待验 15=验过 16=验不符 20=待换 30=待收货 40=已完成 50=申诉 60=已退 70=已取消');
            $table->unsignedTinyInteger('inspect_status')->default(0)->comment('验号状态 0=待验 1=通过 2=不符');
            $table->unsignedInteger('inspector_id')->nullable()->comment('验号员ID');
            $table->dateTime('inspect_time')->nullable()->comment('验号时间');
            $table->unsignedBigInteger('inspect_report_id')->nullable()->comment('验号报告ID');
            $table->unsignedTinyInteger('bind_status')->default(0)->comment('换绑状态 0=待换 1=进行中 2=完成 3=失败');
            $table->dateTime('confirm_time')->nullable()->comment('确认收货时间');
            $table->dateTime('complete_time')->nullable()->comment('交易完成时间');
            $table->dateTime('cancel_time')->nullable()->comment('取消时间');
            $table->string('cancel_reason', 200)->nullable()->comment('取消原因');
            $table->dateTime('expire_time')->comment('订单过期时间');
            $table->decimal('commission_rate', 5, 4)->default(0.0800)->comment('佣金比例');
            $table->decimal('seller_income', 10, 2)->default(0)->comment('卖家实际收入');
            $table->decimal('platform_income', 10, 2)->default(0)->comment('平台实际收入');
            $table->unsignedInteger('handler_id')->nullable()->comment('当前处理人ID');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->boolean('is_delete')->default(0)->comment('软删除 0=否 1=是');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->unique('order_no', 'uk_order_no');
            $table->index('buyer_id', 'idx_buyer');
            $table->index('seller_id', 'idx_seller');
            $table->index('account_id', 'idx_account');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
            $table->index(['status', 'create_time'], 'idx_status_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_order');
    }
};
