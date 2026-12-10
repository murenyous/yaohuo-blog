<?php
/**
 * 站点设置（键值对，带进程内缓存）
 */
declare(strict_types=1);

namespace App\Lib;

use Throwable;

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $rows = Db::all('SELECT k, v FROM settings');
                foreach ($rows as $row) {
                    self::$cache[(string) $row['k']] = (string) $row['v'];
                }
            } catch (Throwable) {
                self::$cache = [];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = ''): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function json(string $key, array $default = []): array
    {
        $raw = self::get($key, '');
        if (!is_string($raw) || $raw === '') {
            return $default;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
        $exists = Db::val('SELECT COUNT(*) FROM settings WHERE k=?', [$key]);
        if ($exists) {
            Db::update('settings', ['v' => $value], 'k=?', [$key]);
        } else {
            Db::insert('settings', ['k' => $key, 'v' => $value]);
        }
        self::$cache ??= [];
        self::$cache[$key] = $value;
    }

    public static function forget(): void
    {
        self::$cache = null;
    }
}
