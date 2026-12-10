<?php
/**
 * 后台控制器基类
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Lib\Auth;
use App\Lib\View;
use App\Models\Comment;
use App\Models\LinkRequest;

abstract class AdminController extends Controller
{
    protected array $user;

    public function __construct()
    {
        $this->user = Auth::guard();
    }

    /** @param array<string,mixed> $data */
    protected function adminView(string $template, array $data = []): void
    {
        $data += [
            'user'           => $this->user,
            'adminTitle'     => '',
            'adminSubtitle'  => '',
            'activeMenu'     => '',
            'pendingComments'=> $this->safePending(),
            'adminNav'       => $this->navItems(),
            'pageTitle'      => '',
            'bodyClass'      => 'admin',
        ];
        View::render($template, $data, 'admin/layout');
    }

    private function safePending(): int
    {
        try {
            return Comment::pendingCount();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array<int,array{key:string,label:string,icon:string,url:string,badge?:int}> */
    protected function navItems(): array
    {
        $pending = $this->safePending();
        $pendingLinks = 0;
        try {
            $pendingLinks = LinkRequest::pendingCount();
        } catch (\Throwable) {
        }
        return [
            ['key' => 'dashboard', 'label' => '仪表盘', 'icon' => 'home', 'url' => admin_url()],
            ['key' => 'posts',     'label' => '文章',   'icon' => 'article', 'url' => admin_url('posts')],
            ['key' => 'books',     'label' => '连载',   'icon' => 'book', 'url' => admin_url('books')],
            ['key' => 'albums',    'label' => '相册',   'icon' => 'photo', 'url' => admin_url('albums')],
            ['key' => 'works',     'label' => '作品',   'icon' => 'work', 'url' => admin_url('works')],
            ['key' => 'taxonomy',  'label' => '分类标签', 'icon' => 'tag', 'url' => admin_url('categories')],
            ['key' => 'comments',  'label' => '评论',   'icon' => 'comment', 'url' => admin_url('comments'), 'badge' => $pending],
            ['key' => 'links',     'label' => '友链',   'icon' => 'link', 'url' => admin_url('links'), 'badge' => $pendingLinks],
            ['key' => 'settings',  'label' => '站点设置', 'icon' => 'settings', 'url' => admin_url('settings')],
            ['key' => 'backup',    'label' => '备份',   'icon' => 'download', 'url' => admin_url('backup')],
        ];
    }

    protected function backTo(string $fallback): never
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '' && str_starts_with($ref, (string) config('app.url', ''))) {
            redirect($ref);
        }
        redirect($fallback);
    }
}
