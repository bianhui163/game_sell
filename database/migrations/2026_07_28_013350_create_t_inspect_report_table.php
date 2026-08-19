<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_inspect_report', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('报告ID');
            $table->unsignedBigInteger('order_id')->comment('订单ID');
            $table->unsignedBigInteger('account_id')->comment('账号ID');
            $table->unsignedInteger('inspector_id')->comment('验号员ID');
            $table->string('inspector_name', 20)->default('')->comment('验号员姓名');
            $table->unsignedTinyInteger('inspect_result')->comment('验号结果 1=通过 2=不符 3=异常');
            $table->json('inspect_details')->nullable()->comment('验号详情JSON');
            $table->json('diff_items')->nullable()->comment('差异项JSON');
            $table->json('security_assessment')->nullable()->comment('安全评估JSON');
            $table->text('summary')->nullable()->comment('验号结论');
            $table->string('suggestion', 500)->nullable()->comment('建议');
            $table->dateTime('start_time')->comment('开始时间');
            $table->dateTime('end_time')->comment('结束时间');
            $table->unsignedInteger('duration')->comment('耗时（分钟）');
            $table->json('images')->nullable()->comment('验号截图');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->unique('order_id', 'uk_order_id');
            $table->index('account_id', 'idx_account');
            $table->index('inspect_result', 'idx_result');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_inspect_report');
    }
};
