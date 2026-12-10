<?php
/**
 * 后台：标签管理
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">分类与标签</h2>
    <p class="admin-muted">标签在写文章时可以随手新建，这里用来清理和总览。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm" href="<?= e(admin_url('categories')) ?>">分类</a>
    <a class="btn btn-sm btn-primary" href="<?= e(admin_url('tags')) ?>">标签</a>
  </div>
</div>

<section class="form-card" style="margin-bottom:16px">
  <form method="post" action="<?= e(admin_url('tags/save')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <?= csrf_field() ?>
    <div class="field-block" style="flex:1;min-width:200px">
      <span class="field-label">新标签</span>
      <input class="input" type="text" name="name" placeholder="输入标签名，回车添加" required>
    </div>
    <button class="btn btn-primary" type="submit"><?= icon('plus') ?>添加</button>
  </form>
</section>

<section class="table-card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>标签</th><th>关联文章</th><th style="text-align:right">操作</th></tr></thead>
      <tbody>
        <?php foreach ($tags as $tag): ?>
          <tr>
            <td><span class="chip chip-sm"># <?= e($tag['name']) ?></span></td>
            <td class="num"><?= (int) $tag['post_count'] ?></td>
            <td>
              <div class="row-actions">
                <form method="post" action="<?= e(admin_url('tags/delete')) ?>" class="inline-form" data-confirm="删除标签「<?= e($tag['name']) ?>」？文章本身不受影响。">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $tag['id'] ?>">
                  <button class="icon-btn-sm is-danger" type="submit" title="删除"><?= icon('trash') ?></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tags): ?><tr><td colspan="3" class="admin-muted">还没有标签</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
