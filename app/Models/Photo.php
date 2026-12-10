<?php
/**
 * 照片
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Photo
{
    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM photos WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM photos', [], '0');
    }
}
