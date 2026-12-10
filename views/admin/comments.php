<?php
/**
 * 后台：评论审核
 */
$statusLabels = ['pending' => '待审', 'approved' => '已通过', 'spam' => '垃圾', 'all' => '全部'];
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">评论审核</h2>
    <p class="admin-muted">开启审核后，新评论需要在这里放行才会显示。</p>
  </div>
</div>

<div class="filter-bar">
  <div class="filter-tabs">
    <?php foreach ($statusLabels as $key => $label): ?>
      <a class="<?= $status === $key ? 'is-active' : '' ?>" href="<?= e(admin_url('comments' . ($key === 'pending' ? '' : '?status=' . $key))) ?>">
        <?= e($label) ?> <span><?= (int) ($counts[$key] ?? 0) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!$comments): ?>
  <div class="empty-block"><?= icon('comment') ?><p>这里空空的，去写点文章吸引评论吧。</p></div>
<?php else: ?>
  <div class="comment-admin-list">
    <?php foreach ($comments as $c): ?>
      <article class="comment-admin-item">
        <div class="comment-admin-head">
          <div class="comment-avatar" aria-hidden="true"><?= e(mb_substr($c['nickname'], 0, 1, 'UTF-8')) ?></div>
          <div class="comment-admin-meta">
            <strong><?= e($c['nickname']) ?></strong>
            <?php if ($c['email']): ?><small><?= e($c['email']) ?></small><?php endif; ?>
            <small>在《<?= e($c['target_title'] ?: '已删除内容') ?>》<?= $c['target_type'] === 'chapter' ? '的章节' : '' ?> · <?= e(fmt_date($c['created_at'], 'Y-m-d H:i')) ?></small>
          </div>
          <span class="status-pill <?= $c['status'] === 'approved' ? 'is-live' : ($c['status'] === 'pending' ? 'is-pending' : '') ?>"><?= e($statusLabels[$c['status']] ?? $c['status']) ?></span>
        </div>
        <div class="comment-admin-content"><?= nl2br(e($c['content'])) ?></div>
        <div class="comment-admin-actions">
          <?php if ($c['status'] !== 'approved'): ?>
            <form method="post" action="<?= e(admin_url('comments/action')) ?>" class="inline-form">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="approve">
              <button class="btn btn-sm btn-primary" type="submit"><?= icon('check') ?>通过</button>
            </form>
          <?php endif; ?>
          <?php if ($c['status'] !== 'pending'): ?>
            <form method="post" action="<?= e(admin_url('comments/action')) ?>" class="inline-form">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="pending">
              <button class="btn btn-sm" type="submit">转待审</button>
            </form>
          <?php endif; ?>
          <?php if ($c['status'] !== 'spam'): ?>
            <form method="post" action="<?= e(admin_url('comments/action')) ?>" class="inline-form">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="spam">
              <button class="btn btn-sm" type="submit">垃圾</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(admin_url('comments/action')) ?>" class="inline-form" data-confirm="删除这条评论？">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="delete">
            <button class="icon-btn-sm is-danger" type="submit"><?= icon('trash') ?></button>
          </form>
        </div>
        <details class="comment-reply-box">
          <summary>回复</summary>
          <form method="post" action="<?= e(admin_url('comments/action')) ?>" style="display:flex;gap:8px;margin-top:8px">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="reply">
            <input class="input" type="text" name="reply" placeholder="以站长身份回复…" required>
            <button class="btn btn-sm btn-primary" type="submit">发送</button>
          </form>
        </details>
      </article>
    <?php endforeach; ?>
  </div>
  <?= $pager ?>
<?php endif; ?>
