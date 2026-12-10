<?php
/**
 * 后台：章节列表
 */
$adminBase = (string) config('app.admin_path', 'admin');
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2"><?= $book ? e($book['title']) : '章节' ?></h2>
    <p class="admin-muted">拖动左侧手柄可以调整章节顺序。</p>
  </div>
  <div class="admin-actions">
    <?php if ($book): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(admin_url('chapters/edit?book_id=' . $bookId)) ?>"><?= icon('plus') ?>写新章节</a>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= e(admin_url('books')) ?>"><?= icon('left') ?>书目</a>
  </div>
</div>

<div class="filter-bar">
  <form class="filter-form" method="get" action="<?= e(admin_url('chapters')) ?>" style="display:flex;gap:8px;align-items:center">
    <select class="select" name="book_id" data-auto-submit>
      <?php foreach ($books as $b): ?>
        <option value="<?= (int) $b['id'] ?>" <?= (int) $b['id'] === $bookId ? 'selected' : '' ?>><?= e($b['title']) ?>（<?= (int) $b['chapter_count'] ?> 章）</option>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if ($book): ?>
    <form method="post" action="<?= e(admin_url('chapters/import')) ?>" enctype="multipart/form-data" class="import-form" style="margin-left:auto;display:flex;gap:8px;align-items:center">
      <?= csrf_field() ?>
      <input type="hidden" name="book_id" value="<?= (int) $bookId ?>">
      <label class="btn btn-sm" style="cursor:pointer">
        <?= icon('upload') ?><span id="importFileName">批量导入 txt / zip</span>
        <input type="file" name="file" accept=".txt,.md,.zip" hidden style="display:none" onchange="document.getElementById('importFileName').textContent=this.files[0]?.name||'批量导入 txt / zip'">
      </label>
      <button class="btn btn-sm btn-tonal" type="submit">开始导入</button>
    </form>
  <?php endif; ?>
</div>

<?php if (!$book): ?>
  <div class="empty-block"><?= icon('book') ?><p>还没有书籍，先去<a class="panel-link" href="<?= e(admin_url('books/edit')) ?>">新建一本</a>。</p></div>
<?php elseif (!$chapters): ?>
  <div class="empty-block"><?= icon('article') ?><p>这本书还没有章节，点「写新章节」或批量导入。</p></div>
<?php else: ?>
  <ul class="sortable-list" data-sortable data-book="<?= (int) $bookId ?>" data-endpoint="<?= e(admin_url('chapters/sort')) ?>">
    <?php foreach ($chapters as $i => $ch): ?>
      <li class="sortable-item" draggable="true" data-id="<?= (int) $ch['id'] ?>">
        <span class="drag-handle" title="拖动排序">⠿</span>
        <span class="sort-no"><?= $i + 1 ?></span>
        <div class="sort-main">
          <a class="sort-title" href="<?= e(admin_url('chapters/edit?id=' . $ch['id'])) ?>"><?= e($ch['title']) ?></a>
          <span class="admin-muted"><?= e(num_short((int) $ch['word_count'])) ?> 字 · <?= (int) $ch['views'] ?> 阅读 · <?= e(fmt_date($ch['published_at'] ?: $ch['created_at'], 'Y-m-d')) ?></span>
        </div>
        <span class="status-pill <?= $ch['status'] === 'published' ? 'is-live' : 'is-draft' ?>"><?= $ch['status'] === 'published' ? '已发布' : '草稿' ?></span>
        <div class="row-actions">
          <?php if ($ch['status'] === 'published'): ?>
            <a class="icon-btn-sm" href="<?= e(url('book/' . $bookId . '/' . $ch['id'] . '.html')) ?>" target="_blank" title="查看"><?= icon('eye') ?></a>
          <?php endif; ?>
          <a class="icon-btn-sm" href="<?= e(admin_url('chapters/edit?id=' . $ch['id'])) ?>" title="编辑"><?= icon('edit') ?></a>
          <form method="post" action="<?= e(admin_url('chapters/delete')) ?>" class="inline-form" data-confirm="删除章节「<?= e($ch['title']) ?>」？">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $ch['id'] ?>">
            <button class="icon-btn-sm is-danger" type="submit" title="删除"><?= icon('trash') ?></button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <p class="admin-muted" style="margin-top:12px">共 <?= count($chapters) ?> 章。拖拽后自动保存顺序。</p>
<?php endif; ?>
