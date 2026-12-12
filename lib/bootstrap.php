<?php
/**
 * 应用引导：常量、自动加载、错误处理、会话
 */
declare(strict_types=1);

define('YH_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.5.2');

require YH_ROOT . '/lib/helpers.php';

/* ---------- 自动加载 ---------- */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = substr($class, strlen($prefix));
    $rel = str_replace('\\', '/', $rel);

    if (str_starts_with($rel, 'Controllers/')) {
        $file = YH_ROOT . '/app/' . $rel . '.php';
    } elseif (str_starts_with($rel, 'Models/')) {
        $file = YH_ROOT . '/app/' . $rel . '.php';
    } elseif (str_starts_with($rel, 'Lib/')) {
        $file = YH_ROOT . '/lib/' . substr($rel, 4) . '.php';
    } else {
        $file = YH_ROOT . '/lib/' . $rel . '.php';
    }
    if (is_file($file)) {
        require $file;
    }
});

/* ---------- 错误处理 ---------- */
$isDebug = (bool) config('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');

$logDir = YH_ROOT . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/app.log');

set_exception_handler(static function (Throwable $e) use ($isDebug): void {
    error_log('[EXCEPTION] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if ($isDebug) {
        echo '<pre style="padding:24px;font:14px/1.6 ui-monospace,monospace;white-space:pre-wrap">';
        echo e($e->getMessage()) . "\n\n" . e($e->getFile()) . ':' . $e->getLine() . "\n\n";
        echo e($e->getTraceAsString());
        echo '</pre>';
    } else {
        echo '服务器开小差了，请稍后再试。';
    }
    exit;
});

/* ---------- 时区 ---------- */
date_default_timezone_set((string) config('app.timezone', 'Asia/Shanghai'));

/* ---------- 会话 ---------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('YHSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => str_starts_with((string) config('app.url', ''), 'https://'),
    ]);
    session_start();
}
