<?php
/**
 * 轻量升级器：老版本安装后自动补齐新表与默认设置
 */
declare(strict_types=1);

namespace App\Lib;

use Throwable;

final class Upgrader
{
    public const VERSION = 4;

    public static function run(): void
    {
        try {
            $current = (int) Settings::get('schema_version', '1');
            if ($current >= self::VERSION) {
                return;
            }

            // v2：友链申请表
            Db::exec("CREATE TABLE IF NOT EXISTS `link_requests` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(60) NOT NULL,
                `url` VARCHAR(255) NOT NULL,
                `avatar` VARCHAR(255) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `email` VARCHAR(120) NOT NULL DEFAULT '',
                `backlink_url` VARCHAR(255) NOT NULL DEFAULT '',
                `status` VARCHAR(12) NOT NULL DEFAULT 'pending',
                `check_result` VARCHAR(16) NOT NULL DEFAULT '',
                `check_note` VARCHAR(255) NOT NULL DEFAULT '',
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `ua` VARCHAR(255) NOT NULL DEFAULT '',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `reviewed_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_status` (`status`),
                KEY `idx_url` (`url`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $siteUrl = (string) Settings::get('site_url', '');
            $siteHost = (string) (parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl);
            $defaults = [
                'schema_version'      => (string) self::VERSION,
                'github_url'          => 'https://github.com/murenyous/yaohuo-blog',
                'link_site_name'      => (string) Settings::get('site_name', ''),
                'link_site_url'       => $siteHost,
                'link_site_icon'      => rtrim($siteUrl, '/') . '/assets/img/avatar.jpg',
                'link_site_desc'      => '喜欢发一些没意义的东西。',
                'link_auto_check'     => '1',
                'mail_enabled'        => '0',
                'mail_host'           => 'smtp.qq.com',
                'mail_port'           => '465',
                'mail_secure'         => 'ssl',
                'mail_user'           => '',
                'mail_pass'           => '',
                'mail_from'           => '',
                'mail_to'             => '',
                'mail_notify_link'    => '1',
                'mail_notify_comment' => '1',
                'site_beian_url'      => 'https://beian.miit.gov.cn/',
            ];
            $all = Settings::all();
            foreach ($defaults as $key => $value) {
                if (!array_key_exists($key, $all)) {
                    Settings::set($key, $value);
                }
            }
            Settings::set('schema_version', (string) self::VERSION);
        } catch (Throwable $e) {
            // 升级失败不阻塞站点，日志里可查
            error_log('[UPGRADE] ' . $e->getMessage());
        }
    }
}
