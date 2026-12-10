<?php
/**
 * 评论
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Comment
{
    public static function approved(int $targetId, string $targetType = 'post'): array
    {
        return Db::all(
            "SELECT * FROM comments WHERE target_type = ? AND target_id = ? AND status = 'approved'
             ORDER BY created_at ASC, id ASC",
            [$targetType, $targetId]
        );
    }

    /** 把扁平评论组装成两层树 */
    public static function tree(array $rows): array
    {
        $roots = [];
        $children = [];
        foreach ($rows as $row) {
            $pid = (int) $row['parent_id'];
            if ($pid > 0) {
                $children[$pid][] = $row;
            } else {
                $roots[] = $row;
            }
        }
        foreach ($roots as &$root) {
            $id = (int) $root['id'];
            $kids = $children[$id] ?? [];
            usort($kids, static fn ($a, $b) => ((int) $a['id']) <=> ((int) $b['id']));
            $root['children'] = $kids;
        }
        return $roots;
    }

    public static function countFor(int $targetId, string $targetType = 'post'): int
    {
        return (int) Db::val(
            "SELECT COUNT(*) FROM comments WHERE target_type = ? AND target_id = ? AND status = 'approved'",
            [$targetType, $targetId],
            '0'
        );
    }

    public static function pendingCount(): int
    {
        return (int) Db::val("SELECT COUNT(*) FROM comments WHERE status = 'pending'", [], '0');
    }

    public static function total(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM comments', [], '0');
    }

    public static function create(array $data): int
    {
        return Db::insert('comments', $data);
    }

    public static function recentApproved(int $limit = 5): array
    {
        return Db::all(
            "SELECT c.*, 
                CASE WHEN c.target_type='chapter' THEN (SELECT title FROM chapters WHERE id=c.target_id)
                     ELSE (SELECT title FROM posts WHERE id=c.target_id) END AS target_title
             FROM comments c WHERE c.status='approved' ORDER BY c.id DESC LIMIT " . max(1, $limit)
        );
    }
}
