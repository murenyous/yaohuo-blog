<?php
/**
 * 后台：连载书籍
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Book as BookModel;
use Throwable;

final class BookController extends AdminController
{
    public function index(): void
    {
        $books = BookModel::all();
        $this->adminView('admin/books', [
            'pageTitle'    => '连载',
            'activeMenu'   => 'books',
            'adminTitle'   => '连载',
            'adminSubtitle' => '共 ' . count($books) . ' 本书',
            'books'        => $books,
        ]);
    }

    public function edit(): void
    {
        $id = (int) get('id', 0);
        $book = $id > 0 ? BookModel::find($id) : null;
        if ($id > 0 && !$book) {
            flash('error', '书籍不存在');
            redirect(admin_url('books'));
        }
        $this->adminView('admin/book-edit', [
            'pageTitle'  => $id > 0 ? '编辑书籍' : '新建书籍',
            'activeMenu' => 'books',
            'adminTitle' => $id > 0 ? '编辑书籍' : '新建书籍',
            'book'       => $book,
            'bookId'     => $id,
            'statusMap'  => BookModel::STATUS,
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $title = trim((string) post('title', ''));
        if ($title === '') {
            flash('error', '书名不能为空');
            $this->backTo(admin_url('books/edit' . ($id ? '?id=' . $id : '')));
        }
        $status = (string) post('status', 'serial');
        if (!array_key_exists($status, BookModel::STATUS)) {
            $status = 'serial';
        }
        $data = [
            'title'      => Str::cut($title, 80),
            'author'     => Str::cut((string) post('author', ''), 30),
            'status'     => $status,
            'intro'      => (string) post('intro', ''),
            'sort'       => (int) post('sort', 0),
            'updated_at' => now(),
        ];
        $cover = $_FILES['cover'] ?? null;
        if ($cover && ($cover['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($cover, 'books');
                $data['cover'] = $img['path'];
            } catch (Throwable $e) {
                flash('error', '封面上传失败：' . $e->getMessage());
            }
        } elseif ((int) post('remove_cover', 0) === 1) {
            $data['cover'] = '';
        }

        if ($id > 0) {
            Db::update('books', $data, 'id = ?', [$id]);
            flash('success', '书籍已更新');
        } else {
            $data['created_at'] = now();
            $data['views'] = 0;
            $id = Db::insert('books', $data);
            flash('success', '书籍已创建，去添加第一章吧');
        }
        redirect(admin_url('chapters?book_id=' . $id));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            $chapterIds = array_column(Db::all('SELECT id FROM chapters WHERE book_id = ?', [$id]), 'id');
            foreach ($chapterIds as $cid) {
                Db::exec("DELETE FROM comments WHERE target_type='chapter' AND target_id=?", [(int) $cid]);
            }
            Db::exec("DELETE FROM comments WHERE target_type='book' AND target_id=?", [$id]);
            Db::delete('chapters', 'book_id = ?', [$id]);
            Db::delete('books', 'id = ?', [$id]);
            flash('success', '书籍与全部章节已删除');
        }
        redirect(admin_url('books'));
    }
}
