<?php
/**
 * 文章：列表 / 分类 / 标签 / 详情 / 归档
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Markdown;
use App\Lib\Pager;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post as PostModel;
use App\Models\Tag;

final class Post extends Controller
{
    public function index(): void
    {
        $per = $this->perPage();
        $total = PostModel::count();
        $info = Pager::info($total, $per, (int) get('page', 1));
        $posts = PostModel::paginate($info['per'], $info['offset']);

        $this->view('front/posts', [
            'activeNav'  => 'posts',
            'pageTitle'  => '全部文章',
            'heading'    => '全部文章',
            'subheading' => '共 ' . $total . ' 篇 · 慢慢写，慢慢读',
            'posts'      => $posts,
            'postTags'   => PostModel::tagsFor($posts),
            'pager'      => Pager::links($info, 'posts'),
            'pagerInfo'  => $info,
            'categories' => Category::all(),
            'hotTags'    => Tag::hot(16),
            'basePath'   => 'posts',
        ]);
    }

    public function category(string $id): void
    {
        $cat = Category::find((int) $id);
        if (!$cat) {
            abort(404, '分类不存在');
        }
        $per = $this->perPage();
        $total = PostModel::count('p.category_id = ?', [(int) $cat['id']]);
        $info = Pager::info($total, $per, (int) get('page', 1));
        $posts = PostModel::paginate($info['per'], $info['offset'], 'p.category_id = ?', [(int) $cat['id']]);

        $this->view('front/posts', [
            'activeNav'   => 'posts',
            'pageTitle'   => $cat['name'],
            'heading'     => $cat['name'],
            'subheading'  => ($cat['description'] ?: '该分类下的全部文章') . ' · 共 ' . $total . ' 篇',
            'posts'       => $posts,
            'postTags'    => PostModel::tagsFor($posts),
            'pager'       => Pager::links($info, 'category/' . $cat['id']),
            'pagerInfo'   => $info,
            'categories'  => Category::all(),
            'hotTags'     => Tag::hot(16),
            'basePath'    => 'category/' . $cat['id'],
            'currentCat'  => (int) $cat['id'],
        ]);
    }

    public function tag(string $id): void
    {
        $tag = Tag::find((int) $id);
        if (!$tag) {
            abort(404, '标签不存在');
        }
        $per = $this->perPage();
        $total = PostModel::count('p.id IN (SELECT post_id FROM post_tags WHERE tag_id = ?)', [(int) $tag['id']]);
        $info = Pager::info($total, $per, (int) get('page', 1));
        $posts = PostModel::paginate($info['per'], $info['offset'], 'p.id IN (SELECT post_id FROM post_tags WHERE tag_id = ?)', [(int) $tag['id']]);

        $this->view('front/posts', [
            'activeNav'  => 'posts',
            'pageTitle'  => '标签：' . $tag['name'],
            'heading'    => '# ' . $tag['name'],
            'subheading' => '共 ' . $total . ' 篇相关文章',
            'posts'      => $posts,
            'postTags'   => PostModel::tagsFor($posts),
            'pager'      => Pager::links($info, 'tag/' . $tag['id']),
            'pagerInfo'  => $info,
            'categories' => Category::all(),
            'hotTags'    => Tag::hot(16),
            'basePath'   => 'tag/' . $tag['id'],
        ]);
    }

    public function show(string $id): void
    {
        $post = PostModel::find((int) $id);
        if (!$post) {
            abort(404, '文章不存在或已隐藏');
        }
        $this->countViewOnce('post_' . $post['id'], static fn () => PostModel::incrementViews((int) $post['id']));

        $rendered = Markdown::render((string) $post['content'], (string) $post['format']);
        $tags = PostModel::tagsOf((int) $post['id']);
        [$prev, $next] = PostModel::prevNext($post);
        $comments = Comment::tree(Comment::approved((int) $post['id'], 'post'));

        $summary = (string) $post['summary'];
        if ($summary === '') {
            $summary = excerpt_of(Markdown::text((string) $post['content'], (string) $post['format']), 120);
        }

        $this->view('front/post', [
            'activeNav'   => 'posts',
            'backUrl'     => url('posts'),
            'pageHeading' => '文章',
            'bodyClass'   => 'has-article-bar',
            'pageTitle'   => $post['title'],
            'pageDesc'    => $summary,
            'ogImage'     => $post['cover'] ? upload_url($post['cover']) : '',
            'post'        => $post,
            'contentHtml' => $rendered['html'],
            'toc'         => $rendered['toc'],
            'tags'        => $tags,
            'prev'        => $prev,
            'next'        => $next,
            'related'     => PostModel::related($post, 3),
            'comments'    => $comments,
            'commentCount'=> Comment::countFor((int) $post['id'], 'post'),
            'canComment'  => (int) $post['allow_comment'] === 1 && (string) setting('comment_mode', 'approve') !== 'closed',
        ]);
    }

    public function archive(): void
    {
        $months = PostModel::archiveMonths();
        $month = trim((string) get('m', ''));
        $posts = [];
        if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $posts = PostModel::archiveMonth($month);
        }

        $this->view('front/archive', [
            'activeNav'   => 'archive',
            'pageTitle'   => '归档',
            'pageHeading' => '归档',
            'months'      => $months,
            'month'       => $month,
            'posts'       => $posts,
        ]);
    }
}
