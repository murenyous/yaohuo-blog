<?php
/**
 * 章节阅读
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Markdown;
use App\Models\Book as BookModel;
use App\Models\Chapter as ChapterModel;
use App\Models\Comment;

final class Chapter extends Controller
{
    public function show(string $bookId, string $cid): void
    {
        $chapter = ChapterModel::find((int) $cid);
        if (!$chapter || (int) $chapter['book_id'] !== (int) $bookId || $chapter['status'] !== 'published') {
            abort(404, '章节不存在');
        }
        $book = BookModel::find((int) $bookId);
        if (!$book) {
            abort(404, '这本书不存在');
        }

        $this->countViewOnce('chapter_' . $chapter['id'], static fn () => ChapterModel::incrementViews((int) $chapter['id']));

        $rendered = Markdown::render((string) $chapter['content'], 'markdown');
        [$prev, $next] = ChapterModel::prevNext($chapter);
        $chapters = ChapterModel::forBook((int) $book['id']);
        $comments = Comment::tree(Comment::approved((int) $chapter['id'], 'chapter'));

        $this->view('front/chapter', [
            'activeNav'    => 'books',
            'bodyClass'    => 'reader-mode',
            'pageTitle'    => $chapter['title'] . ' · ' . $book['title'],
            'pageDesc'     => excerpt_of(Markdown::text((string) $chapter['content']), 120),
            'book'         => $book,
            'chapter'      => $chapter,
            'contentHtml'  => $rendered['html'],
            'chapters'     => $chapters,
            'prev'         => $prev,
            'next'         => $next,
            'comments'     => $comments,
            'commentCount' => Comment::countFor((int) $chapter['id'], 'chapter'),
            'canComment'   => (string) setting('comment_mode', 'approve') !== 'closed',
        ]);
    }
}
