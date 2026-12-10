<?php
/**
 * 后台：章节管理 / 批量导入
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Markdown;
use App\Lib\Str;
use App\Lib\Upload;
use App\Models\Book as BookModel;
use App\Models\Chapter as ChapterModel;
use RuntimeException;
use Throwable;
use ZipArchive;

final class ChapterController extends AdminController
{
    public function index(): void
    {
        $bookId = (int) get('book_id', 0);
        $books = BookModel::all();
        if ($bookId <= 0 && $books) {
            $bookId = (int) $books[0]['id'];
        }
        $book = $bookId > 0 ? BookModel::find($bookId) : null;
        $chapters = $bookId > 0 ? ChapterModel::forBook($bookId, false) : [];

        $this->adminView('admin/chapters', [
            'pageTitle'   => '章节管理',
            'activeMenu'  => 'books',
            'adminTitle'  => $book ? '《' . $book['title'] . '》章节' : '章节管理',
            'adminSubtitle' => $book ? '共 ' . count($chapters) . ' 章 · ' . num_short((int) $book['words']) . ' 字' : '先创建一本书',
            'books'       => $books,
            'book'        => $book,
            'bookId'      => $bookId,
            'chapters'    => $chapters,
        ]);
    }

    public function edit(): void
    {
        $id = (int) get('id', 0);
        $chapter = null;
        $bookId = (int) get('book_id', 0);
        if ($id > 0) {
            $chapter = ChapterModel::find($id);
            if (!$chapter) {
                flash('error', '章节不存在');
                redirect(admin_url('chapters'));
            }
            $bookId = (int) $chapter['book_id'];
        }
        $book = $bookId > 0 ? BookModel::find($bookId) : null;
        if (!$book) {
            flash('error', '请先选择书籍');
            redirect(admin_url('books'));
        }

        $this->adminView('admin/chapter-edit', [
            'pageTitle'  => $id > 0 ? '编辑章节' : '写章节',
            'activeMenu' => 'books',
            'adminTitle' => $id > 0 ? '编辑章节' : '写新章节',
            'adminSubtitle' => '《' . $book['title'] . '》',
            'chapter'    => $chapter,
            'chapterId'  => $id,
            'book'       => $book,
            'nextSort'   => $this->nextSort($bookId),
        ]);
    }

    public function save(): void
    {
        $id = (int) post('id', 0);
        $bookId = (int) post('book_id', 0);
        $title = trim((string) post('title', ''));
        $content = (string) post('content', '');
        $status = (string) post('status', 'published') === 'draft' ? 'draft' : 'published';
        $sort = (int) post('sort', 0);

        if ($title === '') {
            flash('error', '章节标题不能为空');
            $this->backTo(admin_url('chapters?book_id=' . $bookId));
        }
        if ($bookId <= 0 || !BookModel::find($bookId)) {
            flash('error', '书籍不存在');
            redirect(admin_url('books'));
        }

        $data = [
            'book_id'      => $bookId,
            'title'        => Str::cut($title, 120),
            'content'      => $content,
            'word_count'   => Str::countWords(Markdown::text($content)),
            'status'       => $status,
            'sort'         => $sort > 0 ? $sort : $this->nextSort($bookId),
            'updated_at'   => now(),
        ];
        if ($status === 'published') {
            $data['published_at'] = $id > 0 ? (Db::val('SELECT published_at FROM chapters WHERE id=?', [$id]) ?: now()) : now();
        }

        if ($id > 0) {
            Db::update('chapters', $data, 'id = ?', [$id]);
            flash('success', '章节已保存');
        } else {
            $data['created_at'] = now();
            $data['views'] = 0;
            $id = Db::insert('chapters', $data);
            flash('success', '章节已发布');
        }
        Db::exec('UPDATE books SET updated_at = ? WHERE id = ?', [now(), $bookId]);

        if ((int) post('continue', 0) === 1) {
            redirect(admin_url('chapters/edit?book_id=' . $bookId));
        }
        redirect(admin_url('chapters?book_id=' . $bookId));
    }

    public function delete(): void
    {
        $id = (int) post('id', 0);
        $chapter = $id > 0 ? ChapterModel::find($id) : null;
        if ($chapter) {
            Db::exec("DELETE FROM comments WHERE target_type='chapter' AND target_id=?", [$id]);
            Db::delete('chapters', 'id = ?', [$id]);
            flash('success', '章节已删除');
            redirect(admin_url('chapters?book_id=' . (int) $chapter['book_id']));
        }
        redirect(admin_url('chapters'));
    }

    /** 批量导入 txt / zip */
    public function import(): void
    {
        $bookId = (int) post('book_id', 0);
        if ($bookId <= 0 || !BookModel::find($bookId)) {
            flash('error', '书籍不存在');
            redirect(admin_url('books'));
        }
        $file = $_FILES['file'] ?? null;
        if (!$file) {
            flash('error', '请选择要导入的文件');
            redirect(admin_url('chapters?book_id=' . $bookId));
        }
        try {
            $tmp = Upload::temp($file, ['txt', 'md', 'zip']);
            $items = $this->parseFile($tmp, (string) ($file['name'] ?? ''));
            if (!$items) {
                throw new RuntimeException('没有解析到任何章节');
            }
            $sort = $this->nextSort($bookId);
            $count = 0;
            foreach ($items as $item) {
                $content = trim($item['content']);
                if ($content === '') {
                    continue;
                }
                Db::insert('chapters', [
                    'book_id'      => $bookId,
                    'title'        => Str::cut($item['title'], 120),
                    'content'      => $content,
                    'word_count'   => Str::countWords(Markdown::text($content)),
                    'sort'         => $sort++,
                    'status'       => 'published',
                    'views'        => 0,
                    'published_at' => now(),
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
                $count++;
            }
            Db::exec('UPDATE books SET updated_at = ? WHERE id = ?', [now(), $bookId]);
            @unlink($tmp);
            flash('success', '成功导入 ' . $count . ' 个章节');
        } catch (Throwable $e) {
            flash('error', '导入失败：' . $e->getMessage());
        }
        redirect(admin_url('chapters?book_id=' . $bookId));
    }

    /** 拖拽排序 */
    public function sort(): void
    {
        $bookId = (int) post('book_id', 0);
        $order = (string) post('order', '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $order))));
        $i = 1;
        foreach ($ids as $cid) {
            Db::update('chapters', ['sort' => $i], 'id = ? AND book_id = ?', [$cid, $bookId]);
            $i++;
        }
        json_out(['ok' => true, 'count' => count($ids)]);
    }

    private function nextSort(int $bookId): int
    {
        return ((int) Db::val('SELECT COALESCE(MAX(sort),0) FROM chapters WHERE book_id = ?', [$bookId], '0')) + 1;
    }

    /** @return array<int,array{title:string,content:string}> */
    private function parseFile(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'zip') {
            return $this->parseZip($path);
        }
        $text = (string) file_get_contents($path);
        return $this->parseText($text, pathinfo($originalName, PATHINFO_FILENAME));
    }

    private function parseZip(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('无法读取 zip 文件');
        }
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['txt', 'md'], true) || str_contains($name, '__MACOSX')) {
                continue;
            }
            $files[$name] = (string) $zip->getFromIndex($i);
        }
        $zip->close();
        if (!$files) {
            throw new RuntimeException('zip 里没有 .txt 或 .md 文件');
        }
        ksort($files, SORT_NATURAL);
        $items = [];
        foreach ($files as $name => $content) {
            $title = pathinfo($name, PATHINFO_FILENAME);
            $title = preg_replace('/^\d+[\s._-]*/u', '', $title) ?: $title;
            $items[] = ['title' => $title, 'content' => $content];
        }
        return $items;
    }

    private function parseText(string $text, string $fallbackTitle): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $pattern = '/^\s*(第[0-9零一二三四五六七八九十百千两]+[章回节]{1}[^\n]{0,50}|序章[^\n]{0,50}|楔子[^\n]{0,50}|卷[0-9零一二三四五六七八九十百千]+[^\n]{0,50})\s*$/u';
        $items = [];
        $current = null;
        foreach ($lines as $line) {
            if (preg_match($pattern, $line, $m)) {
                if ($current !== null) {
                    $items[] = $current;
                }
                $current = ['title' => trim($m[1]), 'content' => ''];
                continue;
            }
            if ($current === null) {
                $current = ['title' => $fallbackTitle ?: '第一章', 'content' => ''];
            }
            $current['content'] .= $line . "\n";
        }
        if ($current !== null) {
            $items[] = $current;
        }
        return $items;
    }
}
