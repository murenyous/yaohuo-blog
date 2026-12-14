<?php
/**
 * 前台布局（v1.5：侧边栏导航）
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
$backUrl = $backUrl ?? '';
$pageHeading = $pageHeading ?? '';
$sectionLabel = '';
foreach ($nav as $__navItem) {
    if ($__navItem['key'] === $activeNav) {
        $sectionLabel = $__navItem['label'];
        break;
    }
}
$isHome = $activeNav === 'home' || $activeNav === '';
$headingText = $pageHeading !== '' ? $pageHeading : ($sectionLabel ?: $siteName);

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
<link rel="stylesheet" href="<?= e(asset('css/shell.css')) ?>">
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

<div class="site-shell">
  <aside class="side" id="siteSide" aria-label="站点导航">
    <div class="side-head">
      <a class="side-brand" href="<?= e(url('/')) ?>">
        <img src="<?= e($siteAvatar) ?>" alt="" width="40" height="40">
        <span><strong><?= e($siteName) ?></strong><small><?= e($siteSubtitle) ?></small></span>
      </a>
      <button class="icon-btn side-close" type="button" data-close="side" aria-label="收起菜单"><?= icon('close') ?></button>
    </div>

    <form class="side-search" method="get" action="<?= e(url('search')) ?>" role="search">
      <?= icon('search') ?>
      <input type="search" name="q" value="<?= e((string) get('q', '')) ?>" placeholder="搜索文章、章节…" autocomplete="off" aria-label="搜索">
    </form>

    <nav class="side-nav" aria-label="主栏目">
      <?php foreach ($nav as $item): ?>
        <a class="side-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>" href="<?= e($item['url']) ?>">
          <?= icon($item['key'] === 'home' ? 'home' : ($item['key'] === 'posts' ? 'article' : ($item['key'] === 'books' ? 'book' : ($item['key'] === 'photos' ? 'photo' : ($item['key'] === 'works' ? 'work' : ($item['key'] === 'about' ? 'user' : 'link')))))) ?>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
      <a class="side-link <?= $activeNav === 'archive' ? 'is-active' : '' ?>" href="<?= e(url('archive')) ?>">
        <?= icon('clock') ?><span>归档</span>
      </a>
    </nav>

    <div class="side-foot">
      <button class="side-link side-theme" type="button" data-theme-toggle aria-pressed="false">
        <span class="icon side-theme-icon"><?= icon('moon') ?></span>
        <span>深色模式</span>
        <em class="side-theme-state">跟随系统</em>
      </button>
      <a class="side-link <?= $activeNav === 'rss' ? 'is-active' : '' ?>" href="<?= e(url('rss')) ?>"><?= icon('rss') ?><span>RSS 订阅</span></a>
      <?php if (!empty($githubUrl)): ?>
        <a class="side-link" href="<?= e($githubUrl) ?>" target="_blank" rel="noopener"><?= icon('link') ?><span>GitHub</span></a>
      <?php endif; ?>
      <?php if (Auth::check()): ?>
        <a class="side-link" href="<?= e(admin_url()) ?>"><?= icon('settings') ?><span>管理后台</span></a>
      <?php endif; ?>
    </div>
  </aside>

  <div class="side-scrim" id="sideScrim" hidden></div>

  <div class="site-main">
    <header class="app-bar desk-bar" id="appBar">
      <div class="app-bar-inner">
        <a class="brand" href="<?= e(url('/')) ?>">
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
          <a class="nav-link <?= $activeNav === 'archive' ? 'is-active' : '' ?>" href="<?= e(url('archive')) ?>">归档</a>
        </nav>
        <div class="app-bar-actions">
          <a class="icon-btn" href="<?= e(url('search')) ?>" aria-label="搜索"><?= icon('search') ?></a>
          <button class="icon-btn" type="button" data-theme-toggle aria-label="切换深色模式">
            <span class="side-theme-icon"><?= icon('moon') ?></span>
          </button>
          <?php if (Auth::check()): ?>
            <a class="icon-btn" href="<?= e(admin_url()) ?>" aria-label="后台"><?= icon('settings') ?></a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <header class="mobile-top">
      <?php if ($backUrl !== ''): ?>
        <a class="icon-btn mt-back" href="<?= e($backUrl) ?>" aria-label="返回"><?= icon('left') ?></a>
      <?php endif; ?>
      <?php if ($isHome): ?>
        <a class="mobile-brand" href="<?= e(url('/')) ?>">
          <img src="<?= e($siteAvatar) ?>" alt="" width="32" height="32">
          <span><?= e($siteName) ?></span>
        </a>
      <?php else: ?>
        <span class="mobile-title"><?= e($headingText) ?></span>
      <?php endif; ?>
      <button class="icon-btn mt-menu" type="button" data-open="side" aria-label="打开菜单"><?= icon('menu') ?></button>
    </header>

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
          <a href="<?= e(url('archive')) ?>">归档</a>
          <a href="<?= e(url('rss')) ?>">RSS</a>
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
            <?php if (!empty($beianUrl)): ?>
              <a href="<?= e($beianUrl) ?>" target="_blank" rel="noopener"><?= e($beian) ?></a>
            <?php else: ?>
              <span><?= e($beian) ?></span>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </footer>
  </div>
</div>

<button class="fab" id="toTop" type="button" aria-label="回到顶部" hidden><?= icon('arrow-up') ?></button>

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
