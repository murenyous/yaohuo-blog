<?php
/**
 * 后台：作品列表
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">作品集</h2>
    <p class="admin-muted">精选作品会出现在首页。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('works/edit')) ?>"><?= icon('plus') ?>新建作品</a>
  </div>
</div>

<?php if (!$works): ?>
  <div class="empty-block"><?= icon('work') ?><p>还没有作品，添加第一个项目吧。</p></div>
<?php else: ?>
  <div class="works-admin-grid">
    <?php foreach ($works as $work): ?>
      <article class="work-admin-card">
        <div class="work-admin-cover">
          <?php if ($work['cover']): ?><img src="<?= e(upload_url($work['cover'])) ?>" alt=""><?php else: ?><span><?= e(mb_substr($work['title'], 0, 1, 'UTF-8')) ?></span><?php endif; ?>
        </div>
        <div class="work-admin-body">
          <div class="book-admin-head">
            <h3><?= e($work['title']) ?></h3>
            <?php if ((int) $work['is_featured'] === 1): ?><span class="badge badge-primary">精选</span><?php endif; ?>
          </div>
          <p class="admin-muted"><?= e($work['summary']) ?></p>
          <div class="chips">
            <?php foreach (App\Models\Work::techList($work['tech_stack']) as $tech): ?><span class="chip chip-sm"><?= e($tech) ?></span><?php endforeach; ?>
          </div>
          <div class="book-admin-actions">
            <a class="btn btn-sm" href="<?= e(admin_url('works/edit?id=' . $work['id'])) ?>"><?= icon('edit') ?>编辑</a>
            <?php if ($work['url']): ?><a class="btn btn-sm" href="<?= e($work['url']) ?>" target="_blank"><?= icon('link') ?>访问</a><?php endif; ?>
            <form method="post" action="<?= e(admin_url('works/delete')) ?>" class="inline-form" data-confirm="删除作品「<?= e($work['title']) ?>」？">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $work['id'] ?>">
              <button class="icon-btn-sm is-danger" type="submit"><?= icon('trash') ?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
