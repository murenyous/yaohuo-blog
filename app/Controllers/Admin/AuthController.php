<?php
/**
 * 后台登录 / 登出
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Lib\Auth;
use App\Lib\View;

final class AuthController extends Controller
{
    public function form(): void
    {
        if (Auth::check()) {
            redirect(admin_url());
        }
        View::render('admin/login', [
            'error' => '',
            'next'  => (string) get('next', ''),
            'pageTitle' => '登录',
        ], 'admin/blank');
    }

    public function login(): void
    {
        $username = trim((string) post('username', ''));
        $password = (string) post('password', '');
        $next = (string) post('next', '');

        if ($username === '' || $password === '') {
            $this->fail('请填写账号和密码', $next);
        }
        if (!Auth::attempt($username, $password)) {
            $this->fail('账号或密码不正确，或尝试过于频繁', $next);
        }
        $target = $this->safeNext($next);
        redirect($target);
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', '已退出登录');
        redirect(admin_url('login'));
    }

    private function safeNext(string $next): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        if ($next !== '' && str_starts_with($next, $base . '/')) {
            return $next;
        }
        return admin_url();
    }

    private function fail(string $message, string $next): never
    {
        flash('error', $message);
        redirect(admin_url('login' . ($next ? '?next=' . rawurlencode($next) : '')));
    }
}
