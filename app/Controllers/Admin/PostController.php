<?php
/**
 * 后台：文章管理
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Markdown;
use App\Lib\Pager;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Category;
use App\Models\Post as PostModel;
use App\Models\Tag;
use Throwable;

final class PostController extends AdminController
{
    public function index(): void
    {
        $status = (string) get('status', '');
        $catId = (int) get('cat', 0);
        $kw = trim((string) get('q', ''));
        $page = max(1, (int) get('page', 1));
        $per = 20;

        $where = '1=1';
        $params = [];
        if (in_array($status, ['published', 'draft', 'private'], true)) {
            $where .= ' AND p.status = ?';
            $params[] = $status;
        }
        if ($catId > 0) {
            $where .= ' AND p.category_id = ?';
            $params[] = $catId;
        }
        if ($kw !== '') {
            $where .= ' AND (p.title LIKE ? OR p.content LIKE ?)';
            $params[] = '%' . $kw . '%';
            $params[] = '%' . $kw . '%';
        }

        $total = (int) Db::val('SELECT COUNT(*) FROM posts p WHERE ' . $where, $params, '0');
        $info = Pager::info($total, $per, $page);
        $posts = Db::all(
            'SELECT p.*, c.name AS category_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id
             WHERE ' . $where . ' ORDER BY p.is_top DESC, p.id DESC LIMIT ' . $info['per'] . ' OFFSET ' . $info['offset'],
            $params
        );

        $counts = [
            'all'       => (int) Db::val('SELECT COUNT(*) FROM posts', [], '0'),
            'published' => (int) Db::val("SELECT COUNT(*) FROM posts WHERE status='published'", [], '0'),
            'draft'     => (int) Db::val("SELECT COUNT(*) FROM posts WHERE status='draft'", [], '0'),
            'private'   => (int) Db::val("SELECT COUNT(*) FROM posts WHERE status='private'", [], '0'),
        ];

        $this->adminView('admin/posts', [
            'pageTitle'   => '文章',
            'activeMenu'  => 'posts',
            'adminTitle'  => '文章',
            'adminSubtitle' => '共 ' . $counts['all'] . ' 篇内容',
            'posts'       => $posts,
            'pager'       => Pager::links($info, (string) config('app.admin_path', 'admin') . '/posts', array_filter([
                'status' => $status, 'cat' => $catId ?: null, 'q' => $kw ?: null,
            ])),
            'pagerInfo'   => $info,
            'status'      => $status,
            'catId'       => $catId,
            'kw'          => $kw,
            'counts'      => $counts,
            'categories'  => Category::all(),
        ]);
    }

    public function edit(): void
    {
        $id = (int) get('id', 0);
        $post = null;
        if ($id > 0) {
            $post = PostModel::find($id, false);
            if (!$post) {
                flash('error', '文章不存在');
                redirect(admin_url('posts'));
            }
        }
        $tagNames = $id > 0 ? array_column(PostModel::tagsOf($id), 'name') : [];

        $this->adminView('admin/post-edit', [
            'pageTitle'  => $id > 0 ? '编辑文章' : '写文章',
            'activeMenu' => 'posts',
            'adminTitle' => $id > 0 ? '编辑文章' : '写文章',
            'adminSubtitle' => $id > 0 ? '最后更新于 ' . fmt_date($post['updated_at'], 'Y-m-d H:i') : 'Ctrl + S 保存，Ctrl + Enter 发布',
            'post'       => $post,
            'postId'     => $id,
            'tagsString' => implode(', ', $tagNames),
            'categories' => Category::all(),
            'allTags'    => Tag::hot(12),
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $title = trim((string) post('title', ''));
        if ($title === '') {
            flash('error', '标题不能为空');
            $this->backTo(admin_url('posts/edit' . ($id ? '?id=' . $id : '')));
        }

        $content = (string) post('content', '');
        $format = (string) post('format', 'markdown') === 'html' ? 'html' : 'markdown';
        $summary = trim((string) post('summary', ''));
        if ($summary === '') {
            $summary = excerpt_of(Markdown::text($content, $format), 120);
        }

        $status = (string) post('status', 'published');
        if (!in_array($status, ['published', 'draft', 'private'], true)) {
            $status = 'published';
        }
        $publishedLocal = trim((string) post('published_at', ''));
        $publishedAt = $publishedLocal !== ''
            ? date('Y-m-d H:i:s', strtotime($publishedLocal) ?: time())
            : ($status === 'published' ? now() : null);

        $data = [
            'title'         => $title,
            'summary'       => $summary,
            'content'       => $content,
            'format'        => $format,
            'category_id'   => (int) post('category_id', 0),
            'status'        => $status,
            'is_top'        => (int) post('is_top', 0) ? 1 : 0,
            'allow_comment' => (int) post('allow_comment', 0) ? 1 : 0,
            'published_at'  => $publishedAt,
            'updated_at'    => now(),
        ];

        // 封面
        $coverFile = $_FILES['cover'] ?? null;
        if ($coverFile && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($coverFile, 'covers');
                $data['cover'] = $img['path'];
            } catch (Throwable $e) {
                flash('error', '封面上传失败：' . $e->getMessage());
            }
        } elseif ((int) post('remove_cover', 0) === 1) {
            $data['cover'] = '';
        }

        if ($id > 0) {
            Db::update('posts', $data, 'id = ?', [$id]);
        } else {
            $data['created_at'] = now();
            $data['views'] = 0;
            $data['likes'] = 0;
            $id = Db::insert('posts', $data);
        }

        $this->syncTags($id, (string) post('tags', ''));

        flash('success', $status === 'published' ? '文章已发布' : '已保存为' . ($status === 'draft' ? '草稿' : '私密'));
        redirect(admin_url('posts/edit?id=' . $id));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            Db::delete('post_tags', 'post_id = ?', [$id]);
            Db::delete('posts', 'id = ?', [$id]);
            Db::exec("DELETE FROM comments WHERE target_type='post' AND target_id=?", [$id]);
            flash('success', '文章已删除');
        }
        redirect(admin_url('posts'));
    }

    public function status(): void
    {
        $id = (int) post('id', 0);
        $status = (string) post('status', 'draft');
        if ($id > 0 && in_array($status, ['published', 'draft', 'private'], true)) {
            $row = Db::one('SELECT published_at FROM posts WHERE id=?', [$id]);
            $data = ['status' => $status, 'updated_at' => now()];
            if ($status === 'published' && empty($row['published_at'])) {
                $data['published_at'] = now();
            }
            Db::update('posts', $data, 'id = ?', [$id]);
            flash('success', '状态已更新');
        }
        $this->backTo(admin_url('posts'));
    }

    public function preview(): void
    {
        $content = (string) post('content', '');
        $format = (string) post('format', 'markdown');
        $rendered = Markdown::render($content, $format === 'html' ? 'html' : 'markdown');
        json_out(['ok' => true, 'html' => $rendered['html']]);
    }

    private function syncTags(int $postId, string $raw): void
    {
        Db::delete('post_tags', 'post_id = ?', [$postId]);
        $names = preg_split('/[,，]+/u', $raw) ?: [];
        $names = array_values(array_unique(array_filter(array_map('trim', $names), static fn ($s) => $s !== '')));
        foreach ($names as $name) {
            $name = Str::cut($name, 20, '');
            $tag = Db::one('SELECT id FROM tags WHERE name = ?', [$name]);
            $tagId = $tag ? (int) $tag['id'] : Db::insert('tags', ['name' => $name, 'count' => 0, 'created_at' => now()]);
            Db::insert('post_tags', ['post_id' => $postId, 'tag_id' => $tagId]);
        }
        Db::exec('UPDATE tags SET count = (SELECT COUNT(*) FROM post_tags WHERE tag_id = tags.id)');
        Db::exec('DELETE FROM tags WHERE count = 0 AND id NOT IN (SELECT tag_id FROM post_tags)');
    }
}
