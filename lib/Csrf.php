<?php
/**
 * CSRF 防护
 */
declare(strict_types=1);

namespace App\Lib;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(16));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function check(): void
    {
        $sent = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $known = (string) ($_SESSION['_csrf'] ?? '');
        if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
            abort(419, '安全令牌校验失败');
        }
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }
}
