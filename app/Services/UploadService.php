<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * 图片上传：本地 / OSS 可切换，含水印与压缩
 */
class UploadService
{
    private const MAX_EDGE = 1920;
    private const JPEG_QUALITY = 85;

    public function diskName(): string
    {
        $driver = env('OSS_DRIVER', 'local');
        if ($driver === 'aliyun' || $driver === 'oss') {
            $hasKey = (env('ALIYUN_OSS_ACCESS_KEY_ID') || env('OSS_ACCESS_KEY_ID'))
                && (env('ALIYUN_OSS_BUCKET') || env('OSS_BUCKET'));
            if ($hasKey) {
                return 'oss';
            }
        }
        return 'public';
    }

    public function store(UploadedFile $file): array
    {
        $disk = $this->diskName();
        $dir = 'uploads/' . date('Ym');
        $filename = uniqid('img_', true) . '.jpg';
        $relativePath = $dir . '/' . $filename;

        $processed = $this->processImage($file);

        if ($disk === 'oss') {
            Storage::disk('oss')->put($relativePath, $processed['binary'], 'public');
            $url = $this->ossUrl($relativePath);
        } else {
            Storage::disk('public')->put($relativePath, $processed['binary']);
            $url = Storage::disk('public')->url($relativePath);
        }

        return [
            'url' => $url,
            'path' => $relativePath,
            'disk' => $disk,
            'width' => $processed['width'],
            'height' => $processed['height'],
        ];
    }

    /**
     * 压缩 + 水印，输出 JPEG 二进制
     */
    protected function processImage(UploadedFile $file): array
    {
        if (!extension_loaded('gd')) {
            return [
                'binary' => file_get_contents($file->getRealPath()),
                'width' => 0,
                'height' => 0,
            ];
        }

        $mime = $file->getMimeType();
        $image = $this->createImageFromFile($file->getRealPath(), $mime);
        if (!$image) {
            return [
                'binary' => file_get_contents($file->getRealPath()),
                'width' => 0,
                'height' => 0,
            ];
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $maxEdge = self::MAX_EDGE;

        if ($width > $maxEdge || $height > $maxEdge) {
            $ratio = min($maxEdge / $width, $maxEdge / $height);
            $newW = max(1, (int) round($width * $ratio));
            $newH = max(1, (int) round($height * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($image);
            $image = $resized;
            $width = $newW;
            $height = $newH;
        }

        $this->drawWatermark($image, $width, $height);

        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);
        $binary = ob_get_clean();
        imagedestroy($image);

        return [
            'binary' => $binary ?: file_get_contents($file->getRealPath()),
            'width' => $width,
            'height' => $height,
        ];
    }

    protected function createImageFromFile(string $path, string $mime)
    {
        try {
            switch ($mime) {
                case 'image/jpeg':
                    return imagecreatefromjpeg($path);
                case 'image/png':
                    return imagecreatefrompng($path);
                case 'image/gif':
                    return imagecreatefromgif($path);
                case 'image/webp':
                    return function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : null;
                default:
                    return null;
            }
        } catch (\Throwable $e) {
            Log::warning('图片读取失败: ' . $e->getMessage());
            return null;
        }
    }

    protected function drawWatermark($image, int $width, int $height): void
    {
        $watermarkText = '游戏账号交易平台';
        $timeText = date('Y-m-d H:i');
        $fontSize = max(10, (int) ($width / 50));
        $fontPath = public_path('fonts/arial.ttf');
        $useTtf = file_exists($fontPath);

        if ($useTtf) {
            $box1 = imagettfbbox($fontSize, 0, $fontPath, $watermarkText);
            $box2 = imagettfbbox($fontSize, 0, $fontPath, $timeText);
            $text1Width = $box1[2] - $box1[0];
            $text2Width = $box2[2] - $box2[0];
            $textHeight = abs($box1[1] - $box1[7]);
        } else {
            $fontInternal = max(1, min(5, (int) ($fontSize / 3)));
            $text1Width = imagefontwidth($fontInternal) * strlen($watermarkText);
            $text2Width = imagefontwidth($fontInternal) * strlen($timeText);
            $textHeight = imagefontheight($fontInternal) * 2;
        }

        $maxTextWidth = max($text1Width, $text2Width);
        $padding = 15;
        $watermarkX = max(0, $width - $maxTextWidth - $padding);
        $watermarkY = max($textHeight, $height - $textHeight - $padding);

        $bgColor = imagecolorallocatealpha($image, 0, 0, 0, 60);
        imagefilledrectangle(
            $image,
            (int) ($watermarkX - $padding / 2),
            (int) ($watermarkY - $textHeight - $padding / 2),
            (int) ($watermarkX + $maxTextWidth + $padding / 2),
            (int) ($watermarkY + $textHeight + $padding / 2),
            $bgColor
        );

        $shadowColor = imagecolorallocatealpha($image, 0, 0, 0, 80);
        $textColor = imagecolorallocatealpha($image, 255, 255, 255, 20);

        if ($useTtf) {
            imagettftext($image, $fontSize, 0, $watermarkX + 1, $watermarkY + 1, $shadowColor, $fontPath, $watermarkText);
            imagettftext($image, $fontSize, 0, $watermarkX, $watermarkY, $textColor, $fontPath, $watermarkText);
            imagettftext($image, $fontSize, 0, $watermarkX + 1, $watermarkY + $fontSize + 1, $shadowColor, $fontPath, $timeText);
            imagettftext($image, $fontSize, 0, $watermarkX, $watermarkY + $fontSize, $textColor, $fontPath, $timeText);
        } else {
            imagestring($image, $fontInternal, $watermarkX + 1, (int) ($watermarkY - $textHeight / 2 + 1), $watermarkText, $shadowColor);
            imagestring($image, $fontInternal, $watermarkX, (int) ($watermarkY - $textHeight / 2), $watermarkText, $textColor);
            imagestring($image, $fontInternal, $watermarkX + 1, $watermarkY + 1, $timeText, $shadowColor);
            imagestring($image, $fontInternal, $watermarkX, $watermarkY, $timeText, $textColor);
        }
    }

    protected function ossUrl(string $path): string
    {
        $cdn = rtrim((string) env('ALIYUN_OSS_CDN_DOMAIN', ''), '/');
        if ($cdn) {
            return $cdn . '/' . ltrim($path, '/');
        }
        $endpoint = rtrim((string) (env('ALIYUN_OSS_ENDPOINT') ?: env('OSS_ENDPOINT', '')), '/');
        $bucket = env('ALIYUN_OSS_BUCKET') ?: env('OSS_BUCKET', '');
        if ($endpoint && $bucket) {
            return 'https://' . $bucket . '.' . preg_replace('#^https?://#', '', $endpoint) . '/' . ltrim($path, '/');
        }
        return Storage::disk('oss')->url($path);
    }
}
