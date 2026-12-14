<?php
/**
 * 单页：关于 / 友链（含申请）
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Auth;
use App\Lib\Db;
use App\Lib\LinkChecker;
use App\Lib\Mailer;
use App\Lib\Markdown;
use App\Lib\Str;
use App\Models\Link as LinkModel;
use App\Models\LinkRequest;
use App\Models\Post as PostModel;

final class Page extends Controller
{
    public function about(): void
    {
        $rendered = Markdown::render((string) setting('about_content', ''), 'markdown');
        $this->view('front/about', [
            'activeNav' => 'about',
            'pageTitle' => '关于',
            'pageDesc'  => '关于 ' . setting('site_name', ''),
            'html'      => $rendered['html'],
            'toc'       => $rendered['toc'],
        ]);
    }

    /** RSS 订阅说明页 */
    public function rss(): void
    {
        $posts = PostModel::paginate(8, 0);
        $this->view('front/rss', [
            'activeNav'   => 'rss',
            'pageTitle'   => 'RSS 订阅',
            'pageHeading' => 'RSS 订阅',
            'pageDesc'    => '订阅 ' . (string) setting('site_name', '') . ' 的文章更新',
            'feedUrl'     => url('rss.xml'),
            'posts'       => $posts,
        ]);
    }

    public function links(): void
    {
        $siteUrl = (string) setting('link_site_url', '');
        if ($siteUrl === '') {
            $siteUrl = (string) setting('site_url', url('/'));
        }
        $siteHost = (string) (parse_url(str_contains($siteUrl, '://') ? $siteUrl : 'https://' . $siteUrl, PHP_URL_HOST) ?: $siteUrl);

        $this->view('front/links', [
            'activeNav' => 'links',
            'pageTitle' => '友链',
            'pageDesc'  => '友情链接与友链申请',
            'links'     => LinkModel::active(),
            'intro'     => (string) setting('links_intro', ''),
            'backlink'  => [
                'name'   => (string) setting('link_site_name', setting('site_name', '')),
                'url'    => $siteHost,
                'avatar' => (string) setting('link_site_icon', url('assets/img/avatar.jpg')),
                'desc'   => (string) setting('link_site_desc', '喜欢发一些没意义的东西。'),
            ],
            'autoCheck' => (string) setting('link_auto_check', '1') === '1',
            'mailReady' => Mailer::configured(),
        ]);
    }

    /** 前台提交友链申请 */
    public function applyLink(): void
    {
        // 蜜罐
        if (trim((string) post('hp_url', '')) !== '') {
            flash('error', '提交失败，请重试');
            redirect(url('links'));
        }
        if ((int) post('agree', 0) !== 1) {
            flash('error', '请先在自己的网站上添加本站友链，并勾选确认');
            redirect(url('links') . '#apply');
        }

        $name = trim((string) post('name', ''));
        $url = Str::normalizeUrl((string) post('url', ''));
        $avatar = Str::normalizeUrl((string) post('avatar', ''));
        $description = trim((string) post('description', ''));
        $email = trim((string) post('email', ''));
        $backlink = Str::normalizeUrl((string) post('backlink_url', ''));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 30) {
            $this->applyFail('网站名不能为空，且不超过 30 字');
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->applyFail('网站地址格式不正确');
        }
        if (!filter_var($backlink, FILTER_VALIDATE_URL)) {
            $this->applyFail('请填写你网站上「友链页」的完整地址，用于检测');
        }
        if ($avatar !== '' && !filter_var($avatar, FILTER_VALIDATE_URL)) {
            $this->applyFail('头像链接格式不正确');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->applyFail('邮箱格式不正确');
        }
        if (LinkRequest::duplicate($url)) {
            $this->applyFail('这个网站已经提交过，或在友链里了');
        }

        $ipHash = substr(hash_hmac('sha256', Auth::ip(), (string) config('secret', 'yh')), 0, 32);
        $recent = (int) Db::val(
            'SELECT COUNT(*) FROM link_requests WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)',
            [$ipHash],
            '0'
        );
        if ($recent >= 2) {
            $this->applyFail('提交太频繁了，10 分钟后再试');
        }

        $id = LinkRequest::create([
            'name'         => Str::cut($name, 60),
            'url'          => Str::cut($url, 255),
            'avatar'       => Str::cut($avatar, 255),
            'description'  => Str::cut($description, 200),
            'email'        => Str::cut($email, 120),
            'backlink_url' => Str::cut($backlink, 255),
            'status'       => 'pending',
            'check_result' => '',
            'check_note'   => '',
            'ip_hash'      => $ipHash,
            'ua'           => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
            'created_at'   => now(),
        ]);

        // 自动检测回链
        $check = ['result' => '', 'note' => ''];
        if ((string) setting('link_auto_check', '1') === '1') {
            $check = LinkChecker::check($backlink);
            LinkRequest::setCheck($id, $check['result'], $check['note']);
        }

        // 邮件提醒站长
        try {
            Mailer::notifyLinkRequest(array_merge(LinkRequest::find($id) ?? [], $check));
        } catch (\Throwable) {
        }

        flash('success', '友链申请已提交，审核通过后会出现在这里。');
        redirect(url('links') . '#apply');
    }

    private function applyFail(string $message): never
    {
        flash('error', $message);
        redirect(url('links') . '#apply');
    }
}
