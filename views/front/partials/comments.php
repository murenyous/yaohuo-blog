<?php
/**
 * 评论区块
 * @var array  $comments     两层评论树
 * @var int    $commentCount
 * @var string $targetType   post|chapter|book
 * @var int    $targetId
 * @var bool   $canComment
 */
$renderItem = static function (array $c, bool $isChild = false) use (&$renderItem): void {
    ?>
    <li class="comment <?= $isChild ? 'is-child' : '' ?>" id="comment-<?= (int) $c['id'] ?>">
      <div class="comment-avatar" aria-hidden="true"><?= e(mb_substr($c['nickname'], 0, 1, 'UTF-8')) ?></div>
      <div class="comment-main">
        <div class="comment-head">
          <?php if (!empty($c['website'])): ?>
            <a class="comment-name" href="<?= e($c['website']) ?>" target="_blank" rel="nofollow noopener"><?= e($c['nickname']) ?></a>
          <?php else: ?>
            <span class="comment-name"><?= e($c['nickname']) ?></span>
          <?php endif; ?>
          <time class="comment-time"><?= e(time_ago($c['created_at'])) ?></time>
        </div>
        <div class="comment-content"><?= nl2br(e($c['content'])) ?></div>
        <?php if (empty($isChild) || true): ?>
          <button class="text-btn comment-reply" type="button" data-reply="<?= (int) $c['id'] ?>" data-reply-name="<?= e($c['nickname']) ?>">回复</button>
        <?php endif; ?>
      </div>
    </li>
    <?php
    foreach ($c['children'] ?? [] as $child) {
        $renderItem($child, true);
    }
};
?>
<section class="comments" id="comments">
  <div class="comments-head">
    <h2 class="section-title">评论 <span class="comments-count"><?= (int) $commentCount ?></span></h2>
  </div>

  <?php if (!$comments): ?>
    <p class="empty-inline">还没有评论，来坐第一排。</p>
  <?php else: ?>
    <ul class="comment-list">
      <?php foreach ($comments as $c) {
          $renderItem($c);
      } ?>
    </ul>
  <?php endif; ?>

  <?php if ($canComment): ?>
    <form class="comment-form" method="post" action="<?= e(url('comment')) ?>" data-comment-form>
      <?= csrf_field() ?>
      <input type="hidden" name="target_type" value="<?= e($targetType) ?>">
      <input type="hidden" name="target_id" value="<?= (int) $targetId ?>">
      <input type="hidden" name="parent_id" value="0" data-parent-input>
      <div class="hp-field" aria-hidden="true">
        <label>别填这个<input type="text" name="hp_url" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="reply-hint" data-reply-hint hidden>
        回复 <strong data-reply-name></strong>
        <button type="button" class="text-btn" data-reply-cancel>取消</button>
      </div>

      <div class="comment-fields">
        <label class="field-sm">昵称<input type="text" name="nickname" maxlength="20" required placeholder="你的名字"></label>
        <label class="field-sm">邮箱（不公开）<input type="email" name="email" maxlength="120" placeholder="可选"></label>
        <label class="field-sm">网址<input type="url" name="website" maxlength="255" placeholder="可选"></label>
      </div>
      <label class="field-sm">
        内容
        <textarea name="content" rows="4" maxlength="2000" required placeholder="说点什么…（支持换行）"></textarea>
      </label>
      <div class="comment-actions">
        <span class="field-hint">评论需审核后展示，请文明发言</span>
        <button class="btn btn-primary" type="submit">发表评论</button>
      </div>
    </form>
  <?php else: ?>
    <p class="empty-inline">评论已关闭。</p>
  <?php endif; ?>
</section>
