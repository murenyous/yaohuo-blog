<?php
/**
 * 标签
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Tag
{
    public static function all(): array
    {
        return Db::all(
            'SELECT t.*, (SELECT COUNT(*) FROM post_tags pt WHERE pt.tag_id = t.id) AS post_count
             FROM tags t ORDER BY post_count DESC, t.id DESC'
        );
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM tags WHERE id = ?', [$id]);
    }

    public static function hot(int $limit = 20): array
    {
        return Db::all(
            'SELECT t.id, t.name, COUNT(pt.post_id) AS total
             FROM tags t LEFT JOIN post_tags pt ON pt.tag_id = t.id
             GROUP BY t.id, t.name ORDER BY total DESC, t.id DESC LIMIT ' . max(1, $limit)
        );
    }

    public static function count(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM tags', [], '0');
    }
}
