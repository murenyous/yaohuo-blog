<?php
/**
 * 评论提交
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\Str;
use App\Models\Chapter;
use App\Models\Comment as CommentModel;
use App\Models\Post;

final class Comment extends Controller
{
    public function store(): void
    {
        $mode = (string) setting('comment_mode', 'approve');
        if ($mode === 'closed') {
            $this->fail('评论已关闭');
        }
        if ($mode === 'login' && !Auth::check()) {
            $this->fail('请先登录后再评论');
        }

        // 蜜罐
        if (trim((string) post('hp_url', '')) !== '') {
            $this->fail('提交失败，请重试');
        }

        $type = (string) post('target_type', 'post');
        if (!in_array($type, ['post', 'chapter', 'book'], true)) {
            $this->fail('评论对象不正确');
        }
        $targetId = (int) post('target_id', 0);

        $nickname = trim((string) post('nickname', ''));
        $email    = trim((string) post('email', ''));
        $website  = trim((string) post('website', ''));
        $content  = trim((string) post('content', ''));

        if ($nickname === '' || mb_strlen($nickname, 'UTF-8') > 20) {
            $this->fail('请填写昵称（20 字以内）');
        }
        if (mb_strlen($content, 'UTF-8') < 2) {
            $this->fail('评论内容太短了');
        }
        if (mb_strlen($content, 'UTF-8') > 2000) {
            $this->fail('评论内容不能超过 2000 字');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('邮箱格式不正确');
        }
        if ($website !== '') {
            $website = Str::normalizeUrl($website);
            if (!filter_var($website, FILTER_VALIDATE_URL)) {
                $this->fail('网址格式不正确');
            }
        }

        $exists = match ($type) {
            'post'    => Post::find($targetId),
            'chapter' => Chapter::find($targetId),
            'book'    => Db::one('SELECT id FROM books WHERE id = ?', [$targetId]),
            default   => null,
        };
        if (!$exists) {
            $this->fail('评论对象不存在');
        }

        $ipHash = substr(hash_hmac('sha256', Auth::ip(), (string) config('secret', 'yh')), 0, 32);
        $recent = (int) Db::val(
            'SELECT COUNT(*) FROM comments WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 60 SECOND)',
            [$ipHash],
            '0'
        );
        if ($recent >= 2) {
            $this->fail('评论太频繁了，休息一下再发吧');
        }

        $status = $mode === 'open' ? 'approved' : 'pending';

        $parentId = (int) post('parent_id', 0);
        if ($parentId > 0) {
            $parent = Db::one('SELECT id, target_type, target_id FROM comments WHERE id = ? AND status = ?', [$parentId, 'approved']);
            if (!$parent || (int) $parent['target_id'] !== $targetId || $parent['target_type'] !== $type) {
                $parentId = 0;
            }
        }

        CommentModel::create([
            'target_type' => $type,
            'target_id'   => $targetId,
            'parent_id'   => $parentId,
            'nickname'    => $nickname,
            'email'       => $email,
            'website'     => $website,
            'content'     => $content,
            'ip_hash'     => $ipHash,
            'ua'          => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
            'status'      => $status,
            'created_at'  => now(),
        ]);

        $message = $status === 'approved' ? '评论成功，谢谢分享！' : '评论已提交，等待审核后显示。';
        flash('success', $message);

        if ($status === 'pending') {
            try {
                \App\Lib\Mailer::notifyComment([
                    'nickname' => $nickname,
                    'content'  => $content,
                ]);
            } catch (\Throwable) {
            }
        }

        $back = $this->backUrl($type, $targetId);
        if (is_ajax()) {
            json_out(['ok' => true, 'message' => $message, 'pending' => $status === 'pending']);
        }
        redirect($back);
    }

    private function backUrl(string $type, int $id): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $base = (string) config('app.url', '');
        if ($ref !== '' && $base !== '' && str_starts_with($ref, $base)) {
            return $ref;
        }
        return match ($type) {
            'chapter' => url('book/0/' . $id . '.html'),
            default   => url('post/' . $id . '.html'),
        };
    }

    private function fail(string $message): never
    {
        if (is_ajax()) {
            json_out(['ok' => false, 'message' => $message], 422);
        }
        flash('error', $message);
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        redirect($ref !== '' ? $ref : '/');
    }
}
