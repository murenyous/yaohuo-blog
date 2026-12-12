<?php
/**
 * 书架
 */
$totalChapters = 0;
foreach ($books as $__b) {
    $totalChapters += (int) $__b['chapter_count'];
}
?>
<div class="container page-wrap">
  <header class="page-head books-head">
    <p class="page-eyebrow">SERIAL</p>
    <h1 class="page-title">小说连载</h1>
    <p class="page-sub">
      <?= count($books) ?> 本书 · <?= (int) $totalChapters ?> 章 · 共 <?= e(num_short($totalWords)) ?> 字
    </p>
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
        <article class="book-card">
          <a class="book-cover" href="<?= e(url('book/' . $book['id'])) ?>" aria-label="<?= e($book['title']) ?>">
            <?php if ($book['cover']): ?>
              <img src="<?= e(upload_url($book['cover'])) ?>" alt="<?= e($book['title']) ?>" loading="lazy">
            <?php else: ?>
              <span class="book-cover-fallback"><?= e(mb_substr($book['title'], 0, 2, 'UTF-8')) ?></span>
            <?php endif; ?>
            <span class="book-status" data-status="<?= (int) $book['status'] ?>"><?= e(App\Models\Book::STATUS[$book['status']] ?? '连载中') ?></span>
          </a>
          <div class="book-info">
            <h3 class="book-title"><a href="<?= e(url('book/' . $book['id'])) ?>"><?= e($book['title']) ?></a></h3>
            <p class="book-meta">
              <?= e($book['author'] ?: $siteName) ?> · <?= (int) $book['chapter_count'] ?> 章 · <?= e(num_short((int) $book['words'])) ?> 字
            </p>
            <p class="book-desc"><?= e(excerpt_of($book['intro'], 72)) ?></p>
            <div class="book-foot">
              <span class="book-updated">
                <?php if (!empty($book['updated_at'])): ?>更新于 <?= e(fmt_date($book['updated_at'], 'm.d')) ?><?php else: ?>&nbsp;<?php endif; ?>
              </span>
              <a class="book-more" href="<?= e(url('book/' . $book['id'])) ?>">开始阅读 <?= icon('right') ?></a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
