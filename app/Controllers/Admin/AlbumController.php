<?php
/**
 * 后台：相册与照片
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Album as AlbumModel;
use App\Models\Photo;
use RuntimeException;
use Throwable;

final class AlbumController extends AdminController
{
    public function index(): void
    {
        $albums = AlbumModel::all();
        $this->adminView('admin/albums', [
            'pageTitle'   => '相册',
            'activeMenu'  => 'albums',
            'adminTitle'  => '相册',
            'adminSubtitle' => '共 ' . count($albums) . ' 个相册',
            'albums'      => $albums,
        ]);
    }

    public function edit(): void
    {
        $id = (int) get('id', 0);
        $album = $id > 0 ? AlbumModel::find($id) : null;
        if ($id > 0 && !$album) {
            flash('error', '相册不存在');
            redirect(admin_url('albums'));
        }
        $this->adminView('admin/album-edit', [
            'pageTitle'   => $id > 0 ? '编辑相册' : '新建相册',
            'activeMenu'  => 'albums',
            'adminTitle'  => $album ? $album['title'] : '新建相册',
            'adminSubtitle' => $album ? count(AlbumModel::photos($id)) . ' 张照片' : '建好相册再上传照片',
            'album'       => $album,
            'albumId'     => $id,
            'photos'      => $id > 0 ? AlbumModel::photos($id) : [],
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $title = trim((string) post('title', ''));
        if ($title === '') {
            flash('error', '相册标题不能为空');
            $this->backTo(admin_url('albums/edit' . ($id ? '?id=' . $id : '')));
        }
        $data = [
            'title'       => Str::cut($title, 60),
            'description' => Str::cut((string) post('description', ''), 300),
            'sort'        => (int) post('sort', 0),
        ];
        $cover = $_FILES['cover'] ?? null;
        if ($cover && ($cover['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($cover, 'albums');
                $data['cover'] = $img['path'];
            } catch (Throwable $e) {
                flash('error', '封面上传失败：' . $e->getMessage());
            }
        }

        if ($id > 0) {
            Db::update('albums', $data, 'id = ?', [$id]);
        } else {
            $data['created_at'] = now();
            $id = Db::insert('albums', $data);
        }
        flash('success', '相册已保存');
        redirect(admin_url('albums/edit?id=' . $id));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            foreach (AlbumModel::photos($id) as $photo) {
                Upload::remove((string) $photo['file']);
                if (!empty($photo['thumb']) && $photo['thumb'] !== $photo['file']) {
                    Upload::remove((string) $photo['thumb']);
                }
            }
            Db::delete('photos', 'album_id = ?', [$id]);
            Db::delete('albums', 'id = ?', [$id]);
            flash('success', '相册与照片已删除');
        }
        redirect(admin_url('albums'));
    }

    public function upload(): void
    {
        $albumId = (int) post('album_id', 0);
        $album = $albumId > 0 ? AlbumModel::find($albumId) : null;
        if (!$album) {
            json_out(['ok' => false, 'message' => '相册不存在'], 404);
        }
        $files = $_FILES['files'] ?? null;
        if (!$files || !isset($files['name'])) {
            json_out(['ok' => false, 'message' => '没有选择文件'], 422);
        }
        $names = (array) $files['name'];
        $ok = 0;
        $errors = [];
        $sort = (int) Db::val('SELECT COALESCE(MAX(sort),0) FROM photos WHERE album_id = ?', [$albumId], '0');
        foreach ($names as $i => $name) {
            $single = [
                'name'     => $name,
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
            if ($single['error'] !== UPLOAD_ERR_OK) {
                continue;
            }
            try {
                $img = Upload::image($single, 'photos');
                Db::insert('photos', [
                    'album_id'  => $albumId,
                    'file'      => $img['path'],
                    'thumb'     => $img['thumb'],
                    'caption'   => '',
                    'sort'      => $sort++,
                    'created_at'=> now(),
                ]);
                $ok++;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($ok > 0 && empty($album['cover'])) {
            $first = Db::one('SELECT file FROM photos WHERE album_id = ? ORDER BY sort ASC, id ASC LIMIT 1', [$albumId]);
            if ($first) {
                Db::update('albums', ['cover' => $first['file']], 'id = ?', [$albumId]);
            }
        }
        json_out([
            'ok'      => $ok > 0,
            'count'   => $ok,
            'message' => $ok > 0 ? '已上传 ' . $ok . ' 张' : (implode('；', $errors) ?: '上传失败'),
        ]);
    }

    public function savePhoto(): void
    {
        $id = (int) post('id', 0);
        $photo = $id > 0 ? Photo::find($id) : null;
        if ($photo) {
            Db::update('photos', [
                'caption' => Str::cut((string) post('caption', ''), 120),
                'sort'    => (int) post('sort', 0),
            ], 'id = ?', [$id]);
            flash('success', '照片信息已保存');
            redirect(admin_url('albums/edit?id=' . (int) $photo['album_id']));
        }
        redirect(admin_url('albums'));
    }

    public function deletePhoto(): void
    {
        $id = (int) post('id', 0);
        $photo = $id > 0 ? Photo::find($id) : null;
        if ($photo) {
            Upload::remove((string) $photo['file']);
            if (!empty($photo['thumb']) && $photo['thumb'] !== $photo['file']) {
                Upload::remove((string) $photo['thumb']);
            }
            Db::delete('photos', 'id = ?', [$id]);
            flash('success', '照片已删除');
            redirect(admin_url('albums/edit?id=' . (int) $photo['album_id']));
        }
        redirect(admin_url('albums'));
    }
}
