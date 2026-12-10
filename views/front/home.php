<?php
/**
 * 首页
 * @var array $posts
 * @var array $postTags
 * @var array $books
 * @var array $albums
 * @var array $photos
 * @var array $works
 * @var array $stats
 */
?>
<section class="hero">
  <div class="hero-inner container">
    <div class="hero-blob" aria-hidden="true"></div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="hero-main">
      <p class="hero-eyebrow">HELLO · 欢迎光临</p>
      <h1 class="hero-name"><?= e($siteName) ?></h1>
      <p class="hero-sub"><?= e($siteSubtitle ?: '记录想法，连载故事。') ?></p>

      <?php if ($social): ?>
        <div class="hero-social">
          <?php foreach ($social as $s): ?>
            <a class="social-chip" href="<?= e($s['url']) ?>" target="_blank" rel="noopener">
              <?= icon($s['icon'] ?? 'link') ?><span><?= e($s['name']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="hero-actions">
        <a class="btn btn-primary" href="<?= e(url('posts')) ?>"><?= icon('article') ?>读文章</a>
        <a class="btn btn-tonal" href="<?= e(url('books')) ?>"><?= icon('book') ?>逛书架</a>
      </div>
    </div>

    <div class="hero-side">
      <img class="hero-avatar" src="<?= e($siteAvatar) ?>" alt="<?= e($siteName) ?>" width="168" height="168">
      <div class="hero-stats">
        <div class="stat"><span class="stat-num"><?= e(num_short($stats['posts'])) ?></span><span class="stat-label">篇文章</span></div>
        <div class="stat"><span class="stat-num"><?= e(num_short($stats['chapters'])) ?></span><span class="stat-label">个章节</span></div>
        <div class="stat"><span class="stat-num"><?= e(num_short($stats['words'])) ?></span><span class="stat-label">字连载</span></div>
      </div>
    </div>
  </div>
</section>

<div class="container home-body">

  <section class="section">
    <header class="section-head">
      <div>
        <h2 class="section-title">最新文章</h2>
        <p class="section-sub">想到哪写到哪</p>
      </div>
      <a class="section-link" href="<?= e(url('posts')) ?>">全部文章<?= icon('right') ?></a>
    </header>

    <?php if (!$posts): ?>
      <div class="empty-state">
        <div class="empty-icon"><?= icon('article') ?></div>
        <h3>还没有文章</h3>
        <p>进入后台 → 文章 → 写第一篇，这里就会热闹起来。</p>
      </div>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($posts as $i => $post): ?>
          <?= \App\Lib\View::fetch('front/partials/post-card', ['post' => $post, 'tags' => $postTags[(int) $post['id']] ?? []]) ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <?php if ($showBooks && $books): ?>
    <section class="section">
      <header class="section-head">
        <div>
          <h2 class="section-title">小说连载</h2>
          <p class="section-sub">一章一章，慢慢更新</p>
        </div>
        <a class="section-link" href="<?= e(url('books')) ?>">全部书目<?= icon('right') ?></a>
      </header>
      <div class="book-strip">
        <?php foreach ($books as $book): ?>
          <a class="book-strip-item" href="<?= e(url('book/' . $book['id'])) ?>">
            <div class="book-cover book-cover-sm">
              <?php if ($book['cover']): ?>
                <img src="<?= e(upload_url($book['cover'])) ?>" alt="" loading="lazy">
              <?php else: ?>
                <span class="book-cover-fallback"><?= e(mb_substr($book['title'], 0, 2, 'UTF-8')) ?></span>
              <?php endif; ?>
            </div>
            <div class="book-strip-info">
              <h3><?= e($book['title']) ?></h3>
              <p class="book-strip-meta"><?= e(App\Models\Book::STATUS[$book['status']] ?? '连载中') ?> · <?= (int) $book['chapter_count'] ?> 章 · <?= e(num_short((int) $book['words'])) ?> 字</p>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($showAlbums && $photos): ?>
    <section class="section">
      <header class="section-head">
        <div>
          <h2 class="section-title">摄影</h2>
          <p class="section-sub">随手拍下的光</p>
        </div>
        <a class="section-link" href="<?= e(url('photos')) ?>">全部相册<?= icon('right') ?></a>
      </header>
      <div class="photo-mosaic">
        <?php foreach ($photos as $i => $photo): ?>
          <a class="photo-tile photo-tile-<?= $i % 4 ?>" href="<?= e(url('album/' . $photo['album_id'])) ?>" aria-label="<?= e($photo['caption'] ?: $photo['album_title']) ?>">
            <img src="<?= e(upload_url($photo['thumb'] ?: $photo['file'])) ?>" alt="<?= e($photo['caption']) ?>" loading="lazy">
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($showWorks && $works): ?>
    <section class="section">
      <header class="section-head">
        <div>
          <h2 class="section-title">作品</h2>
          <p class="section-sub">做过的一些东西</p>
        </div>
        <a class="section-link" href="<?= e(url('works')) ?>">全部作品<?= icon('right') ?></a>
      </header>
      <div class="work-grid">
        <?php foreach ($works as $work): ?>
          <a class="work-card" href="<?= e($work['url'] ?: url('works')) ?>" <?= $work['url'] ? 'target="_blank" rel="noopener"' : '' ?>>
            <div class="work-cover">
              <?php if ($work['cover']): ?>
                <img src="<?= e(upload_url($work['cover'])) ?>" alt="" loading="lazy">
              <?php else: ?>
                <span class="work-cover-fallback"><?= e(mb_substr($work['title'], 0, 1, 'UTF-8')) ?></span>
              <?php endif; ?>
            </div>
            <div class="work-body">
              <h3><?= e($work['title']) ?></h3>
              <p><?= e($work['summary']) ?></p>
              <div class="chips">
                <?php foreach (array_slice(App\Models\Work::techList($work['tech_stack']), 0, 4) as $tech): ?>
                  <span class="chip chip-sm"><?= e($tech) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="home-cta">
    <div class="home-cta-inner">
      <h2>想聊两句？</h2>
      <p>邮件、QQ，或者直接在文章下留言。</p>
      <a class="btn btn-primary" href="<?= e(url('about')) ?>">关于我<?= icon('right') ?></a>
    </div>
  </section>

</div>
