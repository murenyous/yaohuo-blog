<?php
/**
 * 作品集
 */
declare(strict_types=1);

namespace App\Models;

use App\Lib\Db;

final class Work
{
    public static function all(): array
    {
        return Db::all('SELECT * FROM works ORDER BY sort DESC, id DESC');
    }

    public static function featured(int $limit = 4): array
    {
        return Db::all('SELECT * FROM works WHERE is_featured = 1 ORDER BY sort DESC, id DESC LIMIT ' . max(1, $limit));
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM works WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int) Db::val('SELECT COUNT(*) FROM works', [], '0');
    }

    /** "Vue · TypeScript · Node" => ['Vue','TypeScript','Node'] */
    public static function techList(?string $stack): array
    {
        $stack = trim((string) $stack);
        if ($stack === '') {
            return [];
        }
        $parts = preg_split('/[,，\/|]+/u', $stack) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
    }
}
