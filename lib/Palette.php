<?php
/**
 * Material 3 色板生成（OKLCH 近似 HCT）
 * 从一颗种子色生成 明/暗 两套 MD3 角色色，支持任意主色。
 */
declare(strict_types=1);

namespace App\Lib;

final class Palette
{
    /** 预设主题：key => [中文名, 种子色] */
    public const PRESETS = [
        'zhusha'   => ['朱砂', '#9A3E2E'],
        'qingci'   => ['青瓷', '#00696D'],
        'dianlan'  => ['靛蓝', '#2C52A3'],
        'songlv'   => ['松绿', '#2E6B4F'],
        'hupo'     => ['琥珀', '#B26A00'],
        'meihong'  => ['玫红', '#A8365F'],
        'zihuo'    => ['紫罗兰', '#6B4B9E'],
        'tianqing' => ['天青', '#2C7A9E'],
        'shimo'    => ['石墨', '#3A3F45'],
        'shajin'   => ['沙金', '#8A6A33'],
    ];

    public static function defaultSeed(): string
    {
        return '#9A3E2E';
    }

    /** 生成完整 CSS 变量块 */
    public static function css(string $seedHex, string $name): string
    {
        $tokens = self::tokens($seedHex);
        $css = '';
        foreach (['light', 'dark'] as $mode) {
            $css .= ':root[data-theme="' . $mode . '"][data-seed="' . $name . '"]{';
            foreach ($tokens[$mode] as $role => $hex) {
                $css .= '--md-' . $role . ':' . $hex . ';';
            }
            $css .= "}\n";
        }
        return $css;
    }

    /** @return array{light:array<string,string>,dark:array<string,string>} */
    public static function tokens(string $seedHex): array
    {
        $seed = self::parseHex($seedHex) ?? self::parseHex(self::defaultSeed());
        [$L, $C, $H] = self::rgbToOklch($seed);
        $C = max(0.02, min(0.16, $C));

        $mk = static function (int $tone, float $chroma, float $hue = 0.0) use ($H): string {
            return self::toneColor($tone, $chroma, $H + $hue);
        };

        $p = fn (int $t) => $mk($t, self::chromaFor($C, $t));
        $s = fn (int $t) => $mk($t, self::chromaFor($C * 0.42, $t));
        $ter = fn (int $t) => $mk($t, self::chromaFor($C * 0.75, $t), 58.0);
        $n = fn (int $t) => $mk($t, 0.012 + $C * 0.04);

        $light = [
            'primary'                  => $p(40),
            'on-primary'               => '#FFFFFF',
            'primary-container'        => $p(90),
            'on-primary-container'     => $p(12),
            'secondary'                => $s(40),
            'on-secondary'             => '#FFFFFF',
            'secondary-container'      => $s(90),
            'on-secondary-container'   => $s(12),
            'tertiary'                 => $ter(40),
            'on-tertiary'              => '#FFFFFF',
            'tertiary-container'       => $ter(90),
            'on-tertiary-container'    => $ter(12),
            'error'                    => '#BA1A1A',
            'on-error'                 => '#FFFFFF',
            'error-container'          => '#FFDAD6',
            'on-error-container'       => '#410002',
            'surface'                  => $n(98),
            'on-surface'               => $n(12),
            'surface-variant'          => $n(91),
            'on-surface-variant'       => $n(32),
            'surface-container-lowest' => $n(100),
            'surface-container-low'    => $n(96),
            'surface-container'        => $n(94),
            'surface-container-high'   => $n(92),
            'surface-container-highest' => $n(90),
            'outline'                  => $n(52),
            'outline-variant'          => $n(81),
            'inverse-surface'          => $n(22),
            'inverse-on-surface'       => $n(95),
            'shadow'                   => '#000000',
            'scrim'                    => '#000000',
        ];

        $dark = [
            'primary'                  => $p(82),
            'on-primary'               => $p(18),
            'primary-container'        => $p(32),
            'on-primary-container'     => $p(92),
            'secondary'                => $s(82),
            'on-secondary'             => $s(18),
            'secondary-container'      => $s(32),
            'on-secondary-container'   => $s(92),
            'tertiary'                 => $ter(82),
            'on-tertiary'              => $ter(18),
            'tertiary-container'       => $ter(32),
            'on-tertiary-container'    => $ter(92),
            'error'                    => '#FFB4AB',
            'on-error'                 => '#690005',
            'error-container'          => '#93000A',
            'on-error-container'       => '#FFDAD6',
            'surface'                  => $n(7),
            'on-surface'               => $n(92),
            'surface-variant'          => $n(31),
            'on-surface-variant'       => $n(81),
            'surface-container-lowest' => $n(4),
            'surface-container-low'    => $n(10),
            'surface-container'        => $n(13),
            'surface-container-high'   => $n(18),
            'surface-container-highest' => $n(22),
            'outline'                  => $n(62),
            'outline-variant'          => $n(31),
            'inverse-surface'          => $n(92),
            'inverse-on-surface'       => $n(20),
            'shadow'                   => '#000000',
            'scrim'                    => '#000000',
        ];

        return ['light' => $light, 'dark' => $dark];
    }

    /** 中间调饱和、两端收敛 */
    private static function chromaFor(float $base, int $tone): float
    {
        $f = 1.0 - (abs($tone - 45) / 55.0) * 0.55;
        return max(0.0, $base * $f);
    }

    private static function toneColor(int $tone, float $chroma, float $hueDeg): string
    {
        $L = max(0.0, min(1.0, $tone / 100.0));
        $rgb = self::oklchToRgb($L, $chroma, $hueDeg);
        return self::rgbToHex($rgb);
    }

    /* ---------------- 颜色空间 ---------------- */

    /** @return array{0:float,1:float,2:float} */
    public static function parseHex(string $hex): ?array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return null;
        }
        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    public static function rgbToHex(array $rgb): string
    {
        $out = '#';
        foreach ($rgb as $c) {
            $out .= str_pad(dechex((int) round(max(0, min(1, $c)) * 255)), 2, '0', STR_PAD_LEFT);
        }
        return strtoupper($out);
    }

    private static function toLinear(float $c): float
    {
        return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }

    private static function fromLinear(float $c): float
    {
        return $c <= 0.0031308 ? 12.92 * $c : 1.055 * $c ** (1 / 2.4) - 0.055;
    }

    /** @return array{0:float,1:float,2:float} [L, C, H] */
    public static function rgbToOklch(array $rgb): array
    {
        $r = self::toLinear($rgb[0]);
        $g = self::toLinear($rgb[1]);
        $b = self::toLinear($rgb[2]);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;

        $l_ = self::cbrt($l);
        $m_ = self::cbrt($m);
        $s_ = self::cbrt($s);

        $L = 0.2104542553 * $l_ + 0.7936177850 * $m_ - 0.0040720468 * $s_;
        $a = 1.9779984951 * $l_ - 2.4285922050 * $m_ + 0.4505937099 * $s_;
        $bb = 0.0259040371 * $l_ + 0.7827717662 * $m_ - 0.8086757660 * $s_;

        $C = sqrt($a * $a + $bb * $bb);
        $H = rad2deg(atan2($bb, $a));
        if ($H < 0) {
            $H += 360;
        }
        return [$L, $C, $H];
    }

    /** @return array{0:float,1:float,2:float} sRGB 0..1 */
    public static function oklchToRgb(float $L, float $C, float $hueDeg): array
    {
        $rad = deg2rad($hueDeg);
        $a = $C * cos($rad);
        $b = $C * sin($rad);

        // 超出 sRGB 时二分降低 chroma
        for ($i = 0; $i < 24; $i++) {
            $rgb = self::oklabToRgb($L, $a, $b);
            if (self::inGamut($rgb)) {
                return $rgb;
            }
            $C *= 0.92;
            $a = $C * cos($rad);
            $b = $C * sin($rad);
        }
        return self::clampRgb(self::oklabToRgb($L, $a, $b));
    }

    private static function oklabToRgb(float $L, float $a, float $b): array
    {
        $l_ = $L + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $L - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $L - 0.0894841775 * $a - 1.2914855480 * $b;

        $l = $l_ ** 3;
        $m = $m_ ** 3;
        $s = $s_ ** 3;

        $r = 4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s;
        $g = -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s;
        $bb = -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s;

        return [self::fromLinear($r), self::fromLinear($g), self::fromLinear($bb)];
    }

    private static function inGamut(array $rgb): bool
    {
        foreach ($rgb as $c) {
            if ($c < -0.0005 || $c > 1.0005) {
                return false;
            }
        }
        return true;
    }

    private static function clampRgb(array $rgb): array
    {
        return [max(0.0, min(1.0, $rgb[0])), max(0.0, min(1.0, $rgb[1])), max(0.0, min(1.0, $rgb[2]))];
    }

    private static function cbrt(float $x): float
    {
        return $x < 0 ? -((-$x) ** (1 / 3)) : $x ** (1 / 3);
    }

    /** 生成指定预设/自定义色的 CSS 文本（含 :root 默认） */
    public static function fullCss(?string $customSeed = null, string $defaultKey = 'zhusha'): string
    {
        $parts = [];
        foreach (self::PRESETS as $key => [$label, $hex]) {
            $parts[] = self::css($hex, $key);
        }
        if ($customSeed && self::parseHex($customSeed)) {
            $parts[] = self::css($customSeed, 'custom');
        }
        return implode("\n", $parts);
    }
}
