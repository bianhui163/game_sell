<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('t_user') && !$this->columnIsDecimal('t_user', 'credit_score')) {
            DB::statement('ALTER TABLE t_user MODIFY COLUMN credit_score DECIMAL(8,2) DEFAULT 100');
        }

        if (Schema::hasTable('t_credit_log')) {
            if (!$this->columnIsDecimal('t_credit_log', 'before_score')) {
                DB::statement('ALTER TABLE t_credit_log MODIFY COLUMN before_score DECIMAL(8,2)');
            }
            if (!$this->columnIsDecimal('t_credit_log', 'after_score')) {
                DB::statement('ALTER TABLE t_credit_log MODIFY COLUMN after_score DECIMAL(8,2)');
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('t_user') && $this->columnIsDecimal('t_user', 'credit_score')) {
            DB::statement('ALTER TABLE t_user MODIFY COLUMN credit_score INT DEFAULT 100');
        }

        if (Schema::hasTable('t_credit_log')) {
            if ($this->columnIsDecimal('t_credit_log', 'before_score')) {
                DB::statement('ALTER TABLE t_credit_log MODIFY COLUMN before_score INT');
            }
            if ($this->columnIsDecimal('t_credit_log', 'after_score')) {
                DB::statement('ALTER TABLE t_credit_log MODIFY COLUMN after_score INT');
            }
        }
    }

    private function columnIsDecimal(string $table, string $column): bool
    {
        if (!Schema::hasColumn($table, $column)) {
            return false;
        }

        $result = DB::selectOne(
            'SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $result && strtolower($result->DATA_TYPE) === 'decimal';
    }
};
