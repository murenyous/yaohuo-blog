<?php
/**
 * 站点级共享上下文（前台布局变量）
 */
declare(strict_types=1);

namespace App\Lib;

final class Site
{
    public static function context(): array
    {
        return [
            'siteName'     => (string) Settings::get('site_name', '夭获博客'),
            'siteSubtitle' => (string) Settings::get('site_subtitle', ''),
            'siteAvatar'   => avatar_url(),
            'social'       => self::social(),
            'nav'          => self::nav(),
            'themeSeed'    => (string) Settings::get('theme_seed', 'zhusha'),
            'themeCustom'  => (string) Settings::get('theme_custom_seed', '#9A3E2E'),
            'defaultMode'  => (string) Settings::get('theme_default_mode', 'auto'),
            'activeNav'    => '',
            'pageTitle'    => '',
            'pageDesc'     => '',
            'ogImage'      => '',
            'bodyClass'    => '',
            'noIndex'      => false,
            'footerText'   => (string) Settings::get('site_footer', ''),
            'beian'        => (string) Settings::get('site_beian', ''),
            'beianUrl'     => (string) Settings::get('site_beian_url', 'https://beian.miit.gov.cn/'),
            'startYear'    => (string) Settings::get('site_start_year', date('Y')),
        ];
    }

    public static function social(): array
    {
        $raw = json_decode((string) Settings::get('social_json', '[]'), true);
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_filter($raw, static fn ($i) => is_array($i) && !empty($i['url'])));
    }

    /** @return array<int, array{key:string,label:string,url:string}> */
    public static function nav(): array
    {
        return [
            ['key' => 'home',   'label' => '首页', 'url' => url('/')],
            ['key' => 'posts',  'label' => '文章', 'url' => url('posts')],
            ['key' => 'books',  'label' => '连载', 'url' => url('books')],
            ['key' => 'photos', 'label' => '摄影', 'url' => url('photos')],
            ['key' => 'works',  'label' => '作品', 'url' => url('works')],
            ['key' => 'about',  'label' => '关于', 'url' => url('about')],
            ['key' => 'links',  'label' => '友链', 'url' => url('links')],
        ];
    }
}
