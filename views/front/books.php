<?php
/**
 * 书架
 */
?>
<div class="container page-wrap">
  <header class="page-head">
    <p class="page-eyebrow">SERIAL</p>
    <h1 class="page-title">小说连载</h1>
    <p class="page-sub"><?= count($books) ?> 本书 · 共 <?= e(num_short($totalWords)) ?> 字</p>
  </header>

  <?php if (!$books): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('book') ?></div>
      <h3>书架还空着</h3>
      <p>后台 → 连载 → 新建一本书，然后一章章传上去。</p>
    </div>
  <?php else: ?>
    <div class="book-grid">
      <?php foreach ($books as $book): ?>
        <a class="book-card" href="<?= e(url('book/' . $book['id'])) ?>">
          <div class="book-cover">
            <?php if ($book['cover']): ?>
              <img src="<?= e(upload_url($book['cover'])) ?>" alt="<?= e($book['title']) ?>" loading="lazy">
            <?php else: ?>
              <span class="book-cover-fallback"><?= e(mb_substr($book['title'], 0, 2, 'UTF-8')) ?></span>
            <?php endif; ?>
            <span class="book-status"><?= e(App\Models\Book::STATUS[$book['status']] ?? '连载中') ?></span>
          </div>
          <div class="book-info">
            <h3 class="book-title"><?= e($book['title']) ?></h3>
            <p class="book-meta"><?= e($book['author'] ?: $siteName) ?> · <?= (int) $book['chapter_count'] ?> 章 · <?= e(num_short((int) $book['words'])) ?> 字</p>
            <p class="book-desc"><?= e(excerpt_of($book['intro'], 56)) ?></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
