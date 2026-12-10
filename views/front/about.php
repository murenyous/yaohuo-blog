<?php
/**
 * 关于
 */
?>
<div class="container page-wrap about-wrap">
  <header class="about-head">
    <img class="about-avatar" src="<?= e($siteAvatar) ?>" alt="<?= e($siteName) ?>" width="112" height="112">
    <h1 class="page-title"><?= e($siteName) ?></h1>
    <p class="about-sub"><?= e($siteSubtitle) ?></p>
    <?php if ($social): ?>
      <div class="hero-social">
        <?php foreach ($social as $s): ?>
          <a class="social-chip" href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><?= icon($s['icon'] ?? 'link') ?><span><?= e($s['name']) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </header>

  <div class="card about-card">
    <?php if (trim($html) === ''): ?>
      <p class="empty-inline">还没有写关于页。后台 → 站点设置 → 关于页可以编辑。</p>
    <?php else: ?>
      <div class="prose"><?= $html ?></div>
    <?php endif; ?>
  </div>

  <div class="about-links">
    <a class="btn btn-tonal" href="<?= e(url('posts')) ?>"><?= icon('article') ?>看看文章</a>
    <a class="btn btn-outline" href="<?= e(url('rss.xml')) ?>"><?= icon('rss') ?>订阅 RSS</a>
  </div>
</div>
