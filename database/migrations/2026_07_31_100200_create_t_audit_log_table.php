<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('t_audit_log')) {
            return;
        }

        Schema::create('t_audit_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->default(0)->comment('操作人ID');
            $table->string('username', 50)->default('')->comment('操作人姓名/昵称');
            $table->string('module', 50)->comment('功能模块 user/account/order/appeal/finance/config等');
            $table->string('action', 50)->comment('操作类型 create/update/delete/audit/approve/reject等');
            $table->string('target_type', 50)->nullable()->comment('操作对象类型');
            $table->bigInteger('target_id')->default(0)->comment('操作对象ID');
            $table->text('detail')->nullable()->comment('操作详情JSON');
            $table->string('ip', 45)->default('')->comment('操作IP');
            $table->string('user_agent', 255)->default('')->comment('User-Agent');
            $table->datetime('create_time')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->index('user_id');
            $table->index('module');
            $table->index('action');
            $table->index('create_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_audit_log');
    }
};
