<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('t_favorite')) {
            return;
        }

        Schema::create('t_favorite', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('收藏ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedBigInteger('account_id')->comment('账号ID');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->unique(['user_id', 'account_id'], 'uk_user_account');
            $table->index('user_id', 'idx_user');
            $table->index('account_id', 'idx_account');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_favorite');
    }
};
