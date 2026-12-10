<?php
/**
 * 后台：编辑器图片上传
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Upload;
use Throwable;

final class UploadController extends AdminController
{
    public function image(): void
    {
        $file = $_FILES['file'] ?? null;
        if (!$file) {
            json_out(['ok' => false, 'message' => '没有收到文件'], 422);
        }
        try {
            $img = Upload::image($file, 'editor');
        } catch (Throwable $e) {
            json_out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        json_out([
            'ok'      => true,
            'url'     => upload_url($img['path']),
            'path'    => $img['path'],
            'width'   => $img['width'],
            'height'  => $img['height'],
        ]);
    }
}
