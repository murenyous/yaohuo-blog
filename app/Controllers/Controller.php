<?php
/**
 * 控制器基类：共享视图数据、权限守卫
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Settings;
use App\Lib\Site;
use App\Lib\View;

abstract class Controller
{
    /** 前台渲染 */
    protected function view(string $template, array $data = [], string $layout = 'front/layout'): void
    {
        $data += Site::context();
        View::render($template, $data, $layout);
    }

    protected function requireAuth(): array
    {
        return Auth::guard();
    }

    protected function perPage(int $fallback = 10): int
    {
        $n = (int) Settings::get('per_page', (string) $fallback);
        return max(3, min(50, $n ?: $fallback));
    }

    /** 仅当前会话第一次访问时计数，避免刷新灌水 */
    protected function countViewOnce(string $key, callable $increment): void
    {
        $sessionKey = 'viewed_' . $key;
        if (!empty($_SESSION[$sessionKey])) {
            return;
        }
        $_SESSION[$sessionKey] = 1;
        $increment();
    }
}
