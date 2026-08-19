<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('t_blacklist')) {
            return;
        }

        Schema::create('t_blacklist', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement();
            $table->unsignedTinyInteger('type')->comment('类型 1=用户 2=IP 3=设备 4=账号');
            $table->string('value', 200)->comment('黑名单值（用户ID/IP/设备指纹/账号ID）');
            $table->string('reason', 500)->default('')->comment('原因');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=生效 0=已解除');
            $table->dateTime('expire_time')->nullable()->comment('过期时间（null=永久）');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->dateTime('create_time')->useCurrent();
            $table->dateTime('update_time')->useCurrent();

            $table->index(['type', 'status'], 'idx_type_status');
            $table->index('value', 'idx_value');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_blacklist');
    }
};
