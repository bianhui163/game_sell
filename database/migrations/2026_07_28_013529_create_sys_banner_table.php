<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sys_banner', function (Blueprint $table) {
            $table->unsignedInteger('id', false, true)->autoIncrement()->comment('Banner ID');
            $table->string('title', 50)->comment('标题');
            $table->string('image', 500)->comment('图片URL');
            $table->string('link_type', 30)->nullable()->comment('跳转类型');
            $table->string('link_value', 200)->nullable()->comment('跳转值');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->string('position', 20)->default('home')->comment('展示位置');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
            $table->dateTime('start_time')->nullable()->comment('开始展示时间');
            $table->dateTime('end_time')->nullable()->comment('结束展示时间');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('status', 'idx_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sys_banner');
    }
};
