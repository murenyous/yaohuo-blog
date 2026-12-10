<?php
/**
 * 前台布局
 * @var string $content
 */
use App\Lib\Auth;
use App\Lib\Palette;
use App\Lib\View;

$titleText = trim((string) $pageTitle) !== ''
    ? $pageTitle . ' · ' . $siteName
    : $siteName . ($siteSubtitle ? ' · ' . $siteSubtitle : '');
$descText = trim((string) $pageDesc) !== '' ? (string) $pageDesc : (string) setting('site_description', $siteSubtitle);
$canonical = url(ltrim(current_path(), '/'));
$seedHex = theme_seed_hex();
$tokens = Palette::tokens($seedHex);
$githubUrl = (string) setting('github_url', '');

$vars = static function (array $t): string {
    $out = '';
    foreach ($t as $k => $v) {
        $out .= '--md-' . $k . ':' . $v . ';';
    }
    return $out;
};
$themeCss = ':root{' . $vars($tokens['light']) . '}'
    . ':root[data-theme="dark"]{' . $vars($tokens['dark']) . '}'
    . Palette::fullCss($themeCustom, $themeSeed);
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light" data-seed="<?= e($themeSeed) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titleText) ?></title>
<meta name="description" content="<?= e($descText) ?>">
<meta name="keywords" content="<?= e((string) setting('site_keywords', '')) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($noIndex): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($titleText) ?>">
<meta property="og:description" content="<?= e($descText) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="alternate" type="application/rss+xml" title="<?= e($siteName) ?>" href="<?= e(url('rss.xml')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type'    => 'WebSite',
    'name'     => $siteName,
    'url'      => url('/'),
    'potentialAction' => [
        '@type'       => 'SearchAction',
        'target'      => url('search') . '?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style id="md-theme"><?= $themeCss ?></style>
<link rel="stylesheet" href="<?= e(asset('css/md3e.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/mobile.css')) ?>">
<script>
(function () {
  try {
    var mode = localStorage.getItem('yh-mode') || '<?= e($defaultMode ?: 'auto') ?>';
    var seed = localStorage.getItem('yh-seed') || '<?= e($themeSeed) ?>';
    var dark = mode === 'dark' || (mode === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
    var el = document.documentElement;
    el.setAttribute('data-theme', dark ? 'dark' : 'light');
    el.setAttribute('data-seed', seed);
    el.style.colorScheme = dark ? 'dark' : 'light';
  } catch (e) {}
})();
</script>
</head>
<body class="page-<?= e($activeNav ?: 'home') ?> <?= e($bodyClass) ?>">
<a class="skip-link" href="#main">跳到正文</a>
<?php View::partial('front/partials/icons'); ?>

<header class="app-bar" id="appBar">
  <div class="app-bar-inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($siteName) ?> 首页">
      <img class="brand-avatar" src="<?= e($siteAvatar) ?>" alt="" width="40" height="40" loading="eager">
      <span class="brand-text">
        <strong><?= e($siteName) ?></strong>
        <small><?= e($siteSubtitle) ?></small>
      </span>
    </a>

    <nav class="nav" aria-label="主导航">
      <?php foreach ($nav as $item): ?>
        <a class="nav-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="app-bar-actions">
      <button class="icon-btn" type="button" data-open="search" aria-label="搜索"><?= icon('search') ?></button>
      <button class="icon-btn" type="button" data-open="theme" aria-label="切换外观"><?= icon('palette') ?></button>
      <?php if (Auth::check()): ?>
        <a class="icon-btn" href="<?= e(admin_url()) ?>" aria-label="后台"><?= icon('settings') ?></a>
      <?php endif; ?>
      <button class="icon-btn mobile-only" type="button" data-open="menu" aria-label="菜单"><?= icon('menu') ?></button>
    </div>
  </div>
</header>

<aside class="drawer" id="drawer" hidden aria-label="移动端菜单">
  <div class="drawer-head">
    <span class="drawer-title"><?= e($siteName) ?></span>
    <button class="icon-btn" type="button" data-close="menu" aria-label="关闭"><?= icon('close') ?></button>
  </div>
  <nav class="drawer-nav">
    <?php foreach ($nav as $item): ?>
      <a class="drawer-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= e($item['url']) ?>">
        <?= icon($item['key'] === 'home' ? 'home' : ($item['key'] === 'posts' ? 'article' : ($item['key'] === 'books' ? 'book' : ($item['key'] === 'photos' ? 'photo' : ($item['key'] === 'works' ? 'work' : ($item['key'] === 'about' ? 'user' : 'link')))))) ?>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="drawer-foot">
    <a class="drawer-link" href="<?= e(url('search')) ?>"><?= icon('search') ?><span>搜索</span></a>
    <?php if (Auth::check()): ?>
      <a class="drawer-link" href="<?= e(admin_url()) ?>"><?= icon('settings') ?><span>管理后台</span></a>
    <?php endif; ?>
  </div>
</aside>

<main id="main"><?= $content ?></main>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <img src="<?= e($siteAvatar) ?>" alt="" width="44" height="44" loading="lazy">
      <div>
        <?php if (!empty($githubUrl)): ?>
          <strong><a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener"><?= e($siteName) ?></a></strong>
        <?php else: ?>
          <strong><?= e($siteName) ?></strong>
        <?php endif; ?>
        <p><?= e($siteSubtitle) ?></p>
      </div>
    </div>
    <nav class="footer-nav" aria-label="页脚导航">
      <?php foreach ($nav as $item): ?>
        <a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('rss.xml')) ?>">RSS</a>
      <?php if (!empty($githubUrl)): ?>
        <a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener">GitHub</a>
      <?php endif; ?>
    </nav>
    <div class="footer-meta">
      <span>© <?= e($startYear) ?><?= $startYear !== date('Y') ? '–' . date('Y') : '' ?>
        <?php if (!empty($githubUrl)): ?>
          <a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener"><?= e($siteName) ?></a>
        <?php else: ?>
          <?= e($siteName) ?>
        <?php endif; ?>
      </span>
      <?php if ($footerText !== ''): ?><span><?= e($footerText) ?></span><?php endif; ?>
      <?php if ($beian !== ''): ?>
        <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener"><?= e($beian) ?></a>
      <?php endif; ?>
    </div>
  </div>
</footer>

<nav class="bottom-nav mobile-only" aria-label="底部导航">
  <?php
  $bottom = [
      ['key' => 'home', 'label' => '首页', 'icon' => 'home', 'url' => url('/')],
      ['key' => 'posts', 'label' => '文章', 'icon' => 'article', 'url' => url('posts')],
      ['key' => 'books', 'label' => '连载', 'icon' => 'book', 'url' => url('books')],
      ['key' => 'photos', 'label' => '摄影', 'icon' => 'photo', 'url' => url('photos')],
      ['key' => 'works', 'label' => '作品', 'icon' => 'work', 'url' => url('works')],
  ];
  foreach ($bottom as $b): ?>
    <a class="bottom-link <?= $activeNav === $b['key'] ? 'is-active' : '' ?>" href="<?= e($b['url']) ?>">
      <span class="bottom-icon"><?= icon($b['icon']) ?></span>
      <span><?= e($b['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<button class="fab" id="toTop" type="button" aria-label="回到顶部" hidden><?= icon('arrow-up') ?></button>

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

<dialog class="sheet" id="searchSheet" aria-label="搜索">
  <div class="sheet-head">
    <h3>搜索</h3>
    <button class="icon-btn" type="button" data-close="search" aria-label="关闭"><?= icon('close') ?></button>
  </div>
  <form class="sheet-body" action="<?= e(url('search')) ?>" method="get" role="search">
    <label class="search-field">
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="搜索文章、章节…" autocomplete="off" required>
    </label>
    <p class="field-hint">支持标题、摘要与正文模糊匹配</p>
  </form>
</dialog>

<div class="snackbar" id="snackbar" role="status" aria-live="polite"></div>
<div id="flash-data" data-flash="<?= e(json_encode(flashes(), JSON_UNESCAPED_UNICODE)) ?>" hidden></div>

<script>
window.YH = {
  base: <?= json_encode(url('/'), JSON_UNESCAPED_SLASHES) ?>,
  search: <?= json_encode(url('search'), JSON_UNESCAPED_SLASHES) ?>,
  csrf: <?= json_encode(App\Lib\Csrf::token(), JSON_UNESCAPED_SLASHES) ?>,
  defaultSeed: <?= json_encode($themeSeed) ?>,
  mode: <?= json_encode($defaultMode) ?>
};
</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
