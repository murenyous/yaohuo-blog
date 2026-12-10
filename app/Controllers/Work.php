<?php
/**
 * 作品集 / 关于 / 友链
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Markdown;
use App\Models\Link as LinkModel;
use App\Models\Work as WorkModel;

final class Work extends Controller
{
    public function index(): void
    {
        $this->view('front/works', [
            'activeNav' => 'works',
            'pageTitle' => '作品',
            'works'     => WorkModel::all(),
        ]);
    }
}
