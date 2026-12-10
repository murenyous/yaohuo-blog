<?php
/**
 * 书籍详情
 */
?>
<div class="container page-wrap">
  <nav class="crumbs"><a href="<?= e(url('books')) ?>"><?= icon('left') ?>返回书架</a></nav>

  <header class="book-hero">
    <div class="book-hero-cover">
      <?php if ($book['cover']): ?>
        <img src="<?= e(upload_url($book['cover'])) ?>" alt="<?= e($book['title']) ?>">
      <?php else: ?>
        <span class="book-cover-fallback"><?= e(mb_substr($book['title'], 0, 2, 'UTF-8')) ?></span>
      <?php endif; ?>
    </div>
    <div class="book-hero-main">
      <div class="chips">
        <span class="badge badge-primary"><?= e(App\Models\Book::STATUS[$book['status']] ?? '连载中') ?></span>
        <?php if ($book['author']): ?><span class="chip chip-sm"><?= e($book['author']) ?></span><?php endif; ?>
      </div>
      <h1 class="page-title"><?= e($book['title']) ?></h1>
      <p class="book-hero-meta"><?= (int) $book['chapter_count'] ?> 章 · <?= e(num_short((int) $book['words'])) ?> 字 · <?= e(num_short((int) $book['views'])) ?> 次阅读</p>
      <div class="book-hero-actions">
        <?php if ($first): ?>
          <a class="btn btn-primary" href="<?= e(url('book/' . $book['id'] . '/' . $first['id'] . '.html')) ?>"><?= icon('book') ?>开始阅读</a>
        <?php endif; ?>
        <?php if ($chapters): ?>
          <?php $last = end($chapters); ?>
          <a class="btn btn-tonal" href="<?= e(url('book/' . $book['id'] . '/' . $last['id'] . '.html')) ?>">最新一章</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php if (trim((string) $book['intro']) !== ''): ?>
    <section class="card book-intro">
      <h2 class="section-title">简介</h2>
      <div class="prose"><?= $introHtml ?></div>
    </section>
  <?php endif; ?>

  <section class="card">
    <header class="section-head">
      <div><h2 class="section-title">目录</h2><p class="section-sub">共 <?= count($chapters) ?> 章</p></div>
    </header>
    <?php if (!$chapters): ?>
      <p class="empty-inline">还没有可阅读的章节。</p>
    <?php else: ?>
      <ol class="chapter-list">
        <?php foreach ($chapters as $i => $ch): ?>
          <li>
            <a class="chapter-item" href="<?= e(url('book/' . $book['id'] . '/' . $ch['id'] . '.html')) ?>">
              <span class="chapter-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <span class="chapter-name"><?= e($ch['title']) ?></span>
              <span class="chapter-meta"><?= e(num_short((int) $ch['word_count'])) ?> 字</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>

  <?php \App\Lib\View::partial('front/partials/comments', [
      'comments'     => $comments,
      'commentCount' => $commentCount,
      'targetType'   => 'book',
      'targetId'     => (int) $book['id'],
      'canComment'   => $canComment,
  ]); ?>
</div>
