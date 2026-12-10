<?php
/**
 * 分页
 */
declare(strict_types=1);

namespace App\Lib;

final class Pager
{
    /** @return array{page:int,pages:int,offset:int,total:int,per:int} */
    public static function info(int $total, int $per, int $page): array
    {
        $per = max(1, $per);
        $pages = max(1, (int) ceil($total / $per));
        $page = max(1, min($page, $pages));
        return [
            'page'   => $page,
            'pages'  => $pages,
            'offset' => ($page - 1) * $per,
            'total'  => $total,
            'per'    => $per,
        ];
    }

    /** 生成分页 HTML（带省略号的窗口） */
    public static function links(array $info, string $path, array $query = []): string
    {
        if (($info['pages'] ?? 1) <= 1) {
            return '';
        }
        $page = (int) $info['page'];
        $pages = (int) $info['pages'];

        $makeUrl = static function (int $p) use ($path, $query): string {
            $q = $query;
            if ($p > 1) {
                $q['page'] = $p;
            } else {
                unset($q['page']);
            }
            $qs = http_build_query($q);
            return url($path) . ($qs ? '?' . $qs : '');
        };

        $items = [];
        $items[] = ['label' => '‹', 'url' => $page > 1 ? $makeUrl($page - 1) : '', 'disabled' => $page <= 1, 'class' => 'pager-arrow'];

        $window = 2;
        $last = 0;
        for ($p = 1; $p <= $pages; $p++) {
            $show = ($p === 1 || $p === $pages || abs($p - $page) <= $window);
            if (!$show) {
                continue;
            }
            if ($last && $p - $last > 1) {
                $items[] = ['label' => '…', 'url' => '', 'disabled' => true, 'class' => 'pager-gap'];
            }
            $items[] = ['label' => (string) $p, 'url' => $makeUrl($p), 'disabled' => false, 'class' => $p === $page ? 'is-current' : ''];
            $last = $p;
        }
        $items[] = ['label' => '›', 'url' => $page < $pages ? $makeUrl($page + 1) : '', 'disabled' => $page >= $pages, 'class' => 'pager-arrow'];

        $html = '<nav class="pager" aria-label="分页">';
        foreach ($items as $it) {
            if ($it['disabled']) {
                $html .= '<span class="pager-btn ' . $it['class'] . ' is-disabled">' . e($it['label']) . '</span>';
            } else {
                $html .= '<a class="pager-btn ' . $it['class'] . '" href="' . e($it['url']) . '">' . e($it['label']) . '</a>';
            }
        }
        $html .= '</nav>';
        return $html;
    }

    /** 简单「第 x / y 页」 */
    public static function summary(array $info): string
    {
        return '<span class="pager-summary">第 ' . (int) $info['page'] . ' / ' . (int) $info['pages'] . ' 页 · 共 ' . (int) $info['total'] . ' 条</span>';
    }
}
