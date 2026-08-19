<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('sys_config')) {
            return;
        }

        Schema::create('sys_config', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement();
            $table->string('key', 100)->comment('配置键');
            $table->text('value')->nullable()->comment('配置值');
            $table->string('group', 50)->default('site')->comment('配置组 site=站点 finance=费率 agreement=协议');
            $table->string('description', 200)->default('')->comment('配置说明');
            $table->dateTime('create_time')->useCurrent();
            $table->dateTime('update_time')->useCurrent();

            $table->unique('key', 'uk_key');
            $table->index('group', 'idx_group');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sys_config');
    }
};
