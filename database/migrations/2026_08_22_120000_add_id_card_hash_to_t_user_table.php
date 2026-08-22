<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_user', function (Blueprint $table) {
            if (!Schema::hasColumn('t_user', 'id_card_hash')) {
                $table->string('id_card_hash', 64)->nullable()->after('id_card_last4')->comment('身份证号SHA256哈希');
                $table->unique('id_card_hash', 'uk_id_card_hash');
            }
        });
    }

    public function down()
    {
        Schema::table('t_user', function (Blueprint $table) {
            if (Schema::hasColumn('t_user', 'id_card_hash')) {
                $table->dropUnique('uk_id_card_hash');
                $table->dropColumn('id_card_hash');
            }
        });
    }
};
