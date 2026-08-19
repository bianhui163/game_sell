<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_transaction', 'update_time')) {
            Schema::table('t_transaction', function (Blueprint $table) {
                $table->dateTime('update_time')->useCurrent()->after('create_time');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_transaction', 'update_time')) {
            Schema::table('t_transaction', function (Blueprint $table) {
                $table->dropColumn('update_time');
            });
        }
    }
};
