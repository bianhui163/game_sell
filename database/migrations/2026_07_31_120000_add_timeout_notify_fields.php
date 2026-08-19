<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_order', function (Blueprint $table) {
            if (!Schema::hasColumn('t_order', 'inspect_timeout_notified')) {
                $table->tinyInteger('inspect_timeout_notified')->default(0)->comment('验号超时已通知')->after('refund_evidence');
            }
            if (!Schema::hasColumn('t_order', 'bind_timeout_notified')) {
                $table->tinyInteger('bind_timeout_notified')->default(0)->comment('换绑超时已通知')->after('inspect_timeout_notified');
            }
            if (!Schema::hasColumn('t_order', 'confirm_timeout_notified')) {
                $table->tinyInteger('confirm_timeout_notified')->default(0)->comment('确认收货超时已通知')->after('bind_timeout_notified');
            }
            if (!Schema::hasColumn('t_order', 'auto_refunded')) {
                $table->tinyInteger('auto_refunded')->default(0)->comment('是否自动退款')->after('confirm_timeout_notified');
            }
        });

        if (!Schema::hasColumn('t_appeal', 'timeout_notified')) {
            Schema::table('t_appeal', function (Blueprint $table) {
                $table->tinyInteger('timeout_notified')->default(0)->comment('超时已通知')->after('status');
            });
        }
    }

    public function down()
    {
        Schema::table('t_order', function (Blueprint $table) {
            $columns = array_filter(
                ['inspect_timeout_notified', 'bind_timeout_notified', 'confirm_timeout_notified', 'auto_refunded'],
                fn (string $column) => Schema::hasColumn('t_order', $column)
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        if (Schema::hasColumn('t_appeal', 'timeout_notified')) {
            Schema::table('t_appeal', function (Blueprint $table) {
                $table->dropColumn('timeout_notified');
            });
        }
    }
};
