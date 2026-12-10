<?php
/**
 * 后台：编辑书籍
 */
$title = $book['title'] ?? '';
$author = $book['author'] ?? '';
$status = $book['status'] ?? 'serial';
$intro = $book['intro'] ?? '';
$sort = (int) ($book['sort'] ?? 0);
$cover = $book['cover'] ?? '';
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2"><?= $bookId > 0 ? '编辑书籍' : '新建书籍' ?></h2>
    <p class="admin-muted">封面建议竖版 3:4，简介支持 Markdown。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm" href="<?= e(admin_url('books')) ?>"><?= icon('left') ?>返回书目</a>
  </div>
</div>

<form method="post" action="<?= e(admin_url('books/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $bookId ?>">

  <div class="two-col">
    <section class="form-card">
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">书名 <em>必填</em></span>
          <input class="input" type="text" name="title" value="<?= e($title) ?>" placeholder="例如：夭获修仙记" required>
        </div>
        <div class="field-block">
          <span class="field-label">作者</span>
          <input class="input" type="text" name="author" value="<?= e($author) ?>" placeholder="笔名，留空则显示站名">
        </div>
        <div class="field-block">
          <span class="field-label">连载状态</span>
          <select class="select" name="status">
            <?php foreach ($statusMap as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-block">
          <span class="field-label">排序 <small class="admin-muted">数字越大越靠前</small></span>
          <input class="input" type="number" name="sort" value="<?= $sort ?>">
        </div>
        <div class="field-block">
          <span class="field-label">简介</span>
          <textarea class="textarea" name="intro" rows="10" placeholder="支持 Markdown：分段、引用、列表…"><?= e($intro) ?></textarea>
        </div>
      </div>
    </section>

    <section class="form-card">
      <div class="field-block">
        <span class="field-label">封面</span>
        <label class="cover-drop" for="coverInput" style="min-height:220px">
          <div id="coverPreview" style="width:100%">
            <?php if ($cover): ?>
              <img src="<?= e(upload_url($cover)) ?>" alt="">
            <?php else: ?>
              <?= icon('upload') ?><small>点击选择竖版封面</small>
            <?php endif; ?>
          </div>
        </label>
        <input id="coverInput" type="file" name="cover" accept="image/*" hidden>
        <?php if ($cover): ?>
          <label class="check-row" style="margin-top:8px"><input type="checkbox" name="remove_cover" value="1"><span>移除封面</span></label>
        <?php endif; ?>
      </div>

      <div class="form-actions" style="flex-direction:column;align-items:stretch">
        <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存</button>
        <?php if ($bookId > 0): ?>
          <a class="btn btn-outline" href="<?= e(admin_url('chapters?book_id=' . $bookId)) ?>"><?= icon('article') ?>管理章节</a>
        <?php endif; ?>
      </div>
    </section>
  </div>
</form>
