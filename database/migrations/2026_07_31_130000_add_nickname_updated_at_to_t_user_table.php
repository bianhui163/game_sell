<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('t_user', 'nickname_updated_at')) {
            Schema::table('t_user', function (Blueprint $table) {
                $table->dateTime('nickname_updated_at')->nullable()->comment('昵称最后修改时间')->after('nickname');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_user', 'nickname_updated_at')) {
            Schema::table('t_user', function (Blueprint $table) {
                $table->dropColumn('nickname_updated_at');
            });
        }
    }
};
