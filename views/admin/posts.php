<?php
/**
 * 后台：文章列表
 */
$adminBase = (string) config('app.admin_path', 'admin');
$statusLabels = ['published' => '已发布', 'draft' => '草稿', 'private' => '私密'];
$qs = array_filter(['status' => $status ?: null, 'cat' => $catId ?: null, 'q' => $kw ?: null]);
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">内容列表</h2>
    <p class="admin-muted">共 <?= (int) $counts['all'] ?> 篇 · 已发布 <?= (int) $counts['published'] ?> · 草稿 <?= (int) $counts['draft'] ?></p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('posts/edit')) ?>"><?= icon('plus') ?>写文章</a>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-tabs">
    <a class="<?= $status === '' ? 'is-active' : '' ?>" href="<?= e(admin_url('posts')) ?>">全部 <span><?= (int) $counts['all'] ?></span></a>
    <a class="<?= $status === 'published' ? 'is-active' : '' ?>" href="<?= e(admin_url('posts?status=published')) ?>">已发布</a>
    <a class="<?= $status === 'draft' ? 'is-active' : '' ?>" href="<?= e(admin_url('posts?status=draft')) ?>">草稿</a>
    <a class="<?= $status === 'private' ? 'is-active' : '' ?>" href="<?= e(admin_url('posts?status=private')) ?>">私密</a>
  </div>

  <form class="filter-form" method="get" action="<?= e(admin_url('posts')) ?>" style="display:flex;gap:8px;margin-left:auto;flex-wrap:wrap">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <select class="select" name="cat" data-auto-submit>
      <option value="0">全部分类</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input class="input" type="search" name="q" value="<?= e($kw) ?>" placeholder="搜索标题或正文">
    <button class="btn btn-sm" type="submit"><?= icon('search') ?>搜索</button>
  </form>
</div>

<div class="table-card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th class="col-title">标题</th>
          <th>状态</th>
          <th>分类</th>
          <th>阅读</th>
          <th>发布时间</th>
          <th style="text-align:right">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $p): ?>
          <tr>
            <td class="col-title">
              <a href="<?= e(admin_url('posts/edit?id=' . $p['id'])) ?>"><?= e($p['title']) ?></a>
              <?php if ((int) $p['is_top'] === 1): ?><span class="badge badge-primary" style="margin-left:6px">置顶</span><?php endif; ?>
            </td>
            <td>
              <span class="status-pill <?= $p['status'] === 'published' ? 'is-live' : ($p['status'] === 'draft' ? 'is-draft' : '') ?>">
                <?= e($statusLabels[$p['status']] ?? $p['status']) ?>
              </span>
            </td>
            <td class="admin-muted"><?= e($p['category_name'] ?: '未分类') ?></td>
            <td class="num"><?= (int) $p['views'] ?></td>
            <td class="num"><?= e(fmt_date($p['published_at'] ?: $p['created_at'], 'Y-m-d H:i')) ?></td>
            <td>
              <div class="row-actions">
                <?php if ($p['status'] === 'published'): ?>
                  <a class="icon-btn-sm" href="<?= e(url('post/' . $p['id'] . '.html')) ?>" target="_blank" title="查看"><?= icon('eye') ?></a>
                <?php endif; ?>
                <a class="icon-btn-sm" href="<?= e(admin_url('posts/edit?id=' . $p['id'])) ?>" title="编辑"><?= icon('edit') ?></a>
                <form method="post" action="<?= e(admin_url('posts/status')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <input type="hidden" name="status" value="<?= $p['status'] === 'published' ? 'draft' : 'published' ?>">
                  <button class="icon-btn-sm" type="submit" title="<?= $p['status'] === 'published' ? '转为草稿' : '发布' ?>"><?= icon($p['status'] === 'published' ? 'left' : 'check') ?></button>
                </form>
                <form method="post" action="<?= e(admin_url('posts/delete')) ?>" class="inline-form" data-confirm="确定删除《<?= e($p['title']) ?>》吗？评论也会一并删除。">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button class="icon-btn-sm is-danger" type="submit" title="删除"><?= icon('trash') ?></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$posts): ?>
          <tr><td colspan="6"><div class="empty-block"><?= icon('article') ?><p>还没有文章，点右上角「写文章」开始。</p></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?= $pager ?>
<p class="admin-muted text-right" style="margin-top:10px">第 <?= (int) $pagerInfo['page'] ?> / <?= (int) $pagerInfo['pages'] ?> 页 · 共 <?= (int) $pagerInfo['total'] ?> 条</p>
