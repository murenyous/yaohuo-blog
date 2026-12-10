<?php
/**
 * 文章数据访问
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Post
{
    public const VISIBLE = "p.status='published' AND (p.published_at IS NULL OR p.published_at <= NOW())";

    public static function paginate(int $limit, int $offset, string $extra = '', array $params = []): array
    {
        $sql = "SELECT p.*, c.name AS category_name
                FROM posts p LEFT JOIN categories c ON c.id = p.category_id
                WHERE " . self::VISIBLE;
        if ($extra !== '') {
            $sql .= ' AND (' . $extra . ')';
        }
        $sql .= ' ORDER BY p.is_top DESC, p.published_at DESC, p.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        return Db::all($sql, $params);
    }

    public static function count(string $extra = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM posts p WHERE " . self::VISIBLE;
        if ($extra !== '') {
            $sql .= ' AND (' . $extra . ')';
        }
        return (int) Db::val($sql, $params, '0');
    }

    public static function find(int $id, bool $onlyVisible = true): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name
                FROM posts p LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.id = ?";
        if ($onlyVisible) {
            $sql .= ' AND ' . self::VISIBLE;
        }
        return Db::one($sql, [$id]);
    }

    public static function search(string $keyword, int $limit, int $offset): array
    {
        $like = '%' . $keyword . '%';
        return Db::all(
            "SELECT p.*, c.name AS category_name
             FROM posts p LEFT JOIN categories c ON c.id = p.category_id
             WHERE " . self::VISIBLE . " AND (p.title LIKE ? OR p.summary LIKE ? OR p.content LIKE ?)
             ORDER BY p.published_at DESC LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset),
            [$like, $like, $like]
        );
    }

    public static function searchCount(string $keyword): int
    {
        $like = '%' . $keyword . '%';
        return (int) Db::val(
            "SELECT COUNT(*) FROM posts p WHERE " . self::VISIBLE . " AND (p.title LIKE ? OR p.summary LIKE ? OR p.content LIKE ?)",
            [$like, $like, $like],
            '0'
        );
    }

    public static function tagsOf(int $postId): array
    {
        return Db::all(
            'SELECT t.id, t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = ? ORDER BY t.id',
            [$postId]
        );
    }

    /** 批量取标签：返回 post_id => [tags] */
    public static function tagsFor(array $posts): array
    {
        $ids = array_map(static fn ($p) => (int) $p['id'], $posts);
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $rows = Db::all(
            "SELECT pt.post_id, t.id, t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id
             WHERE pt.post_id IN ($marks) ORDER BY t.id",
            $ids
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['post_id']][] = ['id' => (int) $row['id'], 'name' => $row['name']];
        }
        return $out;
    }

    public static function related(array $post, int $limit = 4): array
    {
        $id = (int) $post['id'];
        $tagIds = array_column(self::tagsOf($id), 'id');
        $params = [$id, (int) $post['category_id']];
        $tagSql = '';
        if ($tagIds) {
            $marks = implode(',', array_fill(0, count($tagIds), '?'));
            $tagSql = " OR p.id IN (SELECT post_id FROM post_tags WHERE tag_id IN ($marks))";
            $params = array_merge($params, $tagIds);
        }
        $sql = "SELECT p.*, c.name AS category_name
                FROM posts p LEFT JOIN categories c ON c.id = p.category_id
                WHERE " . self::VISIBLE . " AND p.id <> ? AND (p.category_id = ?" . $tagSql . ")
                ORDER BY p.published_at DESC LIMIT " . max(1, $limit);
        return Db::all($sql, $params);
    }

    public static function prevNext(array $post): array
    {
        $pub = $post['published_at'] ?? $post['created_at'];
        $prev = Db::one(
            'SELECT id, title FROM posts p WHERE ' . self::VISIBLE . ' AND (p.published_at < ? OR (p.published_at = ? AND p.id < ?)) ORDER BY p.published_at DESC, p.id DESC LIMIT 1',
            [$pub, $pub, (int) $post['id']]
        );
        $next = Db::one(
            'SELECT id, title FROM posts p WHERE ' . self::VISIBLE . ' AND (p.published_at > ? OR (p.published_at = ? AND p.id > ?)) ORDER BY p.published_at ASC, p.id ASC LIMIT 1',
            [$pub, $pub, (int) $post['id']]
        );
        return [$prev, $next];
    }

    public static function incrementViews(int $id): void
    {
        Db::exec('UPDATE posts SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function archiveMonths(): array
    {
        return Db::all(
            "SELECT DATE_FORMAT(p.published_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM posts p WHERE " . self::VISIBLE . "
             GROUP BY ym ORDER BY ym DESC"
        );
    }

    public static function archiveMonth(string $ym): array
    {
        return Db::all(
            "SELECT p.id, p.title, p.published_at, p.views, c.name AS category_name
             FROM posts p LEFT JOIN categories c ON c.id = p.category_id
             WHERE " . self::VISIBLE . " AND DATE_FORMAT(p.published_at, '%Y-%m') = ?
             ORDER BY p.published_at DESC",
            [$ym]
        );
    }
}
