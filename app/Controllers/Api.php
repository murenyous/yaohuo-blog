<?php
/**
 * 前台小接口：点赞
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Db;

final class Api extends Controller
{
    public function like(): void
    {
        $type = (string) post('type', 'post');
        $id = (int) post('id', 0);
        if ($id <= 0 || !in_array($type, ['post', 'chapter'], true)) {
            json_out(['ok' => false, 'message' => '参数错误'], 422);
        }

        $table = $type === 'post' ? 'posts' : 'chapters';
        $row = Db::one('SELECT id, likes FROM ' . $table . ' WHERE id = ?', [$id]);
        if (!$row) {
            json_out(['ok' => false, 'message' => '内容不存在'], 404);
        }

        $cookie = 'yh_like_' . $type . '_' . $id;
        if (!empty($_COOKIE[$cookie])) {
            json_out(['ok' => true, 'liked' => true, 'likes' => (int) $row['likes']]);
        }

        Db::exec('UPDATE ' . $table . ' SET likes = likes + 1 WHERE id = ?', [$id]);
        setcookie($cookie, '1', [
            'expires'  => time() + 86400 * 365,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        json_out(['ok' => true, 'liked' => true, 'likes' => (int) $row['likes'] + 1]);
    }
}
