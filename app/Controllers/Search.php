<?php
/**
 * 站内搜索
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Pager;
use App\Lib\Str;
use App\Models\Chapter;
use App\Models\Post;
use App\Models\Stats;
use App\Models\Tag;

final class Search extends Controller
{
    public function index(): void
    {
        $keyword = trim((string) get('q', ''));
        $keyword = Str::cut($keyword, 40, '');
        $page = max(1, (int) get('page', 1));
        $per = 9;

        $posts = [];
        $chapters = [];
        $info = Pager::info(0, $per, 1);

        if ($keyword !== '') {
            Stats::logSearch($keyword);
            $total = Post::searchCount($keyword);
            $info = Pager::info($total, $per, $page);
            $posts = Post::search($keyword, $info['per'], $info['offset']);

            $like = '%' . $keyword . '%';
            $chapters = \App\Lib\Db::all(
                "SELECT c.id, c.title, c.book_id, b.title AS book_title, c.word_count
                 FROM chapters c JOIN books b ON b.id = c.book_id
                 WHERE c.status='published' AND (c.title LIKE ? OR c.content LIKE ?)
                 ORDER BY c.id DESC LIMIT 12",
                [$like, $like]
            );
        }

        $this->view('front/search', [
            'activeNav' => 'search',
            'pageTitle' => $keyword !== '' ? '搜索：' . $keyword : '搜索',
            'keyword'   => $keyword,
            'posts'     => $posts,
            'postTags'  => Post::tagsFor($posts),
            'chapters'  => $chapters,
            'pager'     => Pager::links($info, 'search', ['q' => $keyword]),
            'pagerInfo' => $info,
            'hotTags'   => Tag::hot(12),
        ]);
    }
}
