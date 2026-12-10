<?php
/**
 * 后台：分类与标签
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Db;
use App\Lib\Str;
use App\Models\Category;
use App\Models\Tag;

final class TaxonomyController extends AdminController
{
    public function categories(): void
    {
        $editId = (int) get('edit', 0);
        $editing = $editId > 0 ? Category::find($editId) : null;

        $this->adminView('admin/categories', [
            'pageTitle'   => '分类标签',
            'activeMenu'  => 'taxonomy',
            'adminTitle'  => '分类与标签',
            'adminSubtitle' => '分类用于归置文章，标签用于串联主题',
            'tab'         => 'categories',
            'categories'  => Category::all(),
            'editing'     => $editing,
        ]);
    }

    public function saveCategory(): void
    {
        $id = (int) post('id', 0);
        $name = trim((string) post('name', ''));
        if ($name === '') {
            flash('error', '分类名不能为空');
            redirect(admin_url('categories'));
        }
        $data = [
            'name'        => Str::cut($name, 30),
            'description' => Str::cut((string) post('description', ''), 200),
            'sort'        => (int) post('sort', 0),
        ];
        if ($id > 0) {
            Db::update('categories', $data, 'id = ?', [$id]);
            flash('success', '分类已更新');
        } else {
            $data['created_at'] = now();
            Db::insert('categories', $data);
            flash('success', '分类已添加');
        }
        redirect(admin_url('categories'));
    }

    public function deleteCategory(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            Db::update('posts', ['category_id' => 0], 'category_id = ?', [$id]);
            Db::delete('categories', 'id = ?', [$id]);
            flash('success', '分类已删除，原有文章归为未分类');
        }
        redirect(admin_url('categories'));
    }

    public function tags(): void
    {
        $this->adminView('admin/tags', [
            'pageTitle'   => '分类标签',
            'activeMenu'  => 'taxonomy',
            'adminTitle'  => '分类与标签',
            'adminSubtitle' => '标签会自动统计关联文章数',
            'tab'         => 'tags',
            'tags'        => Tag::all(),
        ]);
    }

    public function saveTag(): void
    {
        $name = trim((string) post('name', ''));
        if ($name === '') {
            flash('error', '标签名不能为空');
            redirect(admin_url('tags'));
        }
        $name = Str::cut($name, 20);
        $exists = Db::one('SELECT id FROM tags WHERE name = ?', [$name]);
        if ($exists) {
            flash('error', '这个标签已经存在');
        } else {
            Db::insert('tags', ['name' => $name, 'count' => 0, 'created_at' => now()]);
            flash('success', '标签已添加');
        }
        redirect(admin_url('tags'));
    }

    public function deleteTag(): void
    {
        $id = (int) post('id', 0);
        if ($id > 0) {
            Db::delete('post_tags', 'tag_id = ?', [$id]);
            Db::delete('tags', 'id = ?', [$id]);
            flash('success', '标签已删除');
        }
        redirect(admin_url('tags'));
    }
}
