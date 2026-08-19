<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_order', 'refund_evidence')) {
            Schema::table('t_order', function (Blueprint $table) {
                $table->text('refund_evidence')->nullable()->comment('退款举证图片JSON')->after('refund_reject_reason');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_order', 'refund_evidence')) {
            Schema::table('t_order', function (Blueprint $table) {
                $table->dropColumn('refund_evidence');
            });
        }
    }
};
