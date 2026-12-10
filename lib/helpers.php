<?php
/**
 * 全局辅助函数
 * 夭获博客 · yaohuo-blog
 */
declare(strict_types=1);

/** HTML 转义 */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 读取配置：config('db.host') */
function config(?string $key = null, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $file = YH_ROOT . '/config.php';
        $cfg = is_file($file) ? require $file : [];
        if (!is_array($cfg)) {
            $cfg = [];
        }
    }
    if ($key === null) {
        return $cfg;
    }
    $value = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** 站点绝对/相对地址 */
function url(string $path = ''): string
{
    $base = rtrim((string) config('app.url', ''), '/');
    return $base . '/' . ltrim($path, '/');
}

/** 静态资源地址（带版本号破缓存） */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/')) . '?v=' . APP_VERSION;
}

/** 上传文件地址 */
function upload_url(?string $path): string
{
    if (!$path) {
        return asset('img/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url('uploads/' . ltrim($path, '/'));
}

/** 站点设置读取 */
function setting(string $key, mixed $default = ''): mixed
{
    return App\Lib\Settings::get($key, $default);
}

/** 后台地址 */
function admin_url(string $path = ''): string
{
    $base = (string) config('app.admin_path', 'admin');
    return url($base . ($path ? '/' . ltrim($path, '/') : ''));
}

/** 读取 POST 参数 */
function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

/** 读取 GET 参数 */
function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/** 是否 POST 请求 */
function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** 是否 AJAX */
function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

/** CSRF 隐藏字段 */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(App\Lib\Csrf::token()) . '">';
}

/** 跳转 */
function redirect(string $path, int $code = 302): never
{
    $to = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $to, true, $code);
    exit;
}

/** 写入一条 flash 消息 */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** 取出并清空 flash */
function flashes(): array
{
    $list = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $list;
}

/** 当前时间字符串 */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/** 日期格式化 */
function fmt_date(?string $datetime, string $format = 'Y年n月j日'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/** 相对时间 */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return '刚刚';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' 分钟前';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' 小时前';
    }
    if ($diff < 86400 * 30) {
        return floor($diff / 86400) . ' 天前';
    }
    return date('Y-m-d', $ts);
}

/** 去掉 HTML 标签并截断 */
function excerpt_of(?string $html, int $len = 120, string $tail = '…'): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $html)));
    if (mb_strlen($text, 'UTF-8') <= $len) {
        return $text;
    }
    return mb_substr($text, 0, $len, 'UTF-8') . $tail;
}

/** 头像地址 */
function avatar_url(?string $path = null): string
{
    $path = $path ?: (string) setting('site_avatar', '');
    if ($path === '') {
        return asset('img/avatar.jpg');
    }
    return upload_url($path);
}

/** 输出 JSON 并结束 */
function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** 中断请求 */
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $message ?: '请求失败'], $code);
    }
    $fallback = ['404' => '页面不存在', '403' => '没有权限', '419' => '页面已过期，请刷新重试', '500' => '服务器开小差了'];
    $title = $fallback[(string) $code] ?? '出错了';
    if (is_file(YH_ROOT . '/views/error.php')) {
        App\Lib\View::render('error', array_merge(App\Lib\Site::context(), [
            'code'      => $code,
            'title'     => $title,
            'message'   => $message,
            'pageTitle' => $title,
            'noIndex'   => true,
        ]), 'front/layout');
        exit;
    }
    echo $title . ($message ? '：' . e($message) : '');
    exit;
}

/** 取数组值（带默认） */
function arr(array $a, string $k, mixed $d = null): mixed
{
    return array_key_exists($k, $a) ? $a[$k] : $d;
}

/** 安全整数 */
function to_int(mixed $v, int $default = 0): int
{
    return is_numeric($v) ? (int) $v : $default;
}

/** 当前请求路径（不含查询串） */
function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim((string) config('app.url', ''), '/');
    if ($base && str_starts_with($uri, parse_url($base, PHP_URL_PATH) ?: '')) {
        $uri = substr($uri, strlen((string) parse_url($base, PHP_URL_PATH)));
    }
    return '/' . trim($uri, '/');
}

/** 内联 SVG 图标 */
function icon(string $name, string $class = ''): string
{
    $cls = 'icon' . ($class !== '' ? ' ' . $class : '');
    return '<svg class="' . $cls . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"></use></svg>';
}

/** 数字格式化：1234 => 1.2k，12000 => 1.2w */
function num_short(int|float $n): string
{
    $n = (float) $n;
    if ($n >= 10000) {
        return rtrim(rtrim(number_format($n / 10000, 1, '.', ''), '0'), '.') . 'w';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.') . 'k';
    }
    return (string) (int) $n;
}

/** 主题色种子：设置里的 key 或自定义色 */
function theme_seed_hex(): string
{
    $key = (string) setting('theme_seed', 'zhusha');
    if ($key === 'custom') {
        $hex = (string) setting('theme_custom_seed', '#9A3E2E');
        return App\Lib\Palette::parseHex($hex) ? $hex : App\Lib\Palette::defaultSeed();
    }
    return (string) (App\Lib\Palette::PRESETS[$key][1] ?? App\Lib\Palette::defaultSeed());
}

/** 预计阅读分钟数（中文约 400 字/分钟） */
function reading_minutes(?string $text): int
{
    $len = mb_strlen(strip_tags((string) $text), 'UTF-8');
    return max(1, (int) ceil($len / 400));
}

/** 搜索结果关键词高亮 */
function highlight_text(?string $text, string $keyword): string
{
    $html = e((string) $text);
    $kw = trim($keyword);
    if ($kw === '') {
        return $html;
    }
    $quoted = preg_quote(e($kw), '/');
    $out = preg_replace('/(' . $quoted . ')/iu', '<mark>$1</mark>', $html);
    return $out ?? $html;
}

