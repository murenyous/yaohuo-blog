<?php
/**
 * 连载：书架与书籍详情
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Markdown;
use App\Models\Book as BookModel;
use App\Models\Chapter as ChapterModel;
use App\Models\Comment;

final class Book extends Controller
{
    public function index(): void
    {
        $books = BookModel::all();
        $totalWords = array_sum(array_map(static fn ($b) => (int) $b['words'], $books));

        $this->view('front/books', [
            'activeNav' => 'books',
            'pageTitle' => '小说连载',
            'books'     => $books,
            'totalWords' => $totalWords,
        ]);
    }

    public function show(string $id): void
    {
        $book = BookModel::find((int) $id);
        if (!$book) {
            abort(404, '这本书不存在');
        }
        $chapters = ChapterModel::forBook((int) $book['id']);
        $first = $chapters[0] ?? null;
        $intro = Markdown::render((string) $book['intro'], 'markdown');
        $comments = Comment::tree(Comment::approved((int) $book['id'], 'book'));

        $this->view('front/book', [
            'activeNav'   => 'books',
            'backUrl'     => url('books'),
            'pageHeading' => '连载',
            'pageTitle'   => $book['title'],
            'pageDesc'    => excerpt_of(Markdown::text((string) $book['intro']), 120),
            'ogImage'     => $book['cover'] ? upload_url($book['cover']) : '',
            'book'        => $book,
            'chapters'    => $chapters,
            'first'       => $first,
            'introHtml'   => $intro['html'],
            'comments'    => $comments,
            'commentCount'=> Comment::countFor((int) $book['id'], 'book'),
            'canComment'  => (string) setting('comment_mode', 'approve') !== 'closed',
        ]);
    }
}
