<?php
/**
 * 后台登录
 * @var string $error
 * @var string $next
 */
$siteName = (string) setting('site_name', '夭获博客');
?>
<div class="login-wrap">
  <div class="login-card">
    <img class="login-avatar" src="<?= e(avatar_url()) ?>" alt="" width="64" height="64">
    <h1>登录后台</h1>
    <p class="login-sub"><?= e($siteName) ?> · 管理入口</p>

    <form class="login-form" method="post" action="<?= e(admin_url('login')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <label>账号
        <input type="text" name="username" autocomplete="username" required autofocus>
      </label>
      <label>密码
        <input type="password" name="password" autocomplete="current-password" required>
      </label>
      <button class="btn btn-primary login-btn" type="submit">进入后台</button>
    </form>

    <a class="login-back" href="<?= e(url('/')) ?>"><?= icon('left') ?>返回站点</a>
  </div>
</div>
