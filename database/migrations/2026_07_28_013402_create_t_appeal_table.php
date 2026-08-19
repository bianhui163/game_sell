<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_appeal', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('申诉ID');
            $table->unsignedBigInteger('order_id')->comment('订单ID');
            $table->string('order_no', 32)->comment('订单号');
            $table->unsignedBigInteger('user_id')->comment('申诉人ID');
            $table->unsignedTinyInteger('user_type')->comment('申诉人类型 1=买家 2=卖家');
            $table->unsignedBigInteger('defendant_id')->comment('被申诉人ID');
            $table->unsignedTinyInteger('appeal_type')->comment('申诉类型 1=描述不符 2=账号找回 3=卖家欺诈 4=换绑失败 5=其他');
            $table->string('reason', 500)->comment('申诉原因');
            $table->json('evidence')->nullable()->comment('举证材料');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态 0=待处理 1=处理中 2=已裁决 3=已撤销');
            $table->unsignedInteger('handler_id')->nullable()->comment('处理人ID');
            $table->string('handler_name', 20)->nullable()->comment('处理人姓名');
            $table->unsignedTinyInteger('verdict')->nullable()->comment('裁决结果 1=全额退款 2=部分退款 3=驳回 4=保证金扣除');
            $table->decimal('verdict_amount', 10, 2)->default(0)->comment('裁决金额');
            $table->string('verdict_detail', 500)->nullable()->comment('裁决说明');
            $table->dateTime('verdict_time')->nullable()->comment('裁决时间');
            $table->unsignedInteger('reply_count')->default(0)->comment('补充材料次数');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('order_id', 'idx_order');
            $table->index('user_id', 'idx_user');
            $table->index('status', 'idx_status');
            $table->index(['order_id', 'status'], 'idx_order_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_appeal');
    }
};
