<?php
/**
 * 文章详情
 * @var array $post
 * @var string $contentHtml
 * @var array $toc
 * @var array $tags
 * @var array $prev
 * @var array $next
 * @var array $related
 */
$ldSummary = (string) $post['summary'] !== '' ? (string) $post['summary'] : (string) $pageDesc;
$ld = [
    '@context'         => 'https://schema.org',
    '@type'            => 'BlogPosting',
    'headline'         => (string) $post['title'],
    'description'      => $ldSummary,
    'datePublished'    => date('c', strtotime((string) ($post['published_at'] ?: $post['created_at'])) ?: time()),
    'dateModified'     => date('c', strtotime((string) $post['updated_at']) ?: time()),
    'mainEntityOfPage' => url('post/' . $post['id'] . '.html'),
    'author'           => ['@type' => 'Person', 'name' => (string) setting('site_name', '')],
    'publisher'        => ['@type' => 'Organization', 'name' => (string) setting('site_name', '')],
];
if (!empty($post['cover'])) {
    $ld['image'] = upload_url((string) $post['cover']);
}
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<div class="container article-wrap">
  <article class="article">
    <header class="article-head">
      <div class="article-meta">
        <time datetime="<?= e((string) $post['published_at']) ?>"><?= e(fmt_date($post['published_at'], 'Y年n月j日')) ?></time>
        <?php if (!empty($post['category_name'])): ?><span class="dot-sep"></span><a href="<?= e(url('category/' . $post['category_id'])) ?>"><?= e($post['category_name']) ?></a><?php endif; ?>
        <span class="dot-sep"></span><span class="meta-views"><?= icon('eye') ?><?= e(num_short((int) $post['views'])) ?></span>
        <span class="dot-sep"></span><span class="meta-views"><?= icon('clock') ?><?= e(reading_minutes((string) $post['content'])) ?> 分钟</span>
      </div>
      <h1 class="article-title"><?= e($post['title']) ?></h1>
      <?php if ($post['summary']): ?><p class="article-summary"><?= e($post['summary']) ?></p><?php endif; ?>
      <?php if ($tags): ?>
        <div class="chips article-tags">
          <?php foreach ($tags as $tag): ?>
            <a class="chip chip-sm" href="<?= e(url('tag/' . $tag['id'])) ?>"><?= e($tag['name']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </header>

    <?php if ($post['cover']): ?>
      <figure class="article-cover"><img src="<?= e(upload_url($post['cover'])) ?>" alt="" loading="eager"></figure>
    <?php endif; ?>

    <div class="prose" id="postContent"><?= $contentHtml ?></div>

    <div class="article-actions">
      <button class="btn btn-tonal like-btn" type="button" data-like-type="post" data-like-id="<?= (int) $post['id'] ?>">
        <?= icon('heart') ?><span class="like-text">喜欢</span><span class="like-count"><?= (int) $post['likes'] ?></span>
      </button>
      <button class="btn btn-outline share-btn" type="button" data-share> <?= icon('share') ?>复制链接</button>
    </div>

    <nav class="prev-next" aria-label="上一篇下一篇">
      <?php if ($prev): ?>
        <a class="prev-next-item" href="<?= e(url('post/' . $prev['id'] . '.html')) ?>">
          <span class="prev-next-label"><?= icon('left') ?>上一篇</span>
          <strong><?= e($prev['title']) ?></strong>
        </a>
      <?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?>
        <a class="prev-next-item is-next" href="<?= e(url('post/' . $next['id'] . '.html')) ?>">
          <span class="prev-next-label">下一篇<?= icon('right') ?></span>
          <strong><?= e($next['title']) ?></strong>
        </a>
      <?php endif; ?>
    </nav>
  </article>

  <?php if ($toc): ?>
    <aside class="toc-sidebar">
      <div class="toc-inner">
        <p class="toc-title">目录</p>
        <ul class="toc-list">
          <?php foreach ($toc as $item): ?>
            <?php if ($item['level'] > 3) { continue; } ?>
            <li class="toc-item toc-level-<?= (int) $item['level'] ?>">
              <a href="#<?= e($item['id']) ?>"><?= e($item['text']) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>
  <?php endif; ?>
</div>

<?php if ($related): ?>
  <section class="container section related-section">
    <header class="section-head">
      <div><h2 class="section-title">相关文章</h2></div>
    </header>
    <div class="post-grid post-grid-3">
      <?php foreach ($related as $rel): ?>
        <a class="related-card" href="<?= e(url('post/' . $rel['id'] . '.html')) ?>">
          <span class="related-date"><?= e(fmt_date($rel['published_at'], 'Y.m.d')) ?></span>
          <strong><?= e($rel['title']) ?></strong>
          <p><?= e(excerpt_of(App\Lib\Markdown::text((string) $rel['content'], (string) $rel['format']), 60)) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<div class="container">
  <?php \App\Lib\View::partial('front/partials/comments', [
      'comments'     => $comments,
      'commentCount' => $commentCount,
      'targetType'   => 'post',
      'targetId'     => (int) $post['id'],
      'canComment'   => $canComment,
  ]); ?>
</div>

<div class="article-bar mobile-bar">
  <a class="ab-item" href="<?= e(url('posts')) ?>"><?= icon('article') ?><span>文章</span></a>
  <?php if ($toc): ?>
    <button class="ab-item" type="button" data-open="toc"><?= icon('menu') ?><span>目录</span></button>
  <?php endif; ?>
  <button class="ab-item" type="button" data-share><?= icon('share') ?><span>分享</span></button>
</div>

<?php if ($toc): ?>
  <dialog class="sheet toc-sheet" id="tocSheet" aria-label="文章目录">
    <div class="sheet-head">
      <h3>目录</h3>
      <button class="icon-btn" type="button" data-close="toc" aria-label="关闭"><?= icon('close') ?></button>
    </div>
    <div class="sheet-body">
      <ul class="toc-list toc-list-mobile">
        <?php foreach ($toc as $item): ?>
          <?php if ($item['level'] > 3) { continue; } ?>
          <li class="toc-item toc-level-<?= (int) $item['level'] ?>">
            <a href="#<?= e($item['id']) ?>" data-close="toc"><?= e($item['text']) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </dialog>
<?php endif; ?>
