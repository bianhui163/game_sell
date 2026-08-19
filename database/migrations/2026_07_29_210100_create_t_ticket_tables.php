<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('t_ticket')) {
            Schema::create('t_ticket', function (Blueprint $table) {
                $table->bigInteger('id', false, true)->autoIncrement();
                $table->string('ticket_no', 32)->comment('工单号');
                $table->unsignedBigInteger('user_id')->comment('提交用户ID');
                $table->string('title', 100)->comment('工单标题');
                $table->text('content')->comment('工单内容');
                $table->unsignedTinyInteger('type')->default(1)->comment('类型 1=咨询 2=投诉 3=建议 4=故障 5=其他');
                $table->unsignedTinyInteger('priority')->default(1)->comment('优先级 1=低 2=中 3=高 4=紧急');
                $table->unsignedTinyInteger('status')->default(0)->comment('状态 0=待处理 1=处理中 2=已关闭 3=已解决');
                $table->unsignedBigInteger('handler_id')->nullable()->comment('处理人ID');
                $table->dateTime('handle_time')->nullable()->comment('首次处理时间');
                $table->dateTime('close_time')->nullable()->comment('关闭时间');
                $table->string('close_remark', 500)->nullable()->comment('关闭说明');
                $table->dateTime('create_time')->useCurrent();
                $table->dateTime('update_time')->useCurrent();

                $table->unique('ticket_no', 'uk_ticket_no');
                $table->index('user_id', 'idx_user');
                $table->index('status', 'idx_status');
                $table->index('create_time', 'idx_create_time');
            });
        }

        if (!Schema::hasTable('t_ticket_reply')) {
            Schema::create('t_ticket_reply', function (Blueprint $table) {
                $table->bigInteger('id', false, true)->autoIncrement();
                $table->unsignedBigInteger('ticket_id')->comment('工单ID');
                $table->unsignedBigInteger('user_id')->comment('回复人ID');
                $table->text('content')->comment('回复内容');
                $table->unsignedTinyInteger('is_admin')->default(0)->comment('是否管理员回复 0=否 1=是');
                $table->dateTime('create_time')->useCurrent();

                $table->index('ticket_id', 'idx_ticket');
                $table->index('create_time', 'idx_create_time');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('t_ticket_reply');
        Schema::dropIfExists('t_ticket');
    }
};
