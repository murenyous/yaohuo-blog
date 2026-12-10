<?php
/**
 * 后台：相册列表
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">相册</h2>
    <p class="admin-muted">一个相册对应一个主题，比如「山里的秋天」。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('albums/edit')) ?>"><?= icon('plus') ?>新建相册</a>
  </div>
</div>

<?php if (!$albums): ?>
  <div class="empty-block"><?= icon('photo') ?><p>还没有相册，新建一个再批量传图。</p></div>
<?php else: ?>
  <div class="album-admin-grid">
    <?php foreach ($albums as $album): ?>
      <article class="album-admin-card">
        <a class="album-admin-cover" href="<?= e(admin_url('albums/edit?id=' . $album['id'])) ?>">
          <?php if ($album['cover'] || $album['first_thumb']): ?>
            <img src="<?= e(upload_url($album['cover'] ?: $album['first_thumb'])) ?>" alt="">
          <?php else: ?>
            <?= icon('photo') ?>
          <?php endif; ?>
        </a>
        <div class="album-admin-body">
          <h3><?= e($album['title']) ?></h3>
          <p class="admin-muted"><?= (int) $album['photo_count'] ?> 张 · <?= e($album['description'] ?: '暂无描述') ?></p>
          <div class="album-admin-actions">
            <a class="btn btn-sm btn-primary" href="<?= e(admin_url('albums/edit?id=' . $album['id'])) ?>"><?= icon('upload') ?>管理照片</a>
            <?php if ((int) $album['photo_count'] > 0): ?>
              <a class="btn btn-sm" href="<?= e(url('album/' . $album['id'])) ?>" target="_blank"><?= icon('eye') ?>预览</a>
            <?php endif; ?>
            <form method="post" action="<?= e(admin_url('albums/delete')) ?>" class="inline-form" data-confirm="删除相册「<?= e($album['title']) ?>」及全部照片？">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $album['id'] ?>">
              <button class="icon-btn-sm is-danger" type="submit"><?= icon('trash') ?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
