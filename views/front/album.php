<?php
/**
 * 相册详情
 */
?>
<div class="container page-wrap">
  <nav class="crumbs"><a href="<?= e(url('photos')) ?>"><?= icon('left') ?>返回摄影</a></nav>
  <header class="page-head">
    <h1 class="page-title"><?= e($album['title']) ?></h1>
    <p class="page-sub"><?= (int) count($photos) ?> 张照片<?= $album['description'] ? ' · ' . e($album['description']) : '' ?></p>
  </header>

  <?php if (!$photos): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('photo') ?></div>
      <h3>这个相册还没有照片</h3>
      <p>去后台拖几张进来吧。</p>
    </div>
  <?php else: ?>
    <div class="masonry">
      <?php foreach ($photos as $photo): ?>
        <a class="masonry-item" href="<?= e(upload_url($photo['file'])) ?>"
           data-lightbox data-caption="<?= e($photo['caption']) ?>">
          <img src="<?= e(upload_url($photo['thumb'] ?: $photo['file'])) ?>" alt="<?= e($photo['caption']) ?>" loading="lazy" decoding="async">
          <?php if ($photo['caption']): ?><span class="masonry-caption"><?= e($photo['caption']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
