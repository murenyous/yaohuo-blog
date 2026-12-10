<?php
/**
 * 后台：数据备份
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

final class BackupController extends AdminController
{
    private function backupDir(): string
    {
        $dir = YH_ROOT . '/storage/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public function index(): void
    {
        $dir = $this->backupDir();
        $files = [];
        foreach (glob($dir . '/backup-*.zip') ?: [] as $path) {
            $files[] = [
                'name' => basename($path),
                'size' => filesize($path) ?: 0,
                'time' => filemtime($path) ?: time(),
            ];
        }
        usort($files, static fn ($a, $b) => $b['time'] <=> $a['time']);

        $this->adminView('admin/backup', [
            'pageTitle'   => '数据备份',
            'activeMenu'  => 'backup',
            'adminTitle'  => '数据备份',
            'adminSubtitle' => '数据库 SQL + 上传文件，打包成一个 zip',
            'files'       => $files,
        ]);
    }

    public function create(): void
    {
        $dir = $this->backupDir();
        $name = 'backup-' . date('Ymd-His') . '.zip';
        $path = $dir . '/' . $name;

        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('无法创建压缩包');
            }
            $zip->addFromString('database.sql', $this->dumpSql());
            $zip->addFromString('README.txt', $this->readme());

            $uploads = YH_ROOT . '/uploads';
            if (is_dir($uploads)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($uploads, RecursiveDirectoryIterator::SKIP_DOTS)
                );
                foreach ($iterator as $file) {
                    if (!$file->isFile()) {
                        continue;
                    }
                    $abs = $file->getPathname();
                    $rel = 'uploads/' . ltrim(str_replace('\\', '/', substr($abs, strlen($uploads))), '/');
                    $zip->addFile($abs, $rel);
                }
            }
            $zip->close();
            $size = filesize($path) ?: 0;
            flash('success', '备份完成：' . $name . '（' . $this->humanSize($size) . '）');
        } catch (Throwable $e) {
            @unlink($path);
            flash('error', '备份失败：' . $e->getMessage());
        }
        redirect(admin_url('backup'));
    }

    public function download(): void
    {
        $name = basename((string) get('file', ''));
        if (!preg_match('/^backup-\d{8}-\d{6}\.zip$/', $name)) {
            abort(404, '文件不存在');
        }
        $path = $this->backupDir() . '/' . $name;
        if (!is_file($path)) {
            abort(404, '文件不存在');
        }
        header('Content-Type: application/zip');
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    private function dumpSql(): string
    {
        $pdo = Db::pdo();
        $out = "-- 夭获博客数据库备份\n-- 生成时间：" . date('Y-m-d H:i:s') . "\n";
        $out .= "-- 使用方法：在 phpMyAdmin 或 mysql 命令行中导入本文件\n\n";
        $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($tables as $table) {
            $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_ASSOC);
            $out .= "DROP TABLE IF EXISTS `" . $table . "`;\n";
            $out .= (string) ($create['Create Table'] ?? '') . ";\n\n";

            $rows = $pdo->query('SELECT * FROM `' . $table . '`');
            if ($rows) {
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $cols = [];
                    $vals = [];
                    foreach ($row as $col => $val) {
                        $cols[] = '`' . $col . '`';
                        $vals[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }
                    $out .= 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ");\n";
                }
            }
            $out .= "\n";
        }
        $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        return $out;
    }

    private function readme(): string
    {
        return "夭获博客数据备份\n"
            . "==================\n\n"
            . "生成时间：" . date('Y-m-d H:i:s') . "\n\n"
            . "database.sql  —— 数据库结构与全部数据，可在 phpMyAdmin 中导入恢复\n"
            . "uploads/      —— 上传的图片等文件，解压后放回站点根目录\n\n"
            . "恢复步骤：\n"
            . "1. 在宝塔新建数据库并导入 database.sql\n"
            . "2. 把 uploads 目录覆盖回站点根目录\n"
            . "3. 检查 config.php 里的数据库连接信息\n";
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
