<?php
/**
 * 字符串工具
 */
declare(strict_types=1);

namespace App\Lib;

final class Str
{
    /** 中文字符 + 英文单词计数 */
    public static function countWords(?string $text): int
    {
        $text = strip_tags((string) $text);
        $cjk = preg_match_all('/[\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}]/u', $text);
        $latin = preg_match_all('/[A-Za-z0-9_]+/u', $text);
        return (int) $cjk + (int) $latin;
    }

    /** 截断（按字符） */
    public static function cut(?string $text, int $len, string $tail = '…'): string
    {
        $text = trim((string) $text);
        if (mb_strlen($text, 'UTF-8') <= $len) {
            return $text;
        }
        return mb_substr($text, 0, $len, 'UTF-8') . $tail;
    }

    /** 去除 HTML 与多余空白 */
    public static function plain(?string $html): string
    {
        $text = strip_tags((string) $html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /** 随机串 */
    public static function random(int $length = 16): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }

    /** 生成锚点 id */
    public static function anchor(string $text, int $index): string
    {
        $slug = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? ''), 'UTF-8');
        $slug = trim($slug, '-');
        if ($slug === '' || mb_strlen($slug) > 40) {
            return 'h-' . $index;
        }
        return mb_substr($slug, 0, 40) . '-' . $index;
    }

    public static function isUrl(string $s): bool
    {
        return (bool) preg_match('#^https?://#i', trim($s));
    }

    /** 规范化 URL（补 https://） */
    public static function normalizeUrl(string $s): string
    {
        $s = trim($s);
        if ($s === '') {
            return '';
        }
        if (!preg_match('#^[a-z]+://#i', $s)) {
            $s = 'https://' . $s;
        }
        return $s;
    }
}
