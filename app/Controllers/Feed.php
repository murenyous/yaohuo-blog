<?php
/**
 * RSS 与 Sitemap
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Db;
use App\Models\Chapter;
use App\Models\Post;

final class Feed
{
    public function rss(): void
    {
        $posts = Post::paginate(20, 0);
        $siteName = (string) setting('site_name', '夭获博客');
        $desc = (string) setting('site_description', '');
        $self = url('rss.xml');
        $home = url('/');

        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n";
        echo '<channel>' . "\n";
        echo '<title>' . htmlspecialchars($siteName, ENT_XML1) . '</title>' . "\n";
        echo '<link>' . htmlspecialchars($home, ENT_XML1) . '</link>' . "\n";
        echo '<description>' . htmlspecialchars($desc, ENT_XML1) . '</description>' . "\n";
        echo '<language>zh-CN</language>' . "\n";
        echo '<lastBuildDate>' . date(DATE_RSS) . '</lastBuildDate>' . "\n";
        echo '<atom:link href="' . htmlspecialchars($self, ENT_XML1) . '" rel="self" type="application/rss+xml"/>' . "\n";
        foreach ($posts as $post) {
            $link = url('post/' . $post['id'] . '.html');
            $summary = (string) $post['summary'] !== '' ? (string) $post['summary'] : mb_substr(strip_tags((string) $post['content']), 0, 200);
            $ts = strtotime((string) ($post['published_at'] ?? $post['created_at']));
            echo "<item>\n";
            echo '<title>' . htmlspecialchars((string) $post['title'], ENT_XML1) . "</title>\n";
            echo '<link>' . htmlspecialchars($link, ENT_XML1) . "</link>\n";
            echo '<guid isPermaLink="true">' . htmlspecialchars($link, ENT_XML1) . "</guid>\n";
            echo '<pubDate>' . date(DATE_RSS, $ts ?: time()) . "</pubDate>\n";
            echo '<description><![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $summary) . "]]></description>\n";
            echo "</item>\n";
        }
        echo '</channel>' . "\n" . '</rss>';
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Disallow: /" . trim((string) config('app.admin_path', 'admin'), '/') . "/\n";
        echo "Disallow: /storage/\n";
        echo "Disallow: /install.php\n";
        echo "\nSitemap: " . url('sitemap.xml') . "\n";
        exit;
    }

    public function sitemap(): void
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => url('posts'), 'priority' => '0.9'],
            ['loc' => url('books'), 'priority' => '0.8'],
            ['loc' => url('photos'), 'priority' => '0.7'],
            ['loc' => url('works'), 'priority' => '0.7'],
            ['loc' => url('about'), 'priority' => '0.5'],
            ['loc' => url('links'), 'priority' => '0.5'],
        ];

        $posts = Db::all("SELECT id, updated_at FROM posts WHERE status='published' ORDER BY id DESC LIMIT 5000");
        foreach ($posts as $row) {
            $urls[] = [
                'loc'        => url('post/' . $row['id'] . '.html'),
                'lastmod'    => date('c', strtotime((string) $row['updated_at']) ?: time()),
                'priority'   => '0.8',
            ];
        }
        $books = Db::all('SELECT id, updated_at FROM books ORDER BY id DESC');
        foreach ($books as $row) {
            $urls[] = ['loc' => url('book/' . $row['id']), 'lastmod' => date('c', strtotime((string) $row['updated_at']) ?: time()), 'priority' => '0.7'];
        }
        $chapters = Db::all("SELECT id, book_id, published_at FROM chapters WHERE status='published' ORDER BY id DESC LIMIT 5000");
        foreach ($chapters as $row) {
            $urls[] = [
                'loc'      => url('book/' . $row['book_id'] . '/' . $row['id'] . '.html'),
                'lastmod'  => date('c', strtotime((string) $row['published_at']) ?: time()),
                'priority' => '0.6',
            ];
        }

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '<url><loc>' . htmlspecialchars((string) $u['loc'], ENT_XML1) . '</loc>';
            if (!empty($u['lastmod'])) {
                echo '<lastmod>' . htmlspecialchars((string) $u['lastmod'], ENT_XML1) . '</lastmod>';
            }
            echo '<priority>' . ($u['priority'] ?? '0.5') . '</priority></url>' . "\n";
        }
        echo '</urlset>';
        exit;
    }
}
