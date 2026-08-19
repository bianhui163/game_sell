<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_message', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('消息ID');
            $table->unsignedBigInteger('user_id')->comment('接收人ID');
            $table->unsignedTinyInteger('user_type')->comment('接收人类型 1=买家 2=卖家 3=管理员');
            $table->string('title', 100)->comment('消息标题');
            $table->string('content', 1000)->comment('消息内容');
            $table->unsignedTinyInteger('type')->comment('消息类型 1=系统 2=订单 3=申诉 4=营销');
            $table->string('link_type', 30)->nullable()->comment('跳转类型');
            $table->string('link_value', 100)->nullable()->comment('跳转值');
            $table->boolean('is_read')->default(0)->comment('是否已读 0=否 1=是');
            $table->dateTime('read_time')->nullable()->comment('已读时间');
            $table->boolean('sms_sent')->default(0)->comment('短信是否已发 0=否 1=是');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->index('user_id', 'idx_user_id');
            $table->index('type', 'idx_type');
            $table->index('is_read', 'idx_is_read');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_message');
    }
};
