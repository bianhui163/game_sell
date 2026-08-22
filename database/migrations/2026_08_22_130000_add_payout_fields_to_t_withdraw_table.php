<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_withdraw', function (Blueprint $table) {
            if (!Schema::hasColumn('t_withdraw', 'payout_no')) {
                $table->string('payout_no', 64)->nullable()->after('arrival_time')->comment('打款流水号');
            }
            if (!Schema::hasColumn('t_withdraw', 'payout_status')) {
                $table->unsignedTinyInteger('payout_status')->default(0)->after('payout_no')->comment('0无 1处理中 2成功 3失败');
            }
            if (!Schema::hasColumn('t_withdraw', 'payout_message')) {
                $table->string('payout_message', 500)->nullable()->after('payout_status')->comment('打款结果说明');
            }
            if (!Schema::hasColumn('t_withdraw', 'payout_time')) {
                $table->dateTime('payout_time')->nullable()->after('payout_message')->comment('打款时间');
            }
        });
    }

    public function down()
    {
        Schema::table('t_withdraw', function (Blueprint $table) {
            foreach (['payout_no', 'payout_status', 'payout_message', 'payout_time'] as $col) {
                if (Schema::hasColumn('t_withdraw', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
