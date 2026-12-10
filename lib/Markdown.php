<?php
/**
 * Markdown 渲染（ParsedownExtra 封装）
 * - 标题自动生成锚点并抽取 TOC
 * - 外链新窗口、图片懒加载、表格包裹、代码块语言标记
 * - 输出前做基础 XSS 清理
 */
declare(strict_types=1);

namespace App\Lib;

final class Markdown
{
    private static ?\ParsedownExtra $parser = null;

    private static function parser(): \ParsedownExtra
    {
        if (self::$parser === null) {
            require_once YH_ROOT . '/assets/vendor/parsedown/Parsedown.php';
            require_once YH_ROOT . '/assets/vendor/parsedown/ParsedownExtra.php';
            $p = new \ParsedownExtra();
            $p->setBreaksEnabled(true);
            $p->setMarkupEscaped(false);
            $p->setUrlsLinked(true);
            self::$parser = $p;
        }
        return self::$parser;
    }

    /**
     * @return array{html:string, toc:array<int,array{level:int,text:string,id:string}>}
     */
    public static function render(?string $text, string $format = 'markdown'): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        $toc = [];

        if ($format === 'html') {
            $html = self::sanitize($text);
            $html = self::enhance($html);
            return ['html' => $html, 'toc' => $toc];
        }

        $text = self::prepareHeadings($text, $toc);
        $html = self::parser()->text($text);
        $html = self::sanitize($html);
        $html = self::enhance($html);
        return ['html' => $html, 'toc' => $toc];
    }

    /** 纯文本（用于摘要/搜索） */
    public static function text(?string $text, string $format = 'markdown'): string
    {
        if ($format === 'html') {
            return trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
        }
        $plain = preg_replace('/```[\s\S]*?```/u', ' ', (string) $text) ?? '';
        $plain = preg_replace('/`[^`]*`/u', ' ', $plain) ?? '';
        $plain = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', ' ', $plain) ?? '';
        $plain = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $plain) ?? '';
        $plain = preg_replace('/^[#>\-\*\s]+/mu', ' ', $plain) ?? '';
        $plain = preg_replace('/[*_~]{1,3}/u', '', $plain) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
    }

    /** 小红书风：把标题行替换成带 id 的 HTML，同时收集 TOC */
    private static function prepareHeadings(string $text, array &$toc): string
    {
        $lines = explode("\n", $text);
        $inFence = false;
        $fenceMark = '';
        $count = 0;
        foreach ($lines as $i => $line) {
            $trim = ltrim($line);
            if (preg_match('/^(```+|~~~+)/', $trim, $m)) {
                if (!$inFence) {
                    $inFence = true;
                    $fenceMark = $m[1][0];
                } elseif ($m[1][0] === $fenceMark) {
                    $inFence = false;
                }
                continue;
            }
            if ($inFence) {
                continue;
            }
            if (preg_match('/^(#{1,4})\s+(.+?)\s*#*\s*$/u', $line, $m)) {
                $level = strlen($m[1]);
                $title = trim($m[2]);
                $count++;
                $id = Str::anchor($title, $count);
                $toc[] = ['level' => $level, 'text' => self::inlineText($title), 'id' => $id];
                $lines[$i] = '<h' . $level . ' id="' . $id . '">' . $title . '</h' . $level . '>';
            }
        }
        return implode("\n", $lines);
    }

    private static function inlineText(string $s): string
    {
        $s = preg_replace('/!\[([^\]]*)\]\([^)]*\)/u', '$1', $s) ?? $s;
        $s = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $s) ?? $s;
        $s = preg_replace('/[*_~`]{1,3}/u', '', $s) ?? $s;
        return trim($s);
    }

    /** 输出增强 */
    public static function enhance(string $html): string
    {
        // 表格包裹，便于移动端横向滚动
        $html = preg_replace('#(<table>)#i', '<div class="table-wrap">$1', $html) ?? $html;
        $html = preg_replace('#(</table>)#i', '$1</div>', $html) ?? $html;

        // 图片：懒加载 + 灯箱标记
        $html = preg_replace_callback('#<img\b([^>]*)>#i', static function (array $m): string {
            $attrs = $m[1];
            if (!str_contains($attrs, 'loading=')) {
                $attrs .= ' loading="lazy"';
            }
            if (!str_contains($attrs, 'decoding=')) {
                $attrs .= ' decoding="async"';
            }
            return '<img' . $attrs . '>';
        }, $html) ?? $html;

        // 外链新窗口
        $html = preg_replace_callback('#<a\b([^>]*)href="(https?://[^"]*)"([^>]*)>#i', static function (array $m): string {
            $href = $m[2];
            $host = parse_url($href, PHP_URL_HOST) ?: '';
            $selfHost = parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: '';
            if ($selfHost !== '' && $host === $selfHost) {
                return $m[0];
            }
            $attrs = $m[1] . $m[3];
            if (!str_contains($attrs, 'target=')) {
                $attrs .= ' target="_blank" rel="noopener noreferrer"';
            }
            return '<a' . $attrs . ' href="' . $href . '">';
        }, $html) ?? $html;

        // 代码块语言标记
        $html = preg_replace_callback('#<pre><code class="language-([a-z0-9_+-]+)">#i', static function (array $m): string {
            return '<pre data-lang="' . strtoupper($m[1]) . '"><code class="language-' . $m[1] . '">';
        }, $html) ?? $html;

        return $html;
    }

    /** 基础 XSS 清理（后台内容默认信任，但仍做兜底） */
    public static function sanitize(string $html): string
    {
        // 危险标签整体移除
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|select|button)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<(script|style|iframe|object|embed|form|base|meta|link|title)\b[^>]*/?>#i', '', $html) ?? $html;

        // on* 事件属性
        $html = preg_replace('#\son[a-z]+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)#is', '', $html) ?? $html;

        // javascript:/vbscript: 协议
        $html = preg_replace('#(href|src)\s*=\s*("|\')\s*(javascript|vbscript|data:text/html)[^"\']*("|\')#i', '$1="#"', $html) ?? $html;

        // style 中的 expression
        $html = preg_replace('#style\s*=\s*("|\')[^"\']*expression[^"\']*("|\')#i', '', $html) ?? $html;

        return $html;
    }
}
