<?php
/**
 * 后台：个人资料
 */
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\Str;
use App\Lib\Upload;
use Throwable;

final class ProfileController extends AdminController
{
    public function index(): void
    {
        $this->adminView('admin/profile', [
            'pageTitle'   => '个人资料',
            'activeMenu'  => '',
            'adminTitle'  => '个人资料',
            'adminSubtitle' => '昵称与头像会显示在前台文章评论里',
            'me'          => $this->user,
        ]);
    }

    public function save(): void
    {
        $id = (int) $this->user['id'];
        $nickname = trim((string) post('nickname', ''));
        $email = trim((string) post('email', ''));
        if ($nickname === '') {
            flash('error', '昵称不能为空');
            redirect(admin_url('profile'));
        }
        $data = [
            'nickname' => Str::cut($nickname, 30),
            'email'    => $email,
        ];

        $avatar = $_FILES['avatar'] ?? null;
        if ($avatar && ($avatar['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $img = Upload::image($avatar, 'avatars');
                $data['avatar'] = $img['path'];
            } catch (Throwable $e) {
                flash('error', '头像上传失败：' . $e->getMessage());
            }
        }
        Db::update('users', $data, 'id = ?', [$id]);

        // 修改密码
        $current = (string) post('current_password', '');
        $new = (string) post('new_password', '');
        $confirm = (string) post('confirm_password', '');
        if ($current !== '' || $new !== '') {
            $row = Db::one('SELECT password FROM users WHERE id = ?', [$id]);
            if (!$row || !password_verify($current, (string) $row['password'])) {
                flash('error', '当前密码不正确');
                redirect(admin_url('profile'));
            }
            if (strlen($new) < 8) {
                flash('error', '新密码至少 8 位');
                redirect(admin_url('profile'));
            }
            if ($new !== $confirm) {
                flash('error', '两次输入的新密码不一致');
                redirect(admin_url('profile'));
            }
            Db::update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$id]);
            flash('success', '资料与密码已更新');
        } else {
            flash('success', '资料已更新');
        }
        redirect(admin_url('profile'));
    }
}
