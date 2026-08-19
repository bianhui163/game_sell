<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Banner;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $banners = Banner::activeNow()->orderBy('sort', 'desc')->get();
        return $this->success($banners);
    }

    public function adminList(Request $request)
    {
        $query = Banner::query();
        $perPage = $request->input('page_size', 20);
        $list = $query->orderBy('sort', 'desc')->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|string|max:50',
            'image' => 'required|string|max:500',
            'sort' => 'sometimes|integer',
            'position' => 'sometimes|string|max:20',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        $banner = Banner::create($request->all());
        return $this->success($banner, '创建成功', 201);
    }

    public function update(Request $request, int $id)
    {
        $banner = Banner::findOrFail($id);
        $banner->update($request->all());
        return $this->success($banner);
    }

    public function destroy(int $id)
    {
        $banner = Banner::findOrFail($id);
        $banner->delete();
        return $this->success(null, '删除成功');
    }
}
