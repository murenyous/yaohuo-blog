<?php
/**
 * 管理员认证
 */
declare(strict_types=1);

namespace App\Lib;

use Throwable;

final class Auth
{
    private static ?array $cached = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cached;
        }
        self::$loaded = true;
        $id = (int) ($_SESSION['uid'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        try {
            $row = Db::one('SELECT id, username, nickname, avatar, email, role FROM users WHERE id=?', [$id]);
        } catch (Throwable) {
            $row = null;
        }
        if (!$row) {
            unset($_SESSION['uid']);
            return null;
        }
        self::$cached = $row;
        return $row;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    /** 登录失败次数（10 分钟窗口） */
    private static function tooManyAttempts(string $username): bool
    {
        try {
            $count = (int) Db::val(
                "SELECT COUNT(*) FROM login_attempts WHERE attempted_at > (NOW() - INTERVAL 10 MINUTE) AND (username=? OR ip=?)",
                [$username, self::ip()],
                '0'
            );
        } catch (Throwable) {
            return false;
        }
        return $count >= 6;
    }

    public static function attempt(string $username, string $password): bool
    {
        if (self::tooManyAttempts($username)) {
            return false;
        }
        $user = Db::one('SELECT * FROM users WHERE username=? LIMIT 1', [$username]);
        $ok = $user && password_verify($password, (string) $user['password']);
        if (!$ok) {
            try {
                Db::insert('login_attempts', ['ip' => self::ip(), 'username' => mb_substr($username, 0, 60), 'attempted_at' => now()]);
            } catch (Throwable) {
            }
            return false;
        }
        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        self::$loaded = false;
        self::$cached = null;
        try {
            Db::update('users', ['last_login_at' => now(), 'last_login_ip' => self::ip()], 'id=?', [(int) $user['id']]);
            Db::exec('DELETE FROM login_attempts WHERE username=? OR ip=?', [(string) $user['username'], self::ip()]);
        } catch (Throwable) {
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        self::$loaded = false;
        self::$cached = null;
    }

    /** 后台守卫 */
    public static function guard(): array
    {
        $user = self::user();
        if ($user === null) {
            $next = $_SERVER['REQUEST_URI'] ?? '';
            redirect(admin_url('login' . ($next ? '?next=' . rawurlencode($next) : '')));
        }
        return $user;
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
