<?php
/**
 * 文件上传：校验、缩放、缩略图
 */
declare(strict_types=1);

namespace App\Lib;

use RuntimeException;

final class Upload
{
    public const MAX_IMAGE_BYTES = 15 * 1024 * 1024;
    public const MAX_FILE_BYTES  = 30 * 1024 * 1024;

    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * 保存一张图片，返回相对路径信息
     * @return array{path:string,thumb:string,width:int,height:int}
     */
    public static function image(array $file, string $subdir = ''): array
    {
        self::assertUpload($file);
        if ((int) $file['size'] > self::MAX_IMAGE_BYTES) {
            throw new RuntimeException('图片不能超过 15MB');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info['mime'])) {
            throw new RuntimeException('无法识别的图片文件');
        }
        $mime = (string) $info['mime'];
        if (!isset(self::MIME_EXT[$mime])) {
            throw new RuntimeException('只支持 JPG / PNG / WebP / GIF');
        }
        $ext = self::MIME_EXT[$mime];

        $subdir = trim($subdir, '/');
        $relDir = date('Y/m') . ($subdir !== '' ? '/' . $subdir : '');
        $absDir = YH_ROOT . '/uploads/' . $relDir;
        if (!is_dir($absDir) && !mkdir($absDir, 0775, true) && !is_dir($absDir)) {
            throw new RuntimeException('上传目录不可写');
        }

        $name = Str::random(12) . '.' . $ext;
        $relPath = $relDir . '/' . $name;
        $absPath = YH_ROOT . '/uploads/' . $relPath;

        if ($mime === 'image/gif') {
            // GIF 保留原文件（动画）
            if (!move_uploaded_file($file['tmp_name'], $absPath)) {
                throw new RuntimeException('文件保存失败');
            }
            $width = (int) $info[0];
            $height = (int) $info[1];
            $thumbRel = $relPath;
        } else {
            $src = self::createImage($file['tmp_name'], $mime);
            if (!$src) {
                throw new RuntimeException('图片解析失败');
            }
            $srcW = imagesx($src);
            $srcH = imagesy($src);
            $maxW = 2200;
            if ($srcW > $maxW) {
                $newH = (int) round($srcH * $maxW / $srcW);
                $resized = self::resize($src, $maxW, $newH);
                imagedestroy($src);
                $src = $resized;
                $srcW = $maxW;
                $srcH = $newH;
            }
            self::save($src, $absPath, $mime);
            imagedestroy($src);

            $thumbRel = $relDir . '/' . pathinfo($name, PATHINFO_FILENAME) . '_thumb.' . $ext;
            $thumbPath = YH_ROOT . '/uploads/' . $thumbRel;
            $thumbSrc = self::createImage($absPath, $mime);
            if ($thumbSrc) {
                $tw = imagesx($thumbSrc);
                $th = imagesy($thumbSrc);
                $maxT = 720;
                if ($tw > $maxT) {
                    $nh = (int) round($th * $maxT / $tw);
                    $thumb = self::resize($thumbSrc, $maxT, $nh);
                    imagedestroy($thumbSrc);
                    $thumbSrc = $thumb;
                    $tw = $maxT;
                    $th = $nh;
                }
                self::save($thumbSrc, $thumbPath, $mime);
                imagedestroy($thumbSrc);
            } else {
                $thumbRel = $relPath;
            }
            $width = $srcW;
            $height = $srcH;
        }

        return [
            'path'   => $relPath,
            'thumb'  => $thumbRel,
            'width'  => $width,
            'height' => $height,
        ];
    }

    /** 保存临时文件（导入 txt/zip 用），返回绝对路径 */
    public static function temp(array $file, array $allowedExt): string
    {
        self::assertUpload($file);
        if ((int) $file['size'] > self::MAX_FILE_BYTES) {
            throw new RuntimeException('文件不能超过 30MB');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            throw new RuntimeException('不支持的文件类型：' . $ext);
        }
        $dir = YH_ROOT . '/storage/tmp';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('临时目录不可写');
        }
        $target = $dir . '/' . Str::random(16) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('文件保存失败');
        }
        return $target;
    }

    public static function remove(?string $relPath): void
    {
        if (!$relPath) {
            return;
        }
        $abs = YH_ROOT . '/uploads/' . ltrim(str_replace('\\', '/', $relPath), '/');
        $real = realpath($abs);
        $root = realpath(YH_ROOT . '/uploads');
        if ($real && $root && str_starts_with($real, $root) && is_file($real)) {
            @unlink($real);
        }
    }

    private static function assertUpload(array $file): void
    {
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err !== UPLOAD_ERR_OK) {
            $messages = [
                UPLOAD_ERR_INI_SIZE   => '文件超过服务器限制',
                UPLOAD_ERR_FORM_SIZE  => '文件超过表单限制',
                UPLOAD_ERR_PARTIAL    => '文件只上传了一部分',
                UPLOAD_ERR_NO_FILE    => '没有选择文件',
                UPLOAD_ERR_NO_TMP_DIR => '缺少临时目录',
                UPLOAD_ERR_CANT_WRITE => '写入磁盘失败',
                UPLOAD_ERR_EXTENSION  => '被 PHP 扩展拦截',
            ];
            throw new RuntimeException($messages[$err] ?? '上传失败');
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('非法的上传请求');
        }
    }

    private static function createImage(string $path, string $mime): ?\GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default      => false,
        };
        return $img instanceof \GdImage ? $img : null;
    }

    private static function resize(\GdImage $src, int $width, int $height): \GdImage
    {
        $dst = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, max(1, $width), max(1, $height), $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, max(1, $width), max(1, $height), imagesx($src), imagesy($src));
        return $dst;
    }

    private static function save(\GdImage $img, string $path, string $mime): void
    {
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $path, 88),
            'image/png'  => imagepng($img, $path, 7),
            'image/webp' => imagewebp($img, $path, 88),
            default      => false,
        };
        if (!$ok) {
            throw new RuntimeException('图片写入失败');
        }
    }
}
