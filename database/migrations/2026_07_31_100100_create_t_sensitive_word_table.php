<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('t_sensitive_word')) {
            Schema::create('t_sensitive_word', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('word', 50)->comment('敏感词');
                $table->string('category', 30)->default('other')->comment('分类: politics=政治 porn=色情 gamble=赌博 insult=辱骂 other=其他');
                $table->string('replacement', 20)->default('***')->comment('替换词');
                $table->tinyInteger('status')->default(1)->comment('状态 0=禁用 1=启用');
                $table->datetime('create_time')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->datetime('update_time')->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
                $table->index(['status', 'category']);
                $table->unique('word');
            });
        }

        if (DB::table('t_sensitive_word')->count() > 0) {
            return;
        }

        DB::table('t_sensitive_word')->insert([
            ['word' => '微信', 'category' => 'other', 'replacement' => '***', 'status' => 1],
            ['word' => 'QQ', 'category' => 'other', 'replacement' => '***', 'status' => 1],
            ['word' => '支付宝', 'category' => 'other', 'replacement' => '***', 'status' => 1],
            ['word' => '银行卡', 'category' => 'other', 'replacement' => '***', 'status' => 1],
            ['word' => '转账', 'category' => 'other', 'replacement' => '***', 'status' => 1],
            ['word' => '私下交易', 'category' => 'other', 'replacement' => '****', 'status' => 1],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('t_sensitive_word');
    }
};
