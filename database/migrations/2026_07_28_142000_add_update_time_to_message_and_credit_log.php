<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_message', 'update_time')) {
            Schema::table('t_message', function (Blueprint $table) {
                $table->dateTime('update_time')->useCurrent()->comment('更新时间')->after('create_time');
            });
        }

        if (!Schema::hasColumn('t_credit_log', 'update_time')) {
            Schema::table('t_credit_log', function (Blueprint $table) {
                $table->dateTime('update_time')->useCurrent()->comment('更新时间')->after('create_time');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_message', 'update_time')) {
            Schema::table('t_message', function (Blueprint $table) {
                $table->dropColumn('update_time');
            });
        }

        if (Schema::hasColumn('t_credit_log', 'update_time')) {
            Schema::table('t_credit_log', function (Blueprint $table) {
                $table->dropColumn('update_time');
            });
        }
    }
};
