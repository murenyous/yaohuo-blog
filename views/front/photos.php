<?php
/**
 * 相册列表
 */
?>
<div class="container page-wrap">
  <header class="page-head">
    <p class="page-eyebrow">PHOTOS</p>
    <h1 class="page-title">摄影</h1>
    <p class="page-sub"><?= count($albums) ?> 个相册</p>
  </header>

  <?php if (!$albums): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('photo') ?></div>
      <h3>还没有相册</h3>
      <p>后台 → 相册 → 新建相册，然后批量传图。</p>
    </div>
  <?php else: ?>
    <div class="album-grid">
      <?php foreach ($albums as $album): ?>
        <a class="album-card" href="<?= e(url('album/' . $album['id'])) ?>">
          <div class="album-cover">
            <?php if ($album['cover'] || $album['first_thumb']): ?>
              <img src="<?= e(upload_url($album['cover'] ?: $album['first_thumb'])) ?>" alt="<?= e($album['title']) ?>" loading="lazy">
            <?php else: ?>
              <span class="album-cover-fallback"><?= icon('photo') ?></span>
            <?php endif; ?>
            <span class="album-count"><?= (int) $album['photo_count'] ?> 张</span>
          </div>
          <div class="album-info">
            <h3><?= e($album['title']) ?></h3>
            <p><?= e($album['description'] ?: '') ?></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
