<?php
/**
 * 后台空白布局（登录页）
 * @var string $content
 */
use App\Lib\Palette;
use App\Lib\View;

$siteName = (string) setting('site_name', '夭获博客');
$seedHex = theme_seed_hex();
$tokens = Palette::tokens($seedHex);
$vars = static function (array $t): string {
    $out = '';
    foreach ($t as $k => $v) {
        $out .= '--md-' . $k . ':' . $v . ';';
    }
    return $out;
};
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light" data-seed="<?= e((string) setting('theme_seed', 'zhusha')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? '登录') . ' · ' . $siteName) ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<style id="md-theme">:root{<?= $vars($tokens['light']) ?>}:root[data-theme="dark"]{<?= $vars($tokens['dark']) ?>}<?= Palette::fullCss((string) setting('theme_custom_seed', '#9A3E2E'), (string) setting('theme_seed', 'zhusha')) ?></style>
<link rel="stylesheet" href="<?= e(asset('css/md3e.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script>
(function () {
  try {
    var mode = localStorage.getItem('yh-mode') || 'auto';
    var dark = mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    document.documentElement.setAttribute('data-seed', localStorage.getItem('yh-seed') || '<?= e((string) setting('theme_seed', 'zhusha')) ?>');
  } catch (e) {}
})();
</script>
</head>
<body class="admin-blank">
<?php View::partial('front/partials/icons'); ?>
<?= $content ?>
<div class="snackbar" id="snackbar" role="status"></div>
<div id="flash-data" data-flash="<?= e(json_encode(flashes(), JSON_UNESCAPED_UNICODE)) ?>" hidden></div>
<script>window.YH = { base: <?= json_encode(url('/'), JSON_UNESCAPED_SLASHES) ?>, csrf: <?= json_encode(App\Lib\Csrf::token(), JSON_UNESCAPED_SLASHES) ?> };</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
