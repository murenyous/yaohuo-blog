<?php
/**
 * 访问统计（PV / UV / 来源 / 设备）
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;
use Throwable;

final class Stats
{
    /** 记录一次前台访问 */
    public static function track(): void
    {
        $today = date('Y-m-d');
        try {
            Db::exec(
                'INSERT INTO stats_daily (`date`, pv, uv) VALUES (?, 1, 0) ON DUPLICATE KEY UPDATE pv = pv + 1',
                [$today]
            );

            if (empty($_COOKIE['yh_uv'])) {
                setcookie('yh_uv', '1', [
                    'expires'  => time() + 86400,
                    'path'     => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                Db::exec('UPDATE stats_daily SET uv = uv + 1 WHERE `date` = ?', [$today]);
            }

            $source = self::source();
            Db::exec(
                'INSERT INTO stats_ref (`date`, source, pv) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE pv = pv + 1',
                [$today, $source]
            );

            $device = self::device();
            Db::exec(
                'INSERT INTO stats_device (`date`, device, pv) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE pv = pv + 1',
                [$today, $device]
            );
        } catch (Throwable) {
            // 统计失败不影响页面
        }
    }

    public static function source(): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref === '') {
            return 'direct';
        }
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
        if ($host === '') {
            return 'direct';
        }
        $self = strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));
        if ($self !== '' && $host === $self) {
            return 'direct';
        }
        if (preg_match('/(baidu|google|bing|sogou|360|so\.com|yandex|duckduckgo)\./i', $host)) {
            return 'search';
        }
        return 'external';
    }

    public static function device(): string
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua)) {
            return 'mobile';
        }
        return 'desktop';
    }

    /** 最近 N 天序列（补齐空档） */
    public static function series(int $days = 7): array
    {
        $rows = Db::all(
            'SELECT `date`, pv, uv FROM stats_daily WHERE `date` >= (CURDATE() - INTERVAL ' . max(1, $days - 1) . ' DAY) ORDER BY `date` ASC'
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['date']] = $row;
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime('-' . $i . ' day'));
            $out[] = [
                'date'  => $d,
                'label' => date('m-d', strtotime($d)),
                'pv'    => (int) ($map[$d]['pv'] ?? 0),
                'uv'    => (int) ($map[$d]['uv'] ?? 0),
            ];
        }
        return $out;
    }

    public static function today(): array
    {
        $row = Db::one('SELECT pv, uv FROM stats_daily WHERE `date` = CURDATE()');
        return ['pv' => (int) ($row['pv'] ?? 0), 'uv' => (int) ($row['uv'] ?? 0)];
    }

    public static function yesterday(): array
    {
        $row = Db::one('SELECT pv, uv FROM stats_daily WHERE `date` = (CURDATE() - INTERVAL 1 DAY)');
        return ['pv' => (int) ($row['pv'] ?? 0), 'uv' => (int) ($row['uv'] ?? 0)];
    }

    public static function total(): array
    {
        $row = Db::one('SELECT COALESCE(SUM(pv),0) AS pv, COALESCE(SUM(uv),0) AS uv FROM stats_daily');
        return ['pv' => (int) ($row['pv'] ?? 0), 'uv' => (int) ($row['uv'] ?? 0)];
    }

    public static function sources(int $days = 30): array
    {
        return Db::all(
            'SELECT source, SUM(pv) AS pv FROM stats_ref WHERE `date` >= (CURDATE() - INTERVAL ' . max(1, $days) . ' DAY)
             GROUP BY source ORDER BY pv DESC'
        );
    }

    public static function devices(int $days = 30): array
    {
        return Db::all(
            'SELECT device, SUM(pv) AS pv FROM stats_device WHERE `date` >= (CURDATE() - INTERVAL ' . max(1, $days) . ' DAY)
             GROUP BY device ORDER BY pv DESC'
        );
    }

    public static function topPosts(int $limit = 8): array
    {
        return Db::all(
            'SELECT id, title, views, published_at FROM posts WHERE status = \'published\'
             ORDER BY views DESC, id DESC LIMIT ' . max(1, $limit)
        );
    }

    public static function topKeywords(int $limit = 10): array
    {
        return Db::all(
            'SELECT keyword, COUNT(*) AS total FROM search_logs
             WHERE created_at >= (NOW() - INTERVAL 30 DAY)
             GROUP BY keyword ORDER BY total DESC LIMIT ' . max(1, $limit)
        );
    }

    public static function logSearch(string $keyword): void
    {
        if ($keyword === '') {
            return;
        }
        try {
            Db::insert('search_logs', [
                'keyword'    => mb_substr($keyword, 0, 100),
                'ip_hash'    => substr(hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) config('secret', 'yh')), 0, 32),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
        }
    }
}
