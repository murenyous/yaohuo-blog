<?php
/**
 * 夭获博客 (yaohuo-blog) · 唯一入口
 *
 * Copyright (c) 2026 夭获博客 (murenyous) · https://blog.lxlovo.top
 * MIT License · https://github.com/murenyous/yaohuo-blog
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';

if (!is_file(__DIR__ . '/config.php')) {
    header('Location: install.php');
    exit;
}

// 老版本数据自动升级（只跑一次）
App\Lib\Upgrader::run();

// 前台访问统计（后台与订阅文件不计）
$path = current_path();
$adminPrefix = '/' . trim((string) config('app.admin_path', 'admin'), '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'GET'
    && !str_starts_with($path, $adminPrefix)
    && !preg_match('#\.(xml|ico|txt)$#', $path)
    && !str_starts_with($path, '/assets/')
    && !str_starts_with($path, '/uploads/')
) {
    App\Models\Stats::track();
}

App\Lib\Router::dispatch();
