<?php
/**
 * 作品集
 */
?>
<div class="container page-wrap">
  <header class="page-head">
    <p class="page-eyebrow">WORKS</p>
    <h1 class="page-title">作品</h1>
    <p class="page-sub"><?= count($works) ?> 个项目 · 代码与设计</p>
  </header>

  <?php if (!$works): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('work') ?></div>
      <h3>还没有作品</h3>
      <p>后台 → 作品 → 添加项目，封面、技术栈、链接都能填。</p>
    </div>
  <?php else: ?>
    <div class="works-grid">
      <?php foreach ($works as $work): ?>
        <article class="work-item">
          <div class="work-item-cover">
            <?php if ($work['cover']): ?>
              <img src="<?= e(upload_url($work['cover'])) ?>" alt="<?= e($work['title']) ?>" loading="lazy">
            <?php else: ?>
              <span class="work-cover-fallback"><?= e(mb_substr($work['title'], 0, 1, 'UTF-8')) ?></span>
            <?php endif; ?>
          </div>
          <div class="work-item-body">
            <div class="work-item-head">
              <h3><?= e($work['title']) ?></h3>
              <?php if ((int) $work['is_featured'] === 1): ?><span class="badge badge-primary">精选</span><?php endif; ?>
            </div>
            <p class="work-item-desc"><?= e($work['summary']) ?></p>
            <div class="chips">
              <?php foreach (App\Models\Work::techList($work['tech_stack']) as $tech): ?>
                <span class="chip chip-sm"><?= e($tech) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="work-item-links">
              <?php if ($work['url']): ?>
                <a class="btn btn-sm btn-primary" href="<?= e($work['url']) ?>" target="_blank" rel="noopener">访问<?= icon('right') ?></a>
              <?php endif; ?>
              <?php if ($work['repo']): ?>
                <a class="btn btn-sm btn-outline" href="<?= e($work['repo']) ?>" target="_blank" rel="noopener">源码</a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
