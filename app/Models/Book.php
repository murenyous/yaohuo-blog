<?php
/**
 * 书籍
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Book
{
    public const STATUS = ['serial' => '连载中', 'finished' => '已完结', 'paused' => '暂停更新'];

    public static function all(): array
    {
        return Db::all(
            "SELECT b.*,
                (SELECT COUNT(*) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS chapter_count,
                (SELECT COALESCE(SUM(c.word_count),0) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS words,
                (SELECT MAX(c.published_at) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS last_update
             FROM books b ORDER BY b.sort DESC, b.id DESC"
        );
    }

    public static function latest(int $limit = 4): array
    {
        return Db::all(
            "SELECT b.*,
                (SELECT COUNT(*) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS chapter_count,
                (SELECT COALESCE(SUM(c.word_count),0) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS words
             FROM books b ORDER BY b.sort DESC, b.updated_at DESC LIMIT " . max(1, $limit)
        );
    }

    public static function find(int $id): ?array
    {
        return Db::one(
            "SELECT b.*,
                (SELECT COUNT(*) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS chapter_count,
                (SELECT COALESCE(SUM(c.word_count),0) FROM chapters c WHERE c.book_id = b.id AND c.status='published') AS words
             FROM books b WHERE b.id = ?",
            [$id]
        );
    }

    public static function count(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM books', [], '0');
    }

    public static function totalWords(): int
    {
        return (int) Db::val("SELECT COALESCE(SUM(word_count),0) FROM chapters WHERE status='published'", [], '0');
    }
}
