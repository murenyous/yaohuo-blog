<?php
/**
 * 友情链接
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Link
{
    public static function active(): array
    {
        return Db::all('SELECT * FROM links WHERE status = 1 ORDER BY sort DESC, id ASC');
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM links ORDER BY sort DESC, id ASC');
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM links WHERE id = ?', [$id]);
    }
}
