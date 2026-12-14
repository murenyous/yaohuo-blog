<?php
/**
 * 后台：站点设置
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Mailer;
use App\Lib\Palette;
use App\Lib\Settings;
use App\Lib\Str;
use App\Lib\Upload;
use Throwable;

final class SettingController extends AdminController
{
    public function index(): void
    {
        $this->adminView('admin/settings', [
            'pageTitle'   => '站点设置',
            'activeMenu'  => 'settings',
            'adminTitle'  => '站点设置',
            'adminSubtitle' => '改完记得保存',
            's'           => Settings::all(),
            'presets'     => Palette::PRESETS,
        ]);
    }

    public function save(): void
    {
        $textKeys = [
            'site_name', 'site_subtitle', 'site_description', 'site_keywords', 'site_url',
            'site_footer', 'site_beian', 'site_beian_url', 'site_start_year', 'per_page', 'comment_mode',
            'theme_seed', 'theme_custom_seed', 'theme_default_mode', 'links_intro', 'footer_powered',
            'github_url', 'link_site_name', 'link_site_url', 'link_site_icon', 'link_site_desc',
            'mail_host', 'mail_port', 'mail_secure', 'mail_user', 'mail_pass', 'mail_from', 'mail_to',
        ];
        foreach ($textKeys as $key) {
            if (array_key_exists($key, $_POST)) {
                Settings::set($key, trim((string) $_POST[$key]));
            }
        }

        foreach (['home_show_books', 'home_show_albums', 'home_show_works', 'link_auto_check', 'mail_enabled', 'mail_notify_link', 'mail_notify_comment'] as $key) {
            Settings::set($key, (int) post($key, 0) ? '1' : '0');
        }

        Settings::set('about_content', (string) post('about_content', ''));

        // 社交链接：每行「名称|链接|图标」
        $lines = preg_split('/\R/u', (string) post('social_text', '')) ?: [];
        $social = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 2 || $parts[1] === '') {
                continue;
            }
            $social[] = [
                'name' => Str::cut($parts[0], 20),
                'url'  => Str::normalizeUrl($parts[1]),
                'icon' => $parts[2] ?? 'link',
            ];
        }
        Settings::set('social_json', json_encode($social, JSON_UNESCAPED_UNICODE));

        // 头像
        $avatar = $_FILES['site_avatar_file'] ?? null;
        if ($avatar && ($avatar['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($avatar, 'site');
                Settings::set('site_avatar', $img['path']);
            } catch (Throwable $e) {
                flash('error', '头像上传失败：' . $e->getMessage());
            }
        }

        // OG 图
        $og = $_FILES['og_file'] ?? null;
        if ($og && ($og['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($og, 'site');
                Settings::set('seo_og_image', $img['path']);
            } catch (Throwable $e) {
                flash('error', '分享图上传失败：' . $e->getMessage());
            }
        }

        if ((int) post('test_mail', 0) === 1) {
            $result = Mailer::send(
                '【测试】' . (string) Settings::get('site_name', '夭获博客') . ' 邮件通知',
                '<p>如果你收到这封邮件，说明 SMTP 配置可用。</p><p>发送时间：' . date('Y-m-d H:i:s') . '</p>'
            );
            if ($result['ok']) {
                flash('success', '设置已保存，测试邮件已发送到 ' . Settings::get('mail_to', ''));
            } else {
                flash('error', '设置已保存，但测试邮件发送失败：' . $result['error']);
            }
        } else {
            flash('success', '设置已保存');
        }
        redirect(admin_url('settings'));
    }
}
