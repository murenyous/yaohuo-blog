<?php
/**
 * 后台：个人资料
 * @var array $me
 */
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">个人资料</h2>
    <p class="admin-muted">账号：<?= e($me['username']) ?> · 注册于 <?= e(fmt_date($me['created_at'] ?? '', 'Y-m-d')) ?></p>
  </div>
</div>

<form method="post" action="<?= e(admin_url('profile')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="two-col" style="align-items:start">
    <section class="form-card">
      <header class="panel-head"><h3>基本信息</h3></header>
      <div class="stack" style="gap:14px">
        <div class="field-block" style="align-items:center;gap:10px">
          <img src="<?= e(avatar_url($me['avatar'] ?? '')) ?>" alt="" style="width:84px;height:84px;border-radius:26px;object-fit:cover;box-shadow:var(--shadow-1)">
          <input class="input" type="file" name="avatar" accept="image/*">
        </div>
        <div class="field-block">
          <span class="field-label">昵称</span>
          <input class="input" type="text" name="nickname" value="<?= e($me['nickname']) ?>" required>
        </div>
        <div class="field-block">
          <span class="field-label">邮箱 <small class="admin-muted">不会公开</small></span>
          <input class="input" type="email" name="email" value="<?= e($me['email'] ?? '') ?>">
        </div>
      </div>
    </section>

    <section class="form-card">
      <header class="panel-head"><h3>修改密码</h3></header>
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">当前密码</span>
          <input class="input" type="password" name="current_password" autocomplete="current-password">
        </div>
        <div class="field-block">
          <span class="field-label">新密码 <small class="admin-muted">至少 8 位，留空则不修改</small></span>
          <input class="input" type="password" name="new_password" autocomplete="new-password">
        </div>
        <div class="field-block">
          <span class="field-label">确认新密码</span>
          <input class="input" type="password" name="confirm_password" autocomplete="new-password">
        </div>
        <p class="field-hint">修改密码后不会强制退出登录。</p>
      </div>
    </section>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存资料</button>
  </div>
</form>
