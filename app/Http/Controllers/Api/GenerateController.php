<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\GenerateService;
use Illuminate\Http\Request;

class GenerateController extends Controller
{
    use ApiResponse;

    protected GenerateService $generateService;

    public function __construct(GenerateService $generateService)
    {
        $this->generateService = $generateService;
    }

    /**
     * 数据库表列表
     */
    public function tables()
    {
        $list = $this->generateService->getTableList();
        return $this->success($list);
    }

    /**
     * 表字段信息
     */
    public function columns(Request $request, string $table)
    {
        $columns = $this->generateService->getColumnList($table);
        return $this->success($columns);
    }

    /**
     * 一键生成代码
     */
    public function generate(Request $request)
    {
        $this->validate($request, [
            'table' => 'required|string',
            'title' => 'required|string|max:50',
            'icon' => 'sometimes|string|max:50',
            'parent_id' => 'sometimes|integer|min:0',
        ]);

        try {
            $result = $this->generateService->generate($request->all());
            if (!$result['success']) {
                return $this->error($result['message'], 422);
            }
            return $this->success($result['files'], $result['message'], 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
