<?php

namespace App\Services;

use App\Models\SensitiveWord;
use Illuminate\Support\Facades\Cache;

class SensitiveWordService
{
    private const CACHE_KEY = 'sensitive_words';
    private const CACHE_TTL = 3600;

    /**
     * 获取所有启用的敏感词
     */
    public function getWords(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return SensitiveWord::active()->pluck('replacement', 'word')->toArray();
        });
    }

    /**
     * 过滤文本中的敏感词
     */
    public function filter(string $text): string
    {
        $words = $this->getWords();
        if (empty($words)) {
            return $text;
        }

        foreach ($words as $word => $replacement) {
            $text = str_ireplace($word, $replacement, $text);
        }

        return $text;
    }

    /**
     * 检查文本是否包含敏感词
     */
    public function contains(string $text): bool
    {
        $words = $this->getWords();
        if (empty($words)) {
            return false;
        }

        foreach ($words as $word => $replacement) {
            if (stripos($text, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * 清除缓存
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
