<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_review', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('评价ID');
            $table->unsignedBigInteger('order_id')->comment('订单ID');
            $table->string('order_no', 32)->comment('订单号');
            $table->unsignedBigInteger('account_id')->comment('账号ID');
            $table->unsignedBigInteger('reviewer_id')->comment('评价人ID');
            $table->unsignedBigInteger('reviewee_id')->comment('被评价人ID');
            $table->unsignedTinyInteger('score')->comment('总评分 1-5');
            $table->json('item_score')->nullable()->comment('分项评分JSON');
            $table->string('content', 500)->nullable()->comment('评价内容');
            $table->json('images')->nullable()->comment('评价图片');
            $table->string('reply', 500)->nullable()->comment('卖家回复');
            $table->dateTime('reply_time')->nullable()->comment('回复时间');
            $table->string('append_content', 500)->nullable()->comment('追评内容');
            $table->dateTime('append_time')->nullable()->comment('追评时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=正常 0=删除');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->unique('order_id', 'uk_order');
            $table->index('account_id', 'idx_account');
            $table->index('reviewee_id', 'idx_reviewee');
            $table->index('score', 'idx_score');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_review');
    }
};
