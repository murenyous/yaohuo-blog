<?php
/**
 * 仪表盘
 */
$maxPv = 1;
foreach ($series as $s) {
    $maxPv = max($maxPv, (int) $s['pv']);
}
$delta = static function (int $now, int $prev): string {
    if ($prev <= 0) {
        return $now > 0 ? '新增' : '—';
    }
    $p = (int) round(($now - $prev) / $prev * 100);
    return ($p >= 0 ? '+' : '') . $p . '%';
};
$deviceLabel = ['desktop' => '桌面', 'mobile' => '手机', 'tablet' => '平板'];
$sourceLabel = ['direct' => '直接访问', 'search' => '搜索引擎', 'external' => '外链'];
$deviceTotal = array_sum(array_map(static fn ($d) => (int) $d['pv'], $devices)) ?: 1;
$sourceTotal = array_sum(array_map(static fn ($d) => (int) $d['pv'], $sources)) ?: 1;
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">概览</h2>
    <p class="admin-muted">数据来自站内统计，隐私友好、不接入第三方。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('posts/edit')) ?>"><?= icon('plus') ?>写文章</a>
    <a class="btn btn-sm" href="<?= e(admin_url('chapters')) ?>"><?= icon('book') ?>写章节</a>
  </div>
</div>

<section class="stat-grid">
  <article class="stat-card">
    <span class="stat-card-label">今日 PV</span>
    <strong class="stat-card-value"><?= (int) $today['pv'] ?></strong>
    <span class="stat-card-delta <?= $today['pv'] >= $yesterday['pv'] ? 'is-up' : 'is-down' ?>">较昨日 <?= e($delta((int) $today['pv'], (int) $yesterday['pv'])) ?></span>
  </article>
  <article class="stat-card">
    <span class="stat-card-label">今日 UV</span>
    <strong class="stat-card-value"><?= (int) $today['uv'] ?></strong>
    <span class="stat-card-delta <?= $today['uv'] >= $yesterday['uv'] ? 'is-up' : 'is-down' ?>">较昨日 <?= e($delta((int) $today['uv'], (int) $yesterday['uv'])) ?></span>
  </article>
  <article class="stat-card">
    <span class="stat-card-label">累计 PV</span>
    <strong class="stat-card-value"><?= e(num_short((int) $total['pv'])) ?></strong>
    <span class="stat-card-delta">历史总访问</span>
  </article>
  <article class="stat-card">
    <span class="stat-card-label">累计 UV</span>
    <strong class="stat-card-value"><?= e(num_short((int) $total['uv'])) ?></strong>
    <span class="stat-card-delta">独立访客</span>
  </article>
</section>

<section class="mini-grid">
  <a class="mini-card" href="<?= e(admin_url('posts')) ?>"><strong><?= (int) $counts['posts'] ?></strong><span>已发布文章</span></a>
  <a class="mini-card" href="<?= e(admin_url('posts?status=draft')) ?>"><strong><?= (int) $counts['drafts'] ?></strong><span>草稿</span></a>
  <a class="mini-card" href="<?= e(admin_url('chapters')) ?>"><strong><?= (int) $counts['chapters'] ?></strong><span>章节</span></a>
  <a class="mini-card" href="<?= e(admin_url('comments')) ?>"><strong><?= (int) $counts['pending'] ?></strong><span>待审评论</span></a>
</section>

<div class="panel-grid">
  <section class="panel">
    <header class="panel-head">
      <h3>近 14 天访问</h3>
      <span class="panel-note">PV</span>
    </header>
    <div class="chart">
      <?php foreach ($series as $s): ?>
        <div class="chart-col" title="<?= e($s['date']) ?> · PV <?= (int) $s['pv'] ?> / UV <?= (int) $s['uv'] ?>">
          <div class="chart-bar" style="height:<?= max(3, (int) round((int) $s['pv'] / $maxPv * 100)) ?>%"></div>
          <small><?= e($s['label']) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <header class="panel-head">
      <h3>阅读排行</h3>
      <a class="panel-link" href="<?= e(admin_url('posts')) ?>">全部</a>
    </header>
    <ol class="rank-list">
      <?php foreach ($topPosts as $i => $p): ?>
        <li>
          <span class="rank-no"><?= $i + 1 ?></span>
          <a href="<?= e(url('post/' . $p['id'] . '.html')) ?>" target="_blank"><?= e($p['title']) ?></a>
          <span class="rank-views"><?= e(num_short((int) $p['views'])) ?></span>
        </li>
      <?php endforeach; ?>
      <?php if (!$topPosts): ?><li class="admin-muted">还没有文章</li><?php endif; ?>
    </ol>
  </section>
</div>

<div class="panel-grid panel-grid-3">
  <section class="panel">
    <header class="panel-head"><h3>流量来源</h3><span class="panel-note">30 天</span></header>
    <ul class="meter-list">
      <?php foreach ($sources as $s): ?>
        <li>
          <span><?= e($sourceLabel[$s['source']] ?? $s['source']) ?></span>
          <div class="meter"><i style="width:<?= (int) round((int) $s['pv'] / $sourceTotal * 100) ?>%"></i></div>
          <em><?= (int) $s['pv'] ?></em>
        </li>
      <?php endforeach; ?>
      <?php if (!$sources): ?><li class="admin-muted">暂无数据</li><?php endif; ?>
    </ul>
  </section>

  <section class="panel">
    <header class="panel-head"><h3>设备分布</h3><span class="panel-note">30 天</span></header>
    <ul class="meter-list">
      <?php foreach ($devices as $d): ?>
        <li>
          <span><?= e($deviceLabel[$d['device']] ?? $d['device']) ?></span>
          <div class="meter"><i style="width:<?= (int) round((int) $d['pv'] / $deviceTotal * 100) ?>%"></i></div>
          <em><?= (int) $d['pv'] ?></em>
        </li>
      <?php endforeach; ?>
      <?php if (!$devices): ?><li class="admin-muted">暂无数据</li><?php endif; ?>
    </ul>
  </section>

  <section class="panel">
    <header class="panel-head"><h3>搜索词</h3><span class="panel-note">30 天</span></header>
    <div class="chips">
      <?php foreach ($keywords as $k): ?>
        <span class="chip chip-sm"><?= e($k['keyword']) ?><span class="chip-count"><?= (int) $k['total'] ?></span></span>
      <?php endforeach; ?>
      <?php if (!$keywords): ?><span class="admin-muted">还没有站内搜索</span><?php endif; ?>
    </div>
  </section>
</div>

<div class="panel-grid">
  <section class="panel">
    <header class="panel-head"><h3>最新评论</h3><a class="panel-link" href="<?= e(admin_url('comments')) ?>">去审核</a></header>
    <ul class="feed-list">
      <?php foreach ($recentComments as $c): ?>
        <li>
          <span class="feed-dot"></span>
          <div>
            <strong><?= e($c['nickname']) ?></strong>
            <p><?= e(excerpt_of($c['content'], 46)) ?></p>
            <small><?= e($c['target_title'] ?: '已删除内容') ?> · <?= e(time_ago($c['created_at'])) ?></small>
          </div>
        </li>
      <?php endforeach; ?>
      <?php if (!$recentComments): ?><li class="admin-muted">暂无评论</li><?php endif; ?>
    </ul>
  </section>

  <section class="panel">
    <header class="panel-head"><h3>最近发布</h3><a class="panel-link" href="<?= e(admin_url('posts')) ?>">全部</a></header>
    <ul class="feed-list">
      <?php foreach ($recentPosts as $p): ?>
        <li>
          <span class="feed-dot <?= $p['status'] === 'published' ? 'is-ok' : '' ?>"></span>
          <div>
            <strong><a href="<?= e(admin_url('posts/edit?id=' . $p['id'])) ?>"><?= e($p['title']) ?></a></strong>
            <small><?= $p['status'] === 'published' ? '已发布' : '草稿' ?> · <?= e(fmt_date($p['published_at'], 'Y-m-d')) ?> · <?= (int) $p['views'] ?> 阅读</small>
          </div>
        </li>
      <?php endforeach; ?>
      <?php if (!$recentPosts): ?><li class="admin-muted">还没有内容</li><?php endif; ?>
    </ul>
  </section>
</div>
