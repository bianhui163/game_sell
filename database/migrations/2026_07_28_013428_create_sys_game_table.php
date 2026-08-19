<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sys_game', function (Blueprint $table) {
            $table->unsignedInteger('id', false, true)->autoIncrement()->comment('游戏ID');
            $table->unsignedInteger('parent_id')->default(0)->comment('父级ID 0=一级');
            $table->string('name', 50)->comment('游戏名称');
            $table->string('icon', 500)->default('')->comment('游戏图标');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
            $table->json('required_fields')->nullable()->comment('必填字段配置');
            $table->json('price_range')->nullable()->comment('价格区间配置');
            $table->decimal('commission_rate', 5, 4)->default(0.0800)->comment('佣金比例');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('parent_id', 'idx_parent');
            $table->index('sort', 'idx_sort');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sys_game');
    }
};
