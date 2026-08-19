<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsMinorToTUserTable extends Migration
{
    public function up()
    {
        Schema::table('t_user', function (Blueprint $table) {
            if (!Schema::hasColumn('t_user', 'is_minor')) {
                $table->tinyInteger('is_minor')->default(0)->after('is_real_name')->comment('是否未成年人');
            }
        });
    }

    public function down()
    {
        Schema::table('t_user', function (Blueprint $table) {
            if (Schema::hasColumn('t_user', 'is_minor')) {
                $table->dropColumn('is_minor');
            }
        });
    }
}
