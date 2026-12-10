<?php
/**
 * 相册
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Album
{
    public static function all(): array
    {
        return Db::all(
            "SELECT a.*,
                (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) AS photo_count,
                (SELECT p.thumb FROM photos p WHERE p.album_id = a.id ORDER BY p.sort ASC, p.id ASC LIMIT 1) AS first_thumb
             FROM albums a ORDER BY a.sort DESC, a.id DESC"
        );
    }

    public static function latest(int $limit = 2): array
    {
        return Db::all(
            "SELECT a.*,
                (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) AS photo_count,
                (SELECT p.thumb FROM photos p WHERE p.album_id = a.id ORDER BY p.sort ASC, p.id ASC LIMIT 1) AS first_thumb
             FROM albums a ORDER BY a.sort DESC, a.id DESC LIMIT " . max(1, $limit)
        );
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM albums WHERE id = ?', [$id]);
    }

    public static function photos(int $albumId): array
    {
        return Db::all('SELECT * FROM photos WHERE album_id = ? ORDER BY sort ASC, id ASC', [$albumId]);
    }

    /** 首页精选照片 */
    public static function recentPhotos(int $limit = 6): array
    {
        return Db::all(
            'SELECT p.*, a.title AS album_title FROM photos p JOIN albums a ON a.id = p.album_id
             ORDER BY p.id DESC LIMIT ' . max(1, $limit)
        );
    }

    public static function count(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM albums', [], '0');
    }
}
