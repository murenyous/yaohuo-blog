<?php
/**
 * 后台：编辑章节
 */
$title = $chapter['title'] ?? '';
$content = $chapter['content'] ?? '';
$sort = (int) ($chapter['sort'] ?? $nextSort);
$status = $chapter['status'] ?? 'published';
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">《<?= e($book['title']) ?>》<?= $chapterId > 0 ? '编辑章节' : '写新章节' ?></h2>
    <p class="admin-muted">纯文本写作，段落之间空一行即可。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm" href="<?= e(admin_url('chapters?book_id=' . (int) $book['id'])) ?>"><?= icon('left') ?>章节列表</a>
  </div>
</div>

<form id="chapterForm" method="post" action="<?= e(admin_url('chapters/save')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $chapterId ?>">
  <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">

  <div class="chapter-layout">
    <div class="chapter-main">
      <div class="form-card" style="padding:18px 22px">
        <input class="editor-title-input" type="text" name="title" value="<?= e($title) ?>" placeholder="章节标题，例如：第一章 破屋里的老头" required>
      </div>
      <div class="form-card" style="padding:0">
        <textarea id="chapterContent" class="chapter-textarea" name="content" spellcheck="false" placeholder="正文从这里开始…"><?= e($content) ?></textarea>
      </div>
      <div class="editor-foot">
        <span id="chapterCount" class="admin-muted">0 字</span>
        <span class="admin-muted">Ctrl + S 保存</span>
      </div>
    </div>

    <aside class="chapter-side">
      <div class="form-card">
        <div class="field-block">
          <span class="field-label">状态</span>
          <select class="select" name="status">
            <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>发布</option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>草稿</option>
          </select>
        </div>
        <div class="field-block" style="margin-top:12px">
          <span class="field-label">章节序号</span>
          <input class="input" type="number" name="sort" value="<?= $sort ?>" min="1">
        </div>
      </div>

      <div class="form-actions" style="margin:0;padding:0;border:0;flex-direction:column;align-items:stretch">
        <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存章节</button>
        <button class="btn btn-tonal" type="submit" name="continue" value="1">保存并写下一章</button>
        <?php if ($chapterId > 0 && $status === 'published'): ?>
          <a class="btn btn-outline" href="<?= e(url('book/' . (int) $book['id'] . '/' . $chapterId . '.html')) ?>" target="_blank"><?= icon('eye') ?>查看前台</a>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</form>

<script>
(function () {
  var ta = document.getElementById('chapterContent');
  var counter = document.getElementById('chapterCount');
  function update() {
    var text = (ta.value || '').replace(/\s+/g, ' ').trim();
    counter.textContent = text.length + ' 字 · 约 ' + Math.max(1, Math.ceil(text.length / 400)) + ' 分钟';
  }
  ta.addEventListener('input', update);
  update();
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
      e.preventDefault();
      document.getElementById('chapterForm').submit();
    }
  });
})();
</script>
