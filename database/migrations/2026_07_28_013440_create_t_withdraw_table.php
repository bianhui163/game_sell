<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_withdraw', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('提现ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->decimal('amount', 10, 2)->comment('提现金额');
            $table->decimal('fee', 10, 2)->default(0)->comment('手续费');
            $table->decimal('actual_amount', 10, 2)->comment('实际到账金额');
            $table->unsignedTinyInteger('channel')->comment('提现渠道 1=微信 2=支付宝 3=银行卡');
            $table->string('account', 100)->comment('收款账号');
            $table->string('account_name', 50)->nullable()->comment('收款人姓名');
            $table->string('bank_name', 50)->nullable()->comment('开户行');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态 0=待审 1=通过 2=驳回 3=已到账');
            $table->unsignedInteger('reviewer_id')->nullable()->comment('审核人ID');
            $table->dateTime('review_time')->nullable()->comment('审核时间');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->dateTime('arrival_time')->nullable()->comment('到账时间');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('user_id', 'idx_user');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_withdraw');
    }
};
