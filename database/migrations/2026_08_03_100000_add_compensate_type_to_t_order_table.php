<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_order', function (Blueprint $table) {
            if (!Schema::hasColumn('t_order', 'compensate_type')) {
                $table->unsignedTinyInteger('compensate_type')->default(0)->comment('包赔类型 0=无 7=7天包赔 15=15天包赔')->after('compensate_fee');
            }
        });
    }

    public function down()
    {
        Schema::table('t_order', function (Blueprint $table) {
            if (Schema::hasColumn('t_order', 'compensate_type')) {
                $table->dropColumn('compensate_type');
            }
        });
    }
};
