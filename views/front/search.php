<?php
/**
 * 搜索
 */
?>
<div class="container page-wrap">
  <header class="page-head search-head">
    <p class="page-eyebrow">SEARCH</p>
    <h1 class="page-title">搜索</h1>
    <form class="search-big" action="<?= e(url('search')) ?>" method="get" role="search">
      <?= icon('search') ?>
      <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="输入关键词，回车搜索" autofocus>
      <button class="btn btn-primary" type="submit">搜索</button>
    </form>
  </header>

  <?php if ($keyword === ''): ?>
    <div class="search-hints">
      <p class="muted-sm">试试这些标签：</p>
      <div class="chips">
        <?php foreach ($hotTags as $tag): ?>
          <a class="chip" href="<?= e(url('tag/' . $tag['id'])) ?>"><?= e($tag['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php else: ?>
    <p class="search-summary">关键词「<strong><?= e($keyword) ?></strong>」 · 找到 <?= (int) $pagerInfo['total'] ?> 篇文章<?= $chapters ? '、' . count($chapters) . ' 个章节' : '' ?></p>

    <?php if (!$posts && !$chapters): ?>
      <div class="empty-state">
        <div class="empty-icon"><?= icon('search') ?></div>
        <h3>没有找到相关内容</h3>
        <p>换个关键词，或者去 <a class="text-link" href="<?= e(url('posts')) ?>">文章列表</a> 逛逛。</p>
      </div>
    <?php endif; ?>

    <?php if ($posts): ?>
      <div class="search-results">
        <?php foreach ($posts as $post): ?>
          <a class="search-result" href="<?= e(url('post/' . $post['id'] . '.html')) ?>">
            <h3><?= highlight_text($post['title'], $keyword) ?></h3>
            <p><?= highlight_text(excerpt_of($post['summary'] ?: App\Lib\Markdown::text((string) $post['content'], (string) $post['format']), 100), $keyword) ?></p>
            <span class="search-result-meta"><?= e(fmt_date($post['published_at'], 'Y.m.d')) ?> · <?= (int) $post['views'] ?> 阅读</span>
          </a>
        <?php endforeach; ?>
      </div>
      <?= $pager ?>
    <?php endif; ?>

    <?php if ($chapters): ?>
      <section class="section">
        <header class="section-head"><div><h2 class="section-title">相关章节</h2></div></header>
        <div class="search-results">
          <?php foreach ($chapters as $ch): ?>
            <a class="search-result" href="<?= e(url('book/' . $ch['book_id'] . '/' . $ch['id'] . '.html')) ?>">
              <h3><?= highlight_text($ch['title'], $keyword) ?></h3>
              <span class="search-result-meta">《<?= e($ch['book_title']) ?>》 · <?= e(num_short((int) $ch['word_count'])) ?> 字</span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</div>
