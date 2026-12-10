<?php
/**
 * 错误页
 * @var int $code
 * @var string $title
 * @var string $message
 */
?>
<div class="container error-page">
  <div class="error-code" aria-hidden="true"><?= e((string) $code) ?></div>
  <h1 class="page-title"><?= e($title) ?></h1>
  <p class="page-sub"><?= $message !== '' ? e($message) : '你要找的页面走丢了，可能被移动或删除。' ?></p>
  <div class="error-actions">
    <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= icon('home') ?>回到首页</a>
    <a class="btn btn-outline" href="<?= e(url('posts')) ?>">看看文章</a>
  </div>
</div>
