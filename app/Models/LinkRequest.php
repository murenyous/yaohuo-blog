<?php
/**
 * 友链申请
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class LinkRequest
{
    public static function pendingCount(): int
    {
        return (int) Db::val("SELECT COUNT(*) FROM link_requests WHERE status='pending'", [], '0');
    }

    public static function pending(): array
    {
        return Db::all("SELECT * FROM link_requests WHERE status='pending' ORDER BY id DESC");
    }

    public static function recent(int $limit = 50): array
    {
        return Db::all('SELECT * FROM link_requests ORDER BY id DESC LIMIT ' . max(1, $limit));
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM link_requests WHERE id = ?', [$id]);
    }

    public static function create(array $data): int
    {
        return Db::insert('link_requests', $data);
    }

    /** URL 已经存在（正式友链或待审申请） */
    public static function duplicate(string $url): bool
    {
        $url = rtrim($url, '/');
        $a = Db::val('SELECT COUNT(*) FROM links WHERE TRIM(TRAILING "/" FROM url) = ?', [$url], '0');
        if ((int) $a > 0) {
            return true;
        }
        $b = Db::val("SELECT COUNT(*) FROM link_requests WHERE TRIM(TRAILING '/' FROM url) = ? AND status='pending'", [$url], '0');
        return (int) $b > 0;
    }

    public static function setCheck(int $id, string $result, string $note): void
    {
        Db::update('link_requests', [
            'check_result' => $result,
            'check_note'   => mb_substr($note, 0, 200),
        ], 'id = ?', [$id]);
    }

    /** 通过：写入正式友链并标记 */
    public static function approve(int $id): ?int
    {
        $req = self::find($id);
        if (!$req || $req['status'] !== 'pending') {
            return null;
        }
        $sort = (int) Db::val('SELECT COALESCE(MAX(sort),0) FROM links', [], '0') + 1;
        $linkId = Db::insert('links', [
            'name'        => $req['name'],
            'url'         => $req['url'],
            'avatar'      => $req['avatar'],
            'description' => $req['description'],
            'sort'        => $sort,
            'status'      => 1,
            'created_at'  => now(),
        ]);
        Db::update('link_requests', [
            'status'      => 'approved',
            'reviewed_at' => now(),
        ], 'id = ?', [$id]);
        return $linkId;
    }

    public static function reject(int $id): void
    {
        Db::update('link_requests', ['status' => 'rejected', 'reviewed_at' => now()], 'id = ?', [$id]);
    }

    public static function remove(int $id): void
    {
        Db::delete('link_requests', 'id = ?', [$id]);
    }
}
