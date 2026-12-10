<?php
/**
 * 后台：友链 + 友链申请审核
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\LinkChecker;
use App\Lib\Mailer;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Link as LinkModel;
use App\Models\LinkRequest;
use Throwable;

final class LinkController extends AdminController
{
    public function index(): void
    {
        $tab = (string) get('tab', 'links') === 'requests' ? 'requests' : 'links';
        $editId = (int) get('edit', 0);

        $this->adminView('admin/links', [
            'pageTitle'    => '友链',
            'activeMenu'   => 'links',
            'adminTitle'   => '友链',
            'adminSubtitle' => '共 ' . count(LinkModel::all()) . ' 个友链 · ' . LinkRequest::pendingCount() . ' 条待审',
            'tab'          => $tab,
            'links'        => LinkModel::all(),
            'editing'      => $editId > 0 ? LinkModel::find($editId) : null,
            'requests'     => LinkRequest::recent(100),
            'pendingCount' => LinkRequest::pendingCount(),
            'mailReady'    => Mailer::configured(),
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $name = trim((string) post('name', ''));
        $url = Str::normalizeUrl((string) post('url', ''));
        if ($name === '' || $url === '') {
            flash('error', '名称和网址都要填');
            redirect(admin_url('links'));
        }
        $data = [
            'name'        => Str::cut($name, 30),
            'url'         => Str::cut($url, 255),
            'description' => Str::cut((string) post('description', ''), 200),
            'sort'        => (int) post('sort', 0),
            'status'      => (int) post('status', 0) ? 1 : 0,
        ];

        // 头像：优先用链接，其次上传
        $avatarUrl = trim((string) post('avatar_url', ''));
        if ($avatarUrl !== '' && filter_var($avatarUrl, FILTER_VALIDATE_URL)) {
            $data['avatar'] = Str::cut($avatarUrl, 255);
        } else {
            $avatar = $_FILES['avatar'] ?? null;
            if ($avatar && ($avatar['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                try {
                    $img = Upload::image($avatar, 'links');
                    $data['avatar'] = $img['path'];
                } catch (Throwable $e) {
                    flash('error', '头像上传失败：' . $e->getMessage());
                }
            }
        }

        if ($id > 0) {
            Db::update('links', $data, 'id = ?', [$id]);
            flash('success', '友链已更新');
        } else {
            $data['created_at'] = now();
            Db::insert('links', $data);
            flash('success', '友链已添加');
        }
        redirect(admin_url('links'));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            Db::delete('links', 'id = ?', [$id]);
            flash('success', '友链已删除');
        }
        redirect(admin_url('links'));
    }

    public function approve(): void
    {
        $id = (int) post('id', 0);
        $linkId = LinkRequest::approve($id);
        if ($linkId === null) {
            flash('error', '申请不存在或已处理');
        } else {
            flash('success', '已通过，友链现在前台可见');
        }
        redirect(admin_url('links?tab=requests'));
    }

    public function reject(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            LinkRequest::reject($id);
            flash('success', '已拒绝该申请');
        }
        redirect(admin_url('links?tab=requests'));
    }

    public function deleteRequest(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            LinkRequest::remove($id);
            flash('success', '申请记录已删除');
        }
        redirect(admin_url('links?tab=requests'));
    }

    public function recheck(): void
    {
        $id = (int) post('id', 0);
        $req = LinkRequest::find($id);
        if (!$req) {
            flash('error', '申请不存在');
            redirect(admin_url('links?tab=requests'));
        }
        $check = LinkChecker::check((string) $req['backlink_url']);
        LinkRequest::setCheck($id, $check['result'], $check['note']);
        $label = ['found' => '已检测到贵站链接', 'notfound' => '未检测到贵站链接', 'error' => '检测失败：' . $check['note']][$check['result']] ?? '';
        flash($check['result'] === 'found' ? 'success' : 'error', $label);
        redirect(admin_url('links?tab=requests'));
    }
}
