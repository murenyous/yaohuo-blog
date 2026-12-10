<?php
/**
 * 后台：书籍列表
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">连载书目</h2>
    <p class="admin-muted">每本书下面挂章节，读者按章阅读。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('books/edit')) ?>"><?= icon('plus') ?>新建书籍</a>
  </div>
</div>

<?php if (!$books): ?>
  <div class="empty-block">
    <?= icon('book') ?>
    <p>还没有书。点「新建书籍」，填个书名就能开始连载。</p>
  </div>
<?php else: ?>
  <div class="book-admin-grid">
    <?php foreach ($books as $book): ?>
      <article class="book-admin-card">
        <div class="book-admin-cover">
          <?php if ($book['cover']): ?>
            <img src="<?= e(upload_url($book['cover'])) ?>" alt="">
          <?php else: ?>
            <span><?= e(mb_substr($book['title'], 0, 2, 'UTF-8')) ?></span>
          <?php endif; ?>
        </div>
        <div class="book-admin-body">
          <div class="book-admin-head">
            <h3><?= e($book['title']) ?></h3>
            <span class="status-pill <?= $book['status'] === 'serial' ? 'is-live' : '' ?>"><?= e(App\Models\Book::STATUS[$book['status']] ?? $book['status']) ?></span>
          </div>
          <p class="admin-muted"><?= (int) $book['chapter_count'] ?> 章 · <?= e(num_short((int) $book['words'])) ?> 字 · <?= (int) $book['views'] ?> 阅读</p>
          <p class="admin-muted"><?= e($book['author'] ?: '未署名') ?> · 排序 <?= (int) $book['sort'] ?></p>
          <div class="book-admin-actions">
            <a class="btn btn-sm btn-primary" href="<?= e(admin_url('chapters?book_id=' . $book['id'])) ?>"><?= icon('article') ?>章节</a>
            <a class="btn btn-sm" href="<?= e(admin_url('books/edit?id=' . $book['id'])) ?>"><?= icon('edit') ?>编辑</a>
            <a class="btn btn-sm" href="<?= e(url('book/' . $book['id'])) ?>" target="_blank"><?= icon('eye') ?>预览</a>
            <form method="post" action="<?= e(admin_url('books/delete')) ?>" class="inline-form" data-confirm="删除《<?= e($book['title']) ?>》及全部章节？">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
              <button class="icon-btn-sm is-danger" type="submit" title="删除"><?= icon('trash') ?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
