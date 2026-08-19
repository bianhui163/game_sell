<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_order', 'bind_time')) {
            Schema::table('t_order', function (Blueprint $table) {
                $table->dateTime('bind_time')->nullable()->comment('换绑完成时间')->after('inspect_time');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_order', 'bind_time')) {
            Schema::table('t_order', function (Blueprint $table) {
                $table->dropColumn('bind_time');
            });
        }
    }
};
