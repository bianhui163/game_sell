<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('t_admin_role')) {
            Schema::create('t_admin_role', function (Blueprint $table) {
                $table->bigInteger('id', false, true)->autoIncrement()->comment('角色ID');
                $table->string('name', 50)->comment('角色名称');
                $table->string('slug', 50)->unique()->comment('角色标识');
                $table->string('description', 200)->default('')->comment('角色描述');
                $table->json('permissions')->comment('权限列表JSON');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
                $table->unsignedBigInteger('creator_id')->nullable()->comment('创建人ID');
                $table->dateTime('create_time')->useCurrent()->comment('创建时间');
                $table->dateTime('update_time')->useCurrent()->comment('更新时间');

                $table->index('status', 'idx_status');
            });
        }

        if (!Schema::hasColumn('t_user', 'admin_role_id')) {
            Schema::table('t_user', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_role_id')->nullable()->after('role')->comment('管理员角色ID（仅管理员有值）');
                $table->index('admin_role_id', 'idx_admin_role');
            });
        } else {
            try {
                Schema::table('t_user', function (Blueprint $table) {
                    $table->index('admin_role_id', 'idx_admin_role');
                });
            } catch (\Throwable $e) {
                // 索引已存在则忽略
            }
        }
    }

    public function down()
    {
        if (Schema::hasColumn('t_user', 'admin_role_id')) {
            Schema::table('t_user', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_admin_role');
                } catch (\Throwable $e) {
                    // 索引不存在则忽略
                }
                $table->dropColumn('admin_role_id');
            });
        }

        Schema::dropIfExists('t_admin_role');
    }
};
