<?php
/**
 * 分类 / 标签
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Category
{
    public static function all(): array
    {
        return Db::all(
            "SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status='published') AS post_count
             FROM categories c ORDER BY c.sort DESC, c.id ASC"
        );
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function options(): array
    {
        return Db::all('SELECT id, name FROM categories ORDER BY sort DESC, id ASC');
    }
}
