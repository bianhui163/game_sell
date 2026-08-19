<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('t_announcement')) {
            Schema::create('t_announcement', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('title', 100)->comment('公告标题');
                $table->text('content')->comment('公告内容');
                $table->string('type', 20)->default('notice')->comment('类型 notice=公告 activity=活动 maintenance=维护');
                $table->tinyInteger('status')->default(1)->comment('状态 0=禁用 1=启用');
                $table->tinyInteger('is_top')->default(0)->comment('是否置顶 0=否 1=是');
                $table->datetime('start_time')->nullable()->comment('开始展示时间');
                $table->datetime('end_time')->nullable()->comment('结束展示时间');
                $table->integer('view_count')->default(0)->comment('浏览次数');
                $table->integer('sort')->default(0)->comment('排序');
                $table->bigInteger('admin_id')->default(0)->comment('发布人ID');
                $table->datetime('create_time')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->datetime('update_time')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
                $table->index('status');
                $table->index('type');
                $table->index('sort');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('t_announcement');
    }
};
