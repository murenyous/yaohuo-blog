<?php
/**
 * 后台仪表盘
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Models\Album;
use App\Models\Book;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Stats;
use App\Models\Tag;
use App\Models\Work;

final class DashboardController extends AdminController
{
    public function index(): void
    {
        $counts = [
            'posts'     => (int) Db::val("SELECT COUNT(*) FROM posts WHERE status='published'", [], '0'),
            'drafts'    => (int) Db::val("SELECT COUNT(*) FROM posts WHERE status='draft'", [], '0'),
            'chapters'  => Chapter::count(),
            'books'     => Book::count(),
            'albums'    => Album::count(),
            'works'     => Work::count(),
            'comments'  => Comment::total(),
            'pending'   => Comment::pendingCount(),
            'tags'      => Tag::count(),
        ];

        $this->adminView('admin/dashboard', [
            'pageTitle'      => '仪表盘',
            'activeMenu'     => 'dashboard',
            'adminTitle'     => '仪表盘',
            'adminSubtitle'  => '今天也要好好写作',
            'today'          => Stats::today(),
            'yesterday'      => Stats::yesterday(),
            'total'          => Stats::total(),
            'series'         => Stats::series(14),
            'counts'         => $counts,
            'topPosts'       => Stats::topPosts(6),
            'sources'        => Stats::sources(30),
            'devices'        => Stats::devices(30),
            'keywords'       => Stats::topKeywords(8),
            'recentComments' => Comment::recentApproved(5),
            'recentPosts'    => Db::all("SELECT id, title, status, published_at, views FROM posts ORDER BY id DESC LIMIT 5"),
        ]);
    }
}
