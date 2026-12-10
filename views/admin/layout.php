<?php
/**
 * 后台布局
 * @var string $content
 */
use App\Lib\Auth;
use App\Lib\Palette;
use App\Lib\View;

$siteName = (string) setting('site_name', '夭获博客');
$avatar = avatar_url();
$seedHex = theme_seed_hex();
$tokens = Palette::tokens($seedHex);
$vars = static function (array $t): string {
    $out = '';
    foreach ($t as $k => $v) {
        $out .= '--md-' . $k . ':' . $v . ';';
    }
    return $out;
};
$themeCss = ':root{' . $vars($tokens['light']) . '}:root[data-theme="dark"]{' . $vars($tokens['dark']) . '}'
    . Palette::fullCss((string) setting('theme_custom_seed', '#9A3E2E'), (string) setting('theme_seed', 'zhusha'));
$currentUser = $user ?? Auth::user();
$nickname = (string) ($currentUser['nickname'] ?? '管理员');
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light" data-seed="<?= e((string) setting('theme_seed', 'zhusha')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($adminTitle ?: '后台') . ' · ' . $siteName) ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<style id="md-theme"><?= $themeCss ?></style>
<link rel="stylesheet" href="<?= e(asset('css/md3e.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script>
(function () {
  try {
    var mode = localStorage.getItem('yh-mode') || '<?= e((string) setting('theme_default_mode', 'auto')) ?>';
    var seed = localStorage.getItem('yh-seed') || '<?= e((string) setting('theme_seed', 'zhusha')) ?>';
    var dark = mode === 'dark' || (mode === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
    var el = document.documentElement;
    el.setAttribute('data-theme', dark ? 'dark' : 'light');
    el.setAttribute('data-seed', seed);
  } catch (e) {}
})();
</script>
</head>
<body class="admin-body">
<?php View::partial('front/partials/icons'); ?>

<div class="admin-shell">
  <aside class="admin-side" id="adminSide">
    <a class="admin-brand" href="<?= e(admin_url()) ?>">
      <img src="<?= e($avatar) ?>" alt="" width="38" height="38">
      <span><strong><?= e($siteName) ?></strong><small>管理后台</small></span>
    </a>

    <nav class="admin-nav" aria-label="后台导航">
      <?php foreach ($adminNav as $item): ?>
        <a class="admin-nav-link <?= $activeMenu === $item['key'] ? 'is-active' : '' ?>" href="<?= e($item['url']) ?>">
          <?= icon($item['icon']) ?>
          <span><?= e($item['label']) ?></span>
          <?php if (!empty($item['badge'])): ?><em class="admin-badge"><?= (int) $item['badge'] ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="admin-side-foot">
      <a class="admin-nav-link" href="<?= e(url('/')) ?>" target="_blank"><?= icon('eye') ?><span>查看站点</span></a>
      <a class="admin-nav-link" href="<?= e(admin_url('profile')) ?>"><?= icon('user') ?><span>个人资料</span></a>
      <form method="post" action="<?= e(admin_url('logout')) ?>">
        <?= csrf_field() ?>
        <button class="admin-nav-link admin-logout" type="submit"><?= icon('left') ?><span>退出登录</span></button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-top">
      <button class="icon-btn admin-menu-btn" type="button" data-admin-menu aria-label="菜单"><?= icon('menu') ?></button>
      <div class="admin-top-title">
        <h1><?= e($adminTitle ?: '后台') ?></h1>
        <?php if (!empty($adminSubtitle)): ?><p><?= e($adminSubtitle) ?></p><?php endif; ?>
      </div>
      <div class="admin-top-actions">
        <button class="icon-btn" type="button" data-open="theme" aria-label="外观"><?= icon('palette') ?></button>
        <a class="admin-user" href="<?= e(admin_url('profile')) ?>">
          <img src="<?= e(avatar_url($currentUser['avatar'] ?? '')) ?>" alt="" width="34" height="34">
          <span><?= e($nickname) ?></span>
        </a>
      </div>
    </header>

    <main class="admin-content"><?= $content ?></main>
  </div>
</div>

<dialog class="sheet" id="themeSheet" aria-label="外观设置">
  <div class="sheet-head">
    <h3>外观</h3>
    <button class="icon-btn" type="button" data-close="theme" aria-label="关闭"><?= icon('close') ?></button>
  </div>
  <div class="sheet-body">
    <div class="field">
      <span class="field-label">明暗</span>
      <div class="segmented" role="group" aria-label="明暗模式">
        <button type="button" data-mode="auto">跟随系统</button>
        <button type="button" data-mode="light">浅色</button>
        <button type="button" data-mode="dark">深色</button>
      </div>
    </div>
    <div class="field">
      <span class="field-label">主题色</span>
      <div class="swatches">
        <?php foreach (Palette::PRESETS as $key => [$label, $hex]): ?>
          <button type="button" class="swatch" data-seed="<?= e($key) ?>" style="--swatch:<?= e($hex) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>
    <button type="button" class="text-btn" data-theme-reset>恢复默认外观</button>
  </div>
</dialog>

<div class="snackbar" id="snackbar" role="status" aria-live="polite"></div>
<div id="flash-data" data-flash="<?= e(json_encode(flashes(), JSON_UNESCAPED_UNICODE)) ?>" hidden></div>

<script>
window.YH = {
  base: <?= json_encode(url('/'), JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(App\Lib\Csrf::token(), JSON_UNESCAPED_SLASHES) ?>,
  defaultSeed: <?= json_encode((string) setting('theme_seed', 'zhusha')) ?>,
  mode: <?= json_encode((string) setting('theme_default_mode', 'auto')) ?>,
  admin: <?= json_encode(admin_url(), JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
