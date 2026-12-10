<?php
/**
 * 后台：评论审核
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Pager;
use App\Lib\Str;

final class CommentController extends AdminController
{
    public function index(): void
    {
        $status = (string) get('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'spam', 'all'], true)) {
            $status = 'pending';
        }
        $page = max(1, (int) get('page', 1));
        $per = 30;

        $where = $status === 'all' ? '1=1' : 'c.status = ?';
        $params = $status === 'all' ? [] : [$status];
        $total = (int) Db::val('SELECT COUNT(*) FROM comments c WHERE ' . $where, $params, '0');
        $info = Pager::info($total, $per, $page);

        $rows = Db::all(
            "SELECT c.*,
                CASE WHEN c.target_type='chapter' THEN (SELECT title FROM chapters WHERE id=c.target_id)
                     WHEN c.target_type='book' THEN (SELECT title FROM books WHERE id=c.target_id)
                     ELSE (SELECT title FROM posts WHERE id=c.target_id) END AS target_title,
                CASE WHEN c.target_type='chapter' THEN (SELECT book_id FROM chapters WHERE id=c.target_id) ELSE 0 END AS chapter_book_id
             FROM comments c WHERE " . $where . "
             ORDER BY c.id DESC LIMIT " . $info['per'] . ' OFFSET ' . $info['offset'],
            $params
        );

        $counts = [
            'pending'  => (int) Db::val("SELECT COUNT(*) FROM comments WHERE status='pending'", [], '0'),
            'approved' => (int) Db::val("SELECT COUNT(*) FROM comments WHERE status='approved'", [], '0'),
            'spam'     => (int) Db::val("SELECT COUNT(*) FROM comments WHERE status='spam'", [], '0'),
            'all'      => (int) Db::val('SELECT COUNT(*) FROM comments', [], '0'),
        ];

        $this->adminView('admin/comments', [
            'pageTitle'   => '评论',
            'activeMenu'  => 'comments',
            'adminTitle'  => '评论审核',
            'adminSubtitle' => '待审 ' . $counts['pending'] . ' 条',
            'comments'    => $rows,
            'status'      => $status,
            'counts'      => $counts,
            'pager'       => Pager::links($info, (string) config('app.admin_path', 'admin') . '/comments', $status !== 'all' ? ['status' => $status] : []),
            'pagerInfo'   => $info,
        ]);
    }

    public function action(): void
    {
        $id = (int) post('id', 0);
        $op = (string) post('op', '');
        $comment = $id > 0 ? Db::one('SELECT * FROM comments WHERE id = ?', [$id]) : null;
        if (!$comment) {
            flash('error', '评论不存在');
            $this->backTo(admin_url('comments'));
        }

        switch ($op) {
            case 'approve':
                Db::update('comments', ['status' => 'approved'], 'id = ?', [$id]);
                flash('success', '已通过');
                break;
            case 'pending':
                Db::update('comments', ['status' => 'pending'], 'id = ?', [$id]);
                flash('success', '已转为待审');
                break;
            case 'spam':
                Db::update('comments', ['status' => 'spam'], 'id = ?', [$id]);
                flash('success', '已标记为垃圾');
                break;
            case 'delete':
                Db::delete('comments', 'id = ?', [$id]);
                flash('success', '已删除');
                break;
            case 'reply':
                $content = trim((string) post('reply', ''));
                if ($content !== '') {
                    Db::insert('comments', [
                        'target_type' => $comment['target_type'],
                        'target_id'   => (int) $comment['target_id'],
                        'parent_id'   => $id,
                        'nickname'    => (string) ($this->user['nickname'] ?? '站长'),
                        'email'       => '',
                        'website'     => '',
                        'content'     => Str::cut($content, 500, ''),
                        'ip_hash'     => 'admin',
                        'ua'          => 'admin',
                        'status'      => 'approved',
                        'created_at'  => now(),
                    ]);
                    flash('success', '回复已发布');
                }
                break;
        }
        $this->backTo(admin_url('comments'));
    }
}
