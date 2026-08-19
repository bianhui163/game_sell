<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_order', function (Blueprint $table) {
            if (!Schema::hasColumn('t_order', 'refund_status')) {
                $table->tinyInteger('refund_status')->default(null)->nullable()->comment('退款状态 null=无 0=待卖家处理 1=已同意 2=已拒绝')->after('remark');
            }
            if (!Schema::hasColumn('t_order', 'refund_reason')) {
                $table->string('refund_reason', 500)->nullable()->comment('退款原因')->after('refund_status');
            }
            if (!Schema::hasColumn('t_order', 'refund_reject_reason')) {
                $table->string('refund_reject_reason', 500)->nullable()->comment('拒绝退款原因')->after('refund_reason');
            }
        });
    }

    public function down()
    {
        Schema::table('t_order', function (Blueprint $table) {
            $columns = array_filter(
                ['refund_status', 'refund_reason', 'refund_reject_reason'],
                fn (string $column) => Schema::hasColumn('t_order', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
