<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Game;
use Illuminate\Http\Request;

class GameController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $games = Game::enabled()->orderBy('sort', 'asc')->get();

        $parents = $games->where('parent_id', 0)->values();
        $children = $games->where('parent_id', '!=', 0)->groupBy('parent_id');

        $tree = $parents->map(function ($game) use ($children) {
            $item = $game->toArray();
            $item['children'] = $children->get($game->id, collect())->values()->toArray();
            return $item;
        });

        return $this->success($tree);
    }

    public function adminIndex(Request $request)
    {
        $keyword = $request->input('keyword');
        $status = $request->input('status');
        $perPage = (int) $request->input('page_size', 20);

        $query = Game::orderBy('sort', 'asc')->orderBy('id', 'desc');
        if ($keyword) {
            $query->where('name', 'like', "%{$keyword}%");
        }
        if ($status !== null && $status !== '' && $status !== 'null') {
            $query->where('status', (int) $status);
        }

        $list = $query->paginate($perPage);
        return $this->successPaginate($list);
    }

    public function children(int $id)
    {
        $games = Game::where('parent_id', $id)->enabled()->orderBy('sort', 'asc')->get();
        return $this->success($games);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'parent_id' => 'sometimes|integer',
            'name' => 'required|string|max:50',
            'icon' => 'sometimes|string|max:500',
            'sort' => 'sometimes|integer',
            'required_fields' => 'sometimes|array',
            'price_range' => 'sometimes|array',
            'commission_rate' => 'sometimes|numeric',
        ]);

        $game = Game::create($request->all());
        return $this->success($game, '创建成功', 201);
    }

    public function update(Request $request, int $id)
    {
        $this->validate($request, [
            'name' => 'sometimes|string|max:50',
            'status' => 'sometimes|integer|in:0,1',
            'sort' => 'sometimes|integer',
        ]);

        $game = Game::findOrFail($id);
        $game->update($request->all());
        return $this->success($game);
    }

    public function destroy(int $id)
    {
        $game = Game::findOrFail($id);
        $game->delete();
        return $this->success(null, '删除成功');
    }
}
