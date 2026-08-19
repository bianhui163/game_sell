<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\UploadService;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    use ApiResponse;

    private const MAX_SIZE = 5120; // 5MB in KB
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    protected UploadService $uploadService;

    public function __construct(UploadService $uploadService)
    {
        $this->uploadService = $uploadService;
    }

    public function upload(Request $request)
    {
        $this->validate($request, [
            'file' => 'required|file|max:' . self::MAX_SIZE,
        ]);

        $file = $request->file('file');

        if (!in_array($file->getMimeType(), self::ALLOWED_MIMES)) {
            return $this->error('仅允许上传 jpeg/png/gif/webp 格式的图片', 422);
        }

        try {
            $result = $this->uploadService->store($file);
            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error('上传失败：' . $e->getMessage(), 500);
        }
    }
}
