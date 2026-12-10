<?php
/**
 * 章节
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Chapter
{
    public static function forBook(int $bookId, bool $onlyPublished = true): array
    {
        $sql = 'SELECT id, book_id, title, word_count, sort, status, views, published_at, created_at
                FROM chapters WHERE book_id = ?';
        if ($onlyPublished) {
            $sql .= " AND status='published'";
        }
        $sql .= ' ORDER BY sort ASC, id ASC';
        return Db::all($sql, [$bookId]);
    }

    public static function find(int $id): ?array
    {
        return Db::one(
            "SELECT c.*, b.title AS book_title, b.status AS book_status
             FROM chapters c JOIN books b ON b.id = c.book_id WHERE c.id = ?",
            [$id]
        );
    }

    /** @return array{0:?array,1:?array} [prev, next] */
    public static function prevNext(array $chapter): array
    {
        $bookId = (int) $chapter['book_id'];
        $sort = (int) $chapter['sort'];
        $id = (int) $chapter['id'];
        $prev = Db::one(
            "SELECT id, title FROM chapters WHERE book_id = ? AND status='published'
             AND (sort < ? OR (sort = ? AND id < ?)) ORDER BY sort DESC, id DESC LIMIT 1",
            [$bookId, $sort, $sort, $id]
        );
        $next = Db::one(
            "SELECT id, title FROM chapters WHERE book_id = ? AND status='published'
             AND (sort > ? OR (sort = ? AND id > ?)) ORDER BY sort ASC, id ASC LIMIT 1",
            [$bookId, $sort, $sort, $id]
        );
        return [$prev, $next];
    }

    public static function first(int $bookId): ?array
    {
        return Db::one(
            "SELECT id, title FROM chapters WHERE book_id = ? AND status='published' ORDER BY sort ASC, id ASC LIMIT 1",
            [$bookId]
        );
    }

    public static function incrementViews(int $id): void
    {
        Db::exec('UPDATE chapters SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int) Db::val("SELECT COUNT(*) FROM chapters WHERE status='published'", [], '0');
    }
}
