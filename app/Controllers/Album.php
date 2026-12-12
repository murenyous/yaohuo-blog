<?php
/**
 * 摄影：相册列表与相册详情
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Markdown;
use App\Models\Album as AlbumModel;

final class Album extends Controller
{
    public function index(): void
    {
        $albums = AlbumModel::all();
        $this->view('front/photos', [
            'activeNav' => 'photos',
            'pageTitle' => '摄影',
            'albums'    => $albums,
        ]);
    }

    public function show(string $id): void
    {
        $album = AlbumModel::find((int) $id);
        if (!$album) {
            abort(404, '相册不存在');
        }
        $photos = AlbumModel::photos((int) $album['id']);

        $this->view('front/album', [
            'activeNav'    => 'photos',
            'backUrl'      => url('photos'),
            'pageHeading'  => '摄影',
            'pageTitle'    => $album['title'],
            'pageDesc'     => $album['description'],
            'ogImage'      => $photos ? upload_url($photos[0]['thumb']) : '',
            'album'        => $album,
            'photos'       => $photos,
        ]);
    }
}
