<?php
/**
 * 文章列表（全部 / 分类 / 标签）
 * @var array $posts
 * @var array $postTags
 * @var array $categories
 * @var array $hotTags
 */
?>
<div class="container page-wrap">
  <header class="page-head">
    <p class="page-eyebrow"><?= e($activeNav === 'posts' ? 'ARTICLES' : 'ARCHIVE') ?></p>
    <h1 class="page-title"><?= e($heading) ?></h1>
    <p class="page-sub"><?= e($subheading) ?></p>
  </header>

  <div class="mobile-chips mobile-only">
    <a class="chip <?= empty($currentCat) ? 'is-active' : '' ?>" href="<?= e(url('posts')) ?>">全部</a>
    <?php foreach ($categories as $cat): ?>
      <a class="chip <?= (isset($currentCat) && (int) $currentCat === (int) $cat['id']) ? 'is-active' : '' ?>" href="<?= e(url('category/' . $cat['id'])) ?>"><?= e($cat['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="layout-sidebar">
    <div class="main-col">
      <?php if (!$posts): ?>
        <div class="empty-state">
          <div class="empty-icon"><?= icon('article') ?></div>
          <h3>这里还空着</h3>
          <p>换个分类看看，或者去后台写一篇。</p>
        </div>
      <?php else: ?>
        <div class="post-grid post-grid-2">
          <?php foreach ($posts as $post): ?>
            <?= \App\Lib\View::fetch('front/partials/post-card', ['post' => $post, 'tags' => $postTags[(int) $post['id']] ?? []]) ?>
          <?php endforeach; ?>
        </div>
        <?= $pager ?>
        <p class="pager-foot"><?= \App\Lib\Pager::summary($pagerInfo) ?></p>
      <?php endif; ?>
    </div>

    <aside class="sidebar">
      <div class="sidebar-block">
        <h3 class="sidebar-title">分类</h3>
        <ul class="cat-list">
          <li><a class="cat-link <?= empty($currentCat) ? 'is-active' : '' ?>" href="<?= e(url('posts')) ?>">
            <span>全部</span><span class="cat-count"><?= App\Models\Post::count() ?></span>
          </a></li>
          <?php foreach ($categories as $cat): ?>
            <li>
              <a class="cat-link <?= (isset($currentCat) && (int) $currentCat === (int) $cat['id']) ? 'is-active' : '' ?>" href="<?= e(url('category/' . $cat['id'])) ?>">
                <span><?= e($cat['name']) ?></span><span class="cat-count"><?= (int) $cat['post_count'] ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-block">
        <h3 class="sidebar-title">热门标签</h3>
        <div class="chips">
          <?php foreach ($hotTags as $tag): ?>
            <a class="chip chip-sm" href="<?= e(url('tag/' . $tag['id'])) ?>"><?= e($tag['name']) ?><span class="chip-count"><?= (int) $tag['total'] ?></span></a>
          <?php endforeach; ?>
          <?php if (!$hotTags): ?><span class="muted-sm">暂无标签</span><?php endif; ?>
        </div>
      </div>

      <div class="sidebar-block">
        <h3 class="sidebar-title">订阅</h3>
        <a class="rss-card" href="<?= e(url('rss.xml')) ?>">
          <?= icon('rss') ?>
          <div><strong>RSS 订阅</strong><span>用阅读器追更</span></div>
        </a>
      </div>
    </aside>
  </div>
</div>
