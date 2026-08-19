<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPositiveRateToTUserTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_user', 'positive_rate')) {
            Schema::table('t_user', function (Blueprint $table) {
                $table->decimal('positive_rate', 5, 2)->default(100.00)->after('credit_level')->comment('好评率%');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_user', 'positive_rate')) {
            Schema::table('t_user', function (Blueprint $table) {
                $table->dropColumn('positive_rate');
            });
        }
    }
}
