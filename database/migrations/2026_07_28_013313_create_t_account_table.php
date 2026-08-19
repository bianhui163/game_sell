<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_account', function (Blueprint $table) {
            $table->bigInteger('id', false, true)->autoIncrement()->comment('账号ID');
            $table->unsignedBigInteger('seller_id')->comment('卖家用户ID');
            $table->unsignedInteger('game_id')->comment('游戏ID');
            $table->string('game_name', 50)->comment('游戏名称');
            $table->string('server_name', 50)->comment('区服名称');
            $table->string('role_name', 20)->default('')->comment('角色名');
            $table->string('password', 500)->default('')->comment('账号密码（AES-256加密）');
            $table->string('rank', 30)->default('')->comment('段位');
            $table->unsignedInteger('level')->default(0)->comment('等级');
            $table->text('description')->nullable()->comment('详细描述');
            $table->decimal('price', 10, 2)->comment('售价');
            $table->decimal('origin_price', 10, 2)->nullable()->comment('原价');
            $table->string('cover_image', 500)->default('')->comment('主图URL');
            $table->json('images')->nullable()->comment('截图列表JSON');
            $table->boolean('bind_phone')->default(1)->comment('手机绑定 0=未绑 1=已绑');
            $table->boolean('bind_email')->default(1)->comment('邮箱绑定 0=未绑 1=已绑');
            $table->boolean('bind_real_name')->default(1)->comment('实名绑定 0=未绑 1=已绑');
            $table->string('can_bind_desc', 200)->nullable()->comment('换绑说明');
            $table->unsignedTinyInteger('sale_status')->default(1)->comment('销售状态 1=审核中 2=已上架 3=已下架 4=已锁定 5=已出售 6=审核驳回');
            $table->unsignedTinyInteger('audit_status')->default(0)->comment('审核状态 0=待审 1=通过 2=驳回');
            $table->string('audit_remark', 500)->nullable()->comment('审核备注/驳回原因');
            $table->unsignedInteger('sales_count')->default(0)->comment('成交数量');
            $table->unsignedInteger('view_count')->default(0)->comment('浏览次数');
            $table->boolean('is_top')->default(0)->comment('是否置顶 0=否 1=是');
            $table->dateTime('top_expire_time')->nullable()->comment('置顶到期时间');
            $table->unsignedTinyInteger('inspect_status')->default(0)->comment('验号状态 0=未验 1=通过 2=不符');
            $table->unsignedBigInteger('inspect_report_id')->nullable()->comment('关联验号报告ID');
            $table->boolean('is_delete')->default(0)->comment('软删除 0=否 1=是');
            $table->dateTime('create_time')->useCurrent()->comment('创建时间');
            $table->dateTime('update_time')->useCurrent()->comment('更新时间');
            $table->index('seller_id', 'idx_seller');
            $table->index('game_id', 'idx_game');
            $table->index('sale_status', 'idx_status');
            $table->index('price', 'idx_price');
            $table->index('create_time', 'idx_create_time');
            $table->index(['game_id', 'sale_status', 'price'], 'idx_game_status_price');
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_account');
    }
};
