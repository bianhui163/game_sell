<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_credit_log', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('记录ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedInteger('rule_id')->comment('规则ID');
            $table->string('rule_name', 50)->comment('规则名称');
            $table->decimal('change_value', 5, 1)->comment('变动值');
            $table->integer('before_score')->comment('变动前分数');
            $table->integer('after_score')->comment('变动后分数');
            $table->string('biz_type', 30)->nullable()->comment('业务类型');
            $table->unsignedBigInteger('biz_id')->nullable()->comment('业务ID');
            $table->string('operator', 20)->default('system')->comment('操作人');
            $table->string('remark', 200)->nullable()->comment('备注');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->index('user_id', 'idx_user');
            $table->index('rule_id', 'idx_rule');
            $table->index('create_time', 'idx_create_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_credit_log');
    }
};
