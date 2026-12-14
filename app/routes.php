<?php
/**
 * 路由表
 * 前台：文章 / 连载 / 相册 / 作品 / 关于 / 友链 / 搜索
 * 后台：/admin/...
 */
declare(strict_types=1);

$ap = '/' . trim((string) config('app.admin_path', 'admin'), '/');

return [
    /* ---------------- 前台 ---------------- */
    ['GET',  '/',                        'Home@index'],
    ['GET',  '/posts',                   'Post@index'],
    ['GET',  '/archive',                 'Post@archive'],
    ['GET',  '/category/{id}',           'Post@category'],
    ['GET',  '/tag/{id}',                'Post@tag'],
    ['GET',  '/post/{id}.html',          'Post@show'],

    ['GET',  '/books',                   'Book@index'],
    ['GET',  '/book/{id}',               'Book@show'],
    ['GET',  '/book/{id}/{cid}.html',    'Chapter@show'],

    ['GET',  '/photos',                  'Album@index'],
    ['GET',  '/album/{id}',              'Album@show'],

    ['GET',  '/works',                   'Work@index'],
    ['GET',  '/about',                   'Page@about'],
    ['GET',  '/links',                   'Page@links'],
    ['POST', '/links/apply',             'Page@applyLink'],

    ['GET',  '/search',                  'Search@index'],
    ['GET',  '/rss',                     'Page@rss'],
    ['GET',  '/rss.xml',                 'Feed@rss'],
    ['GET',  '/feed',                    'Feed@rss'],
    ['GET',  '/sitemap.xml',             'Feed@sitemap'],
    ['GET',  '/robots.txt',              'Feed@robots'],

    ['POST', '/like',                    'Api@like'],
    ['POST', '/comment',                 'Comment@store'],

    /* ---------------- 后台 ---------------- */
    ['GET',  $ap . '/login',             'Admin\AuthController@form'],
    ['POST', $ap . '/login',             'Admin\AuthController@login'],
    ['POST', $ap . '/logout',            'Admin\AuthController@logout'],
    ['GET',  $ap,                        'Admin\DashboardController@index'],
    ['GET',  $ap . '/',                  'Admin\DashboardController@index'],

    ['GET',  $ap . '/posts',             'Admin\PostController@index'],
    ['GET',  $ap . '/posts/edit',        'Admin\PostController@edit'],
    ['POST', $ap . '/posts/save',        'Admin\PostController@save'],
    ['POST', $ap . '/posts/delete',      'Admin\PostController@delete'],
    ['POST', $ap . '/posts/status',      'Admin\PostController@status'],
    ['POST', $ap . '/preview',           'Admin\PostController@preview'],

    ['GET',  $ap . '/categories',        'Admin\TaxonomyController@categories'],
    ['POST', $ap . '/categories/save',   'Admin\TaxonomyController@saveCategory'],
    ['POST', $ap . '/categories/delete', 'Admin\TaxonomyController@deleteCategory'],
    ['GET',  $ap . '/tags',              'Admin\TaxonomyController@tags'],
    ['POST', $ap . '/tags/save',         'Admin\TaxonomyController@saveTag'],
    ['POST', $ap . '/tags/delete',       'Admin\TaxonomyController@deleteTag'],

    ['GET',  $ap . '/books',             'Admin\BookController@index'],
    ['GET',  $ap . '/books/edit',        'Admin\BookController@edit'],
    ['POST', $ap . '/books/save',        'Admin\BookController@save'],
    ['POST', $ap . '/books/delete',      'Admin\BookController@delete'],

    ['GET',  $ap . '/chapters',          'Admin\ChapterController@index'],
    ['GET',  $ap . '/chapters/edit',     'Admin\ChapterController@edit'],
    ['POST', $ap . '/chapters/save',     'Admin\ChapterController@save'],
    ['POST', $ap . '/chapters/delete',   'Admin\ChapterController@delete'],
    ['POST', $ap . '/chapters/import',   'Admin\ChapterController@import'],
    ['POST', $ap . '/chapters/sort',     'Admin\ChapterController@sort'],

    ['GET',  $ap . '/albums',            'Admin\AlbumController@index'],
    ['GET',  $ap . '/albums/edit',       'Admin\AlbumController@edit'],
    ['POST', $ap . '/albums/save',       'Admin\AlbumController@save'],
    ['POST', $ap . '/albums/delete',     'Admin\AlbumController@delete'],
    ['POST', $ap . '/photos/upload',     'Admin\AlbumController@upload'],
    ['POST', $ap . '/photos/save',       'Admin\AlbumController@savePhoto'],
    ['POST', $ap . '/photos/delete',     'Admin\AlbumController@deletePhoto'],

    ['GET',  $ap . '/works',             'Admin\WorkController@index'],
    ['GET',  $ap . '/works/edit',        'Admin\WorkController@edit'],
    ['POST', $ap . '/works/save',        'Admin\WorkController@save'],
    ['POST', $ap . '/works/delete',      'Admin\WorkController@delete'],

    ['GET',  $ap . '/comments',          'Admin\CommentController@index'],
    ['POST', $ap . '/comments/action',   'Admin\CommentController@action'],

    ['GET',  $ap . '/links',             'Admin\LinkController@index'],
    ['POST', $ap . '/links/save',        'Admin\LinkController@save'],
    ['POST', $ap . '/links/delete',      'Admin\LinkController@delete'],
    ['POST', $ap . '/links/approve',     'Admin\LinkController@approve'],
    ['POST', $ap . '/links/reject',      'Admin\LinkController@reject'],
    ['POST', $ap . '/links/delete-request', 'Admin\LinkController@deleteRequest'],
    ['POST', $ap . '/links/recheck',     'Admin\LinkController@recheck'],

    ['GET',  $ap . '/settings',          'Admin\SettingController@index'],
    ['POST', $ap . '/settings',          'Admin\SettingController@save'],

    ['GET',  $ap . '/profile',           'Admin\ProfileController@index'],
    ['POST', $ap . '/profile',           'Admin\ProfileController@save'],

    ['GET',  $ap . '/backup',            'Admin\BackupController@index'],
    ['POST', $ap . '/backup/create',     'Admin\BackupController@create'],
    ['GET',  $ap . '/backup/download',   'Admin\BackupController@download'],

    ['POST', $ap . '/upload',            'Admin\UploadController@image'],
];
