<?php
/**
 * 文章卡片
 * @var array $post
 * @var array $tags
 */
$summary = (string) $post['summary'];
if ($summary === '') {
    $summary = excerpt_of(App\Lib\Markdown::text((string) $post['content'], (string) $post['format']), 96);
}
$hasCover = !empty($post['cover']);
?>
<article class="post-card <?= $hasCover ? 'has-cover' : '' ?>">
  <?php if ($hasCover): ?>
    <a class="post-card-cover" href="<?= e(url('post/' . $post['id'] . '.html')) ?>" tabindex="-1" aria-hidden="true">
      <img src="<?= e(upload_url($post['cover'])) ?>" alt="" loading="lazy" decoding="async">
    </a>
  <?php endif; ?>
  <div class="post-card-body">
    <div class="post-card-meta">
      <time datetime="<?= e((string) $post['published_at']) ?>"><?= e(fmt_date($post['published_at'], 'Y.m.d')) ?></time>
      <?php if (!empty($post['category_name'])): ?>
        <span class="dot-sep"></span>
        <a class="post-card-cat" href="<?= e(url('category/' . $post['category_id'])) ?>"><?= e($post['category_name']) ?></a>
      <?php endif; ?>
      <?php if ((int) $post['is_top'] === 1): ?>
        <span class="badge badge-primary">置顶</span>
      <?php endif; ?>
    </div>
    <h3 class="post-card-title">
      <a href="<?= e(url('post/' . $post['id'] . '.html')) ?>"><?= e($post['title']) ?></a>
    </h3>
    <p class="post-card-desc"><?= e($summary) ?></p>
    <div class="post-card-foot">
      <div class="chips">
        <?php foreach (array_slice($tags ?? [], 0, 3) as $tag): ?>
          <a class="chip chip-sm" href="<?= e(url('tag/' . $tag['id'])) ?>"><?= e($tag['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <span class="post-card-stats">
        <?= icon('eye') ?><?= e(num_short((int) $post['views'])) ?>
      </span>
    </div>
  </div>
</article>
