<?php
/**
 * 后台：友链 + 申请审核
 */
$checkLabel = [
    'found'    => ['已检测到', 'is-live'],
    'notfound' => ['未检测到', 'is-draft'],
    'error'    => ['检测失败', 'is-pending'],
    ''         => ['未检测', ''],
];
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">友链</h2>
    <p class="admin-muted">访客在 /links 页提交申请，通过后自动展示。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm <?= $tab === 'links' ? 'btn-primary' : '' ?>" href="<?= e(admin_url('links')) ?>">友链列表</a>
    <a class="btn btn-sm <?= $tab === 'requests' ? 'btn-primary' : '' ?>" href="<?= e(admin_url('links?tab=requests')) ?>">
      待审申请<?= $pendingCount > 0 ? ' <span class="admin-badge" style="margin-left:4px">' . (int) $pendingCount . '</span>' : '' ?>
    </a>
  </div>
</div>

<?php if (!$mailReady): ?>
  <div class="banner" style="background:var(--md-surface-container);color:var(--md-on-surface-variant)">
    <?= icon('mail') ?>
    <span>还没配置邮件通知，审核只能自己上后台看。<a class="panel-link" href="<?= e(admin_url('settings') . '#mail') ?>">去配置 SMTP</a></span>
  </div>
<?php endif; ?>

<?php if ($tab === 'requests'): ?>

  <?php if (!$requests): ?>
    <div class="empty-block"><?= icon('link') ?><p>还没有人提交友链申请。</p></div>
  <?php else: ?>
    <div class="comment-admin-list">
      <?php foreach ($requests as $r): ?>
        <?php [$cLabel, $cClass] = $checkLabel[$r['check_result']] ?? $checkLabel['']; ?>
        <article class="comment-admin-item">
          <div class="comment-admin-head">
            <div class="comment-avatar" aria-hidden="true">
              <?php if ($r['avatar']): ?><img src="<?= e($r['avatar']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= e(mb_substr($r['name'], 0, 1, 'UTF-8')) ?><?php endif; ?>
            </div>
            <div class="comment-admin-meta">
              <strong><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener"><?= e($r['name']) ?></a></strong>
              <small><?= e($r['url']) ?><?= $r['email'] ? ' · ' . e($r['email']) : '' ?></small>
              <small>提交于 <?= e(fmt_date($r['created_at'], 'Y-m-d H:i')) ?></small>
            </div>
            <span class="status-pill <?= $r['status'] === 'approved' ? 'is-live' : ($r['status'] === 'rejected' ? 'is-draft' : 'is-pending') ?>">
              <?= ['pending' => '待审', 'approved' => '已通过', 'rejected' => '已拒绝'][$r['status']] ?? $r['status'] ?>
            </span>
          </div>

          <div class="comment-admin-content">
            <?= $r['description'] ? '<p>' . e($r['description']) . '</p>' : '' ?>
            <p style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <span class="status-pill <?= $cClass ?>"><?= e($cLabel) ?></span>
              <span class="admin-muted">回链页：</span>
              <a class="panel-link" href="<?= e($r['backlink_url']) ?>" target="_blank" rel="noopener"><?= e($r['backlink_url']) ?></a>
            </p>
            <?php if ($r['check_note']): ?><p class="admin-muted"><?= e($r['check_note']) ?></p><?php endif; ?>
          </div>

          <div class="comment-admin-actions">
            <?php if ($r['status'] === 'pending'): ?>
              <form method="post" action="<?= e(admin_url('links/approve')) ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn btn-sm btn-primary" type="submit"><?= icon('check') ?>通过</button>
              </form>
              <form method="post" action="<?= e(admin_url('links/reject')) ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn btn-sm" type="submit">拒绝</button>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(admin_url('links/recheck')) ?>" class="inline-form">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-sm" type="submit"><?= icon('search') ?>重新检测</button>
            </form>
            <form method="post" action="<?= e(admin_url('links/delete-request')) ?>" class="inline-form" data-confirm="删除这条申请记录？">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="icon-btn-sm is-danger" type="submit"><?= icon('trash') ?></button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: ?>

  <div class="two-col" style="align-items:start">
    <section class="form-card">
      <header class="panel-head">
        <h3><?= $editing ? '编辑友链' : '添加友链' ?></h3>
        <?php if ($editing): ?><a class="panel-link" href="<?= e(admin_url('links')) ?>">取消</a><?php endif; ?>
      </header>
      <form method="post" action="<?= e(admin_url('links/save')) ?>" enctype="multipart/form-data" class="stack" style="gap:14px">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="field-block">
          <span class="field-label">名称</span>
          <input class="input" type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" required>
        </div>
        <div class="field-block">
          <span class="field-label">网址</span>
          <input class="input" type="text" name="url" value="<?= e($editing['url'] ?? '') ?>" placeholder="example.com" required>
        </div>
        <div class="field-block">
          <span class="field-label">头像链接 <small class="admin-muted">直接填图片地址，和下面的上传二选一</small></span>
          <input class="input" type="url" name="avatar_url" value="<?= e($editing['avatar'] ?? '') ?>" placeholder="https://example.com/avatar.png">
        </div>
        <div class="field-block">
          <span class="field-label">或上传头像</span>
          <input class="input" type="file" name="avatar" accept="image/*">
        </div>
        <div class="field-block">
          <span class="field-label">描述</span>
          <input class="input" type="text" name="description" value="<?= e($editing['description'] ?? '') ?>">
        </div>
        <div class="field-block" style="flex-direction:row;gap:18px;align-items:center">
          <label class="check-row"><input type="checkbox" name="status" value="1" <?= (int) ($editing['status'] ?? 1) ? 'checked' : '' ?>><span>显示</span></label>
          <label class="check-row" style="gap:8px">排序 <input class="input" type="number" name="sort" value="<?= (int) ($editing['sort'] ?? 0) ?>" style="width:90px"></label>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存</button>
      </form>
    </section>

    <section class="table-card">
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>友链</th><th>状态</th><th style="text-align:right">操作</th></tr></thead>
          <tbody>
            <?php foreach ($links as $link): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px">
                    <?php if ($link['avatar']): ?>
                      <img src="<?= e(upload_url($link['avatar'])) ?>" alt="" style="width:32px;height:32px;border-radius:10px;object-fit:cover">
                    <?php endif; ?>
                    <div>
                      <strong><?= e($link['name']) ?></strong>
                      <div class="admin-muted"><?= e($link['url']) ?></div>
                    </div>
                  </div>
                </td>
                <td><span class="status-pill <?= (int) $link['status'] === 1 ? 'is-live' : '' ?>"><?= (int) $link['status'] === 1 ? '显示' : '隐藏' ?></span></td>
                <td>
                  <div class="row-actions">
                    <a class="icon-btn-sm" href="<?= e(admin_url('links?edit=' . $link['id'])) ?>" title="编辑"><?= icon('edit') ?></a>
                    <form method="post" action="<?= e(admin_url('links/delete')) ?>" class="inline-form" data-confirm="删除友链「<?= e($link['name']) ?>」？">
                      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
                      <button class="icon-btn-sm is-danger" type="submit"><?= icon('trash') ?></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$links): ?><tr><td colspan="3" class="admin-muted">还没有友链</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

<?php endif; ?>
