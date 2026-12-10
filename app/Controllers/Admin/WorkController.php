<?php
/**
 * 后台：作品集
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Work as WorkModel;
use Throwable;

final class WorkController extends AdminController
{
    public function index(): void
    {
        $works = WorkModel::all();
        $this->adminView('admin/works', [
            'pageTitle'   => '作品',
            'activeMenu'  => 'works',
            'adminTitle'  => '作品',
            'adminSubtitle' => '共 ' . count($works) . ' 个项目',
            'works'       => $works,
        ]);
    }

    public function edit(): void
    {
        $id = (int) get('id', 0);
        $work = $id > 0 ? WorkModel::find($id) : null;
        if ($id > 0 && !$work) {
            flash('error', '作品不存在');
            redirect(admin_url('works'));
        }
        $this->adminView('admin/work-edit', [
            'pageTitle'  => $id > 0 ? '编辑作品' : '新建作品',
            'activeMenu' => 'works',
            'adminTitle' => $id > 0 ? '编辑作品' : '新建作品',
            'work'       => $work,
            'workId'     => $id,
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $title = trim((string) post('title', ''));
        if ($title === '') {
            flash('error', '作品名不能为空');
            $this->backTo(admin_url('works'));
        }
        $data = [
            'title'       => Str::cut($title, 60),
            'summary'     => Str::cut((string) post('summary', ''), 400),
            'tech_stack'  => Str::cut((string) post('tech_stack', ''), 200),
            'url'         => Str::normalizeUrl((string) post('url', '')),
            'repo'        => Str::normalizeUrl((string) post('repo', '')),
            'is_featured' => (int) post('is_featured', 0) ? 1 : 0,
            'sort'        => (int) post('sort', 0),
        ];
        $cover = $_FILES['cover'] ?? null;
        if ($cover && ($cover['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($cover, 'works');
                $data['cover'] = $img['path'];
            } catch (Throwable $e) {
                flash('error', '封面上传失败：' . $e->getMessage());
            }
        } elseif ((int) post('remove_cover', 0) === 1) {
            $data['cover'] = '';
        }

        if ($id > 0) {
            Db::update('works', $data, 'id = ?', [$id]);
        } else {
            $data['created_at'] = now();
            Db::insert('works', $data);
        }
        flash('success', '作品已保存');
        redirect(admin_url('works'));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            Db::delete('works', 'id = ?', [$id]);
            flash('success', '作品已删除');
        }
        redirect(admin_url('works'));
    }
}
