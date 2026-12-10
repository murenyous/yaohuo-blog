<?php
/**
 * 归档
 */
?>
<div class="container page-wrap">
  <header class="page-head">
    <p class="page-eyebrow">ARCHIVE</p>
    <h1 class="page-title">归档</h1>
    <p class="page-sub">一共 <?= count($months) ?> 个月份的记录</p>
  </header>

  <?php if ($month !== '' && $posts): ?>
    <p class="archive-back"><a class="text-btn" href="<?= e(url('archive')) ?>"><?= icon('left') ?>全部归档</a></p>
    <div class="archive-list">
      <?php foreach ($posts as $p): ?>
        <a class="archive-item" href="<?= e(url('post/' . $p['id'] . '.html')) ?>">
          <time><?= e(fmt_date($p['published_at'], 'm月d日')) ?></time>
          <span class="archive-title"><?= e($p['title']) ?></span>
          <span class="archive-meta"><?= (int) $p['views'] ?> 次阅读</span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php elseif ($months): ?>
    <div class="archive-months">
      <?php foreach ($months as $m): ?>
        <a class="archive-month" href="<?= e(url('archive?m=' . $m['ym'])) ?>">
          <span class="archive-month-date"><?= e($m['ym']) ?></span>
          <span class="archive-month-count"><?= (int) $m['total'] ?> 篇</span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('clock') ?></div>
      <h3>还没有文章</h3>
      <p>发布第一篇文章后，这里会自动生成时间线。</p>
    </div>
  <?php endif; ?>
</div>
