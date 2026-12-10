<?php
/**
 * 友链 + 申请
 */
$backlinkText = "网站名：" . $backlink['name'] . "\n"
    . "网站：" . $backlink['url'] . "\n"
    . "网站图标：" . $backlink['avatar'] . "\n"
    . "网站介绍：" . $backlink['desc'];
$siteHref = str_contains($backlink['url'], '://') ? $backlink['url'] : 'https://' . $backlink['url'];
?>
<div class="container page-wrap">
  <header class="page-head links-head">
    <div>
      <p class="page-eyebrow">FRIENDS</p>
      <h1 class="page-title">友链</h1>
      <?php if ($intro): ?><p class="page-sub"><?= e($intro) ?></p><?php endif; ?>
    </div>
    <a class="btn btn-primary" href="#apply"><?= icon('plus') ?>申请友链</a>
  </header>

  <?php if (!$links): ?>
    <div class="empty-state">
      <div class="empty-icon"><?= icon('link') ?></div>
      <h3>还没有友链</h3>
      <p>成为第一个朋友吧，填一下下面的申请表。</p>
    </div>
  <?php else: ?>
    <div class="links-grid">
      <?php foreach ($links as $link): ?>
        <a class="link-card" href="<?= e($link['url']) ?>" target="_blank" rel="noopener">
          <span class="link-avatar">
            <span class="link-avatar-fallback"><?= e(mb_substr($link['name'], 0, 1, 'UTF-8')) ?></span>
            <?php if ($link['avatar']): ?>
              <img src="<?= e(upload_url($link['avatar'])) ?>" alt="" loading="lazy" onerror="this.remove()">
            <?php endif; ?>
          </span>
          <span class="link-body">
            <strong><?= e($link['name']) ?></strong>
            <small><?= e($link['description'] ?: parse_url($link['url'], PHP_URL_HOST)) ?></small>
          </span>
          <?= icon('right') ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="link-apply" id="apply">
    <header class="section-head">
      <div>
        <h2 class="section-title">申请友链</h2>
        <p class="section-sub">先加本站，再提交申请；审核通过后自动出现在上方。</p>
      </div>
    </header>

    <div class="link-apply-grid">
      <div class="card link-info-card">
        <p class="field-label">本站友链信息</p>
        <div class="link-info-head">
          <img src="<?= e($backlink['avatar']) ?>" alt="" width="56" height="56">
          <div>
            <strong><?= e($backlink['name']) ?></strong>
            <a class="link-info-url" href="<?= e($siteHref) ?>" target="_blank" rel="noopener"><?= e($backlink['url']) ?></a>
          </div>
        </div>
        <p class="link-info-desc"><?= e($backlink['desc']) ?></p>
        <button class="btn btn-tonal btn-sm" type="button" data-copy-text="<?= e($backlinkText) ?>">
          <?= icon('link') ?>复制友链信息
        </button>

        <ol class="link-steps">
          <li>在你的网站加一条指向本站的友链</li>
          <li>填下面的表单，附上你「友链页」的地址</li>
          <li>我会点开检查，通过后自动展示</li>
        </ol>
        <?php if ($autoCheck): ?>
          <p class="field-hint">提交时会自动访问你填的友链页，检查是否包含 <code><?= e($backlink['url']) ?></code></p>
        <?php endif; ?>
        <?php if (!$mailReady): ?>
          <p class="field-hint">站长还没配置邮件通知，审核可能慢一点。</p>
        <?php endif; ?>
      </div>

      <form class="card link-form" method="post" action="<?= e(url('links/apply')) ?>">
        <?= csrf_field() ?>
        <div class="hp-field" aria-hidden="true">
          <label>别填这个<input type="text" name="hp_url" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="form-grid">
          <label class="field-sm">网站名 <em>必填</em>
            <input type="text" name="name" maxlength="30" required placeholder="例如：某某的博客">
          </label>
          <label class="field-sm">网站地址 <em>必填</em>
            <input type="text" name="url" required placeholder="example.com">
          </label>
        </div>
        <label class="field-sm">头像链接 <small>可选，填图片直链，不填就用首字</small>
          <input type="url" name="avatar" placeholder="https://example.com/avatar.png">
        </label>
        <label class="field-sm">一句话简介
          <input type="text" name="description" maxlength="100" placeholder="你的网站是写什么的">
        </label>
        <div class="form-grid">
          <label class="field-sm">你的友链页地址 <em>必填</em>
            <input type="url" name="backlink_url" required placeholder="https://example.com/links">
          </label>
          <label class="field-sm">邮箱 <small>可选，用于接收审核结果</small>
            <input type="email" name="email" placeholder="you@example.com">
          </label>
        </div>

        <label class="check-row link-agree">
          <input type="checkbox" name="agree" value="1" required>
          <span>我已在网站上加好本站友链，并同意展示我的站点信息</span>
        </label>

        <div class="link-form-foot">
          <span class="field-hint">提交后进入待审，通过才会展示</span>
          <button class="btn btn-primary" type="submit">提交申请</button>
        </div>
      </form>
    </div>
  </section>
</div>
