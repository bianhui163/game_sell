<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class BaseModel extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = 'update_time';

    public function scopeActive($query)
    {
        return $query->where('is_delete', 0);
    }

    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public static function beginTransaction()
    {
        return DB::beginTransaction();
    }

    public static function commit()
    {
        return DB::commit();
    }

    public static function rollBack()
    {
        return DB::rollBack();
    }
}
