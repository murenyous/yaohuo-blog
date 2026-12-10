<?php
/**
 * 极简视图层：模板 + 布局
 */
declare(strict_types=1);

namespace App\Lib;

final class View
{
    public static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * @param string $template  views/ 下的模板名，如 front/home
     * @param array  $data      模板变量
     * @param string $layout    布局模板名，空字符串表示不套布局
     */
    public static function render(string $template, array $data = [], string $layout = 'front/layout'): void
    {
        $data = array_merge(self::$shared, $data);
        $data += [
            'pageTitle'  => '',
            'pageDesc'   => '',
            'bodyClass'  => '',
            'activeNav'  => '',
            'noIndex'    => false,
            'ogImage'    => '',
            'canonical'  => '',
        ];

        extract($data, EXTR_SKIP);
        ob_start();
        $tplFile = YH_ROOT . '/views/' . $template . '.php';
        if (!is_file($tplFile)) {
            throw new \RuntimeException('模板不存在: ' . $template);
        }
        require $tplFile;
        $content = ob_get_clean();

        if ($layout === '') {
            echo $content;
            return;
        }
        $layoutFile = YH_ROOT . '/views/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }
        require $layoutFile;
    }

    /** 局部模板（无布局，直接输出） */
    public static function partial(string $template, array $data = []): void
    {
        echo self::fetch($template, $data);
    }

    /** 捕获局部模板为字符串 */
    public static function fetch(string $template, array $data = []): string
    {
        $data = array_merge(self::$shared, $data);
        extract($data, EXTR_SKIP);
        ob_start();
        require YH_ROOT . '/views/' . $template . '.php';
        return (string) ob_get_clean();
    }
}
