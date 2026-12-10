<?php
/**
 * 首页
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Book;
use App\Models\Chapter;
use App\Models\Post;
use App\Models\Work;

final class Home extends Controller
{
    public function index(): void
    {
        $posts = Post::paginate(9, 0);
        $books = Book::latest(3);
        $albums = Album::latest(2);
        $photos = Album::recentPhotos(6);
        $works = Work::featured(3);

        $this->view('front/home', [
            'activeNav' => 'home',
            'posts'     => $posts,
            'postTags'  => Post::tagsFor($posts),
            'books'     => $books,
            'albums'    => $albums,
            'photos'    => $photos,
            'works'     => $works,
            'stats'     => [
                'posts'    => Post::count(),
                'chapters' => Chapter::count(),
                'words'    => Book::totalWords(),
                'albums'   => Album::count(),
            ],
            'showBooks'  => (string) setting('home_show_books', '1') === '1',
            'showAlbums' => (string) setting('home_show_albums', '1') === '1',
            'showWorks'  => (string) setting('home_show_works', '1') === '1',
        ]);
    }
}
