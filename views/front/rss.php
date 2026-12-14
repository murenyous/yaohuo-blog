<?php
/**
 * RSS 订阅页
 * @var string $feedUrl
 * @var array  $posts
 */
?>
<div class="container page-wrap rss-wrap">
  <header class="page-head">
    <p class="page-eyebrow">FEED</p>
    <h1 class="page-title">RSS 订阅</h1>
    <p class="page-sub">复制订阅地址，粘贴到任意 RSS 阅读器；或者先看看订阅源里现在有什么。</p>
  </header>

  <section class="card rss-panel">
    <div class="rss-panel-head">
      <span class="rss-icon"><?= icon('rss') ?></span>
      <div>
        <h2>订阅地址</h2>
        <p>包含最近发布的文章，有更新时阅读器会自动同步</p>
      </div>
    </div>

    <div class="rss-url-row">
      <code class="rss-url" id="rssUrl"><?= e($feedUrl) ?></code>
    </div>

    <div class="rss-actions">
      <a class="btn btn-primary" href="<?= e($feedUrl) ?>" target="_blank" rel="noopener"><?= icon('rss') ?>查看 RSS 内容</a>
      <button class="btn btn-tonal" type="button" data-copy-text="<?= e($feedUrl) ?>"><?= icon('link') ?>复制 RSS 地址</button>
    </div>
  </section>

  <?php if ($posts): ?>
    <section class="rss-preview">
      <h2 class="section-title">最近更新</h2>
      <ul class="rss-list">
        <?php foreach ($posts as $p): ?>
          <li>
            <a href="<?= e(url('post/' . $p['id'] . '.html')) ?>"><?= e($p['title']) ?></a>
            <span><?= e(fmt_date((string) ($p['published_at'] ?? $p['created_at']), 'Y.m.d')) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="rss-hint">订阅源最多返回最近 20 篇文章，完整内容在 RSS 里。</p>
    </section>
  <?php endif; ?>
</div>
