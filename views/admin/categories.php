<?php
/**
 * 后台：分类管理
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">分类与标签</h2>
    <p class="admin-muted">分类是文章的归属，标签是文章的交叉索引。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm <?= ($tab ?? '') === 'tags' ? '' : 'btn-primary' ?>" href="<?= e(admin_url('categories')) ?>">分类</a>
    <a class="btn btn-sm <?= ($tab ?? '') === 'tags' ? 'btn-primary' : '' ?>" href="<?= e(admin_url('tags')) ?>">标签</a>
  </div>
</div>

<div class="two-col">
  <section class="form-card">
    <header class="panel-head">
      <h3><?= $editing ? '编辑分类' : '新建分类' ?></h3>
      <?php if ($editing): ?><a class="panel-link" href="<?= e(admin_url('categories')) ?>">取消编辑</a><?php endif; ?>
    </header>
    <form method="post" action="<?= e(admin_url('categories/save')) ?>" class="stack" style="gap:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
      <div class="field-block">
        <span class="field-label">名称</span>
        <input class="input" type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" placeholder="例如：技术笔记" required>
      </div>
      <div class="field-block">
        <span class="field-label">描述 <small class="admin-muted">会显示在分类页顶部</small></span>
        <input class="input" type="text" name="description" value="<?= e($editing['description'] ?? '') ?>" placeholder="一句话说明这个分类">
      </div>
      <div class="field-block">
        <span class="field-label">排序 <small class="admin-muted">数字越大越靠前</small></span>
        <input class="input" type="number" name="sort" value="<?= (int) ($editing['sort'] ?? 0) ?>">
      </div>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? '保存修改' : '添加分类' ?></button>
    </form>
  </section>

  <section class="table-card">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>分类</th><th>文章数</th><th>排序</th><th style="text-align:right">操作</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td>
                <strong><?= e($cat['name']) ?></strong>
                <?php if ($cat['description']): ?><div class="admin-muted"><?= e($cat['description']) ?></div><?php endif; ?>
              </td>
              <td class="num"><?= (int) $cat['post_count'] ?></td>
              <td class="num"><?= (int) $cat['sort'] ?></td>
              <td>
                <div class="row-actions">
                  <a class="icon-btn-sm" href="<?= e(admin_url('categories?edit=' . $cat['id'])) ?>" title="编辑"><?= icon('edit') ?></a>
                  <form method="post" action="<?= e(admin_url('categories/delete')) ?>" class="inline-form" data-confirm="删除分类「<?= e($cat['name']) ?>」？里面的文章会变成未分类。">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                    <button class="icon-btn-sm is-danger" type="submit" title="删除"><?= icon('trash') ?></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$categories): ?><tr><td colspan="4" class="admin-muted">还没有分类</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
