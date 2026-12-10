<?php
/**
 * 友链回链检测：抓取对方页面，检查是否包含本站域名
 */
declare(strict_types=1);

namespace App\Lib;

final class LinkChecker
{
    /**
     * @return array{result:string,note:string} result: found | notfound | error
     */
    public static function check(string $url, ?string $needle = null): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (!$parts || empty($parts['host'])) {
            return ['result' => 'error', 'note' => '地址格式不正确'];
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['result' => 'error', 'note' => '只支持 http/https 地址'];
        }

        $host = (string) $parts['host'];
        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if ($public === false) {
                return ['result' => 'error', 'note' => '目标地址不允许访问'];
            }
        }

        $needle = $needle ?: (string) parse_url((string) config('app.url', ''), PHP_URL_HOST);
        if ($needle === '') {
            $needle = (string) parse_url((string) setting('site_url', ''), PHP_URL_HOST);
        }
        if ($needle === '') {
            return ['result' => 'error', 'note' => '站点地址未配置'];
        }

        if (!function_exists('curl_init')) {
            return ['result' => 'error', 'note' => '服务器缺少 curl 扩展'];
        }

        $body = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; YaohuoLinkCheck/1.0)',
            CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$body): int {
                $body .= $chunk;
                return strlen($chunk) > 0 && strlen($body) < 512000 ? strlen($chunk) : 0;
            },
        ]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($ok === false) {
            return ['result' => 'error', 'note' => '抓取失败：' . ($error ?: '未知错误')];
        }
        if ($status >= 400) {
            return ['result' => 'error', 'note' => '对方返回 HTTP ' . $status];
        }
        if (stripos($body, $needle) !== false) {
            return ['result' => 'found', 'note' => '页面已包含 ' . $needle];
        }
        return ['result' => 'notfound', 'note' => '页面里没找到 ' . $needle];
    }
}
