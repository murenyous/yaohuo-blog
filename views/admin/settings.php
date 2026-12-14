<?php
/**
 * 后台：站点设置
 * @var array $s
 * @var array $presets
 */
$socialLines = '';
$social = json_decode((string) ($s['social_json'] ?? '[]'), true);
if (is_array($social)) {
    foreach ($social as $item) {
        $socialLines .= ($item['name'] ?? '') . '|' . ($item['url'] ?? '') . '|' . ($item['icon'] ?? 'link') . "\n";
    }
}
$field = static fn (string $key, string $default = ''): string => (string) ($s[$key] ?? $default);
?>
<form method="post" action="<?= e(admin_url('settings')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="settings-grid">
    <section class="form-card">
      <header class="panel-head"><h3>基本信息</h3></header>
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">站点名称</span>
          <input class="input" type="text" name="site_name" value="<?= e($field('site_name', '夭获博客')) ?>" required>
        </div>
        <div class="field-block">
          <span class="field-label">一句话简介 <small class="admin-muted">显示在首页和名片</small></span>
          <input class="input" type="text" name="site_subtitle" value="<?= e($field('site_subtitle')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">SEO 描述</span>
          <textarea class="textarea" name="site_description" rows="3"><?= e($field('site_description')) ?></textarea>
        </div>
        <div class="field-block">
          <span class="field-label">SEO 关键词 <small class="admin-muted">逗号分隔</small></span>
          <input class="input" type="text" name="site_keywords" value="<?= e($field('site_keywords')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">站点地址 <small class="admin-muted">带 https://，不要以 / 结尾</small></span>
          <input class="input" type="text" name="site_url" value="<?= e($field('site_url')) ?>">
        </div>
        <div class="form-grid">
          <div class="field-block">
            <span class="field-label">建站年份</span>
            <input class="input" type="text" name="site_start_year" value="<?= e($field('site_start_year', date('Y'))) ?>">
          </div>
          <div class="field-block">
            <span class="field-label">备案文字 <small class="admin-muted">显示在页脚的文字</small></span>
            <input class="input" type="text" name="site_beian" value="<?= e($field('site_beian')) ?>">
          </div>
        </div>
        <div class="field-block">
          <span class="field-label">备案链接 <small class="admin-muted">点击备案文字跳转的地址，留空则只显示不跳转</small></span>
          <input class="input" type="text" name="site_beian_url" value="<?= e($field('site_beian_url', 'https://beian.miit.gov.cn/')) ?>" placeholder="https://beian.miit.gov.cn/">
        </div>
        <div class="field-block">
          <span class="field-label">页脚文案</span>
          <input class="input" type="text" name="site_footer" value="<?= e($field('site_footer')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">头像 <small class="admin-muted">当前：<?= $field('site_avatar') ? '已设置' : '默认' ?></small></span>
          <div style="display:flex;align-items:center;gap:12px">
            <img src="<?= e(avatar_url()) ?>" alt="" style="width:52px;height:52px;border-radius:16px;object-fit:cover">
            <input class="input" type="file" name="site_avatar_file" accept="image/*">
          </div>
        </div>
      </div>
    </section>

    <section class="form-card">
      <header class="panel-head"><h3>外观</h3></header>
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">默认主题色</span>
          <select class="select" name="theme_seed" id="themeSeed">
            <?php foreach ($presets as $key => [$label, $hex]): ?>
              <option value="<?= e($key) ?>" <?= $field('theme_seed', 'zhusha') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
            <option value="custom" <?= $field('theme_seed') === 'custom' ? 'selected' : '' ?>>自定义颜色</option>
          </select>
        </div>
        <div class="field-block">
          <span class="field-label">自定义主色</span>
          <div style="display:flex;gap:10px;align-items:center">
            <input type="color" name="theme_custom_seed" value="<?= e($field('theme_custom_seed', '#9A3E2E')) ?>" style="width:52px;height:40px;border:0;background:none;padding:0">
            <span class="admin-muted">选择「自定义颜色」时生效</span>
          </div>
        </div>
        <div class="field-block">
          <span class="field-label">默认明暗</span>
          <select class="select" name="theme_default_mode">
            <?php foreach (['auto' => '跟随系统', 'light' => '浅色', 'dark' => '深色'] as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $field('theme_default_mode', 'auto') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-block">
          <span class="field-label">每页条数</span>
          <input class="input" type="number" name="per_page" value="<?= e($field('per_page', '10')) ?>" min="3" max="50">
        </div>
        <div class="field-block">
          <span class="field-label">首页模块</span>
          <div style="display:flex;gap:18px;flex-wrap:wrap">
            <label class="check-row"><input type="checkbox" name="home_show_books" value="1" <?= $field('home_show_books', '1') === '1' ? 'checked' : '' ?>><span>小说连载</span></label>
            <label class="check-row"><input type="checkbox" name="home_show_albums" value="1" <?= $field('home_show_albums', '1') === '1' ? 'checked' : '' ?>><span>摄影</span></label>
            <label class="check-row"><input type="checkbox" name="home_show_works" value="1" <?= $field('home_show_works', '1') === '1' ? 'checked' : '' ?>><span>作品</span></label>
          </div>
        </div>
        <div class="field-block">
          <span class="field-label">分享图（OG Image）</span>
          <input class="input" type="file" name="og_file" accept="image/*">
        </div>
      </div>
    </section>
  </div>

  <div class="settings-grid" style="margin-top:16px">
    <section class="form-card">
      <header class="panel-head"><h3>评论</h3></header>
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">评论模式</span>
          <select class="select" name="comment_mode">
            <?php foreach (['approve' => '匿名评论 + 审核后展示', 'open' => '匿名评论，直接展示', 'login' => '需要登录才能评论', 'closed' => '关闭评论'] as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $field('comment_mode', 'approve') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <p class="admin-muted">小说章节与文章共用同一套评论设置。</p>
      </div>
    </section>

    <section class="form-card">
      <header class="panel-head"><h3>社交链接</h3></header>
      <div class="field-block">
        <span class="field-label">每行一个，格式：名称|链接|图标</span>
        <textarea class="textarea" name="social_text" rows="6" placeholder="QQ|tencent://message/?uin=10001|qq&#10;邮箱|mailto:me@example.com|mail"><?= e(trim($socialLines)) ?></textarea>
        <span class="field-hint">图标可用：qq、mail、link、github、rss（没有对应图标会显示链接图标）</span>
      </div>
    </section>
  </div>

  <section class="form-card" style="margin-top:16px">
    <header class="panel-head"><h3>关于页与友链文案</h3></header>
    <div class="stack" style="gap:14px">
      <div class="field-block">
        <span class="field-label">关于页内容 <small class="admin-muted">支持 Markdown</small></span>
        <textarea class="textarea" name="about_content" rows="10"><?= e($field('about_content')) ?></textarea>
      </div>
      <div class="field-block">
        <span class="field-label">友链页说明</span>
        <textarea class="textarea" name="links_intro" rows="3"><?= e($field('links_intro')) ?></textarea>
      </div>
    </div>
  </section>

  <section class="form-card" id="links" style="margin-top:16px">
    <header class="panel-head"><h3>友链页与开源</h3></header>
    <div class="stack" style="gap:14px">
      <p class="admin-muted">这是展示给申请者的「本站友链信息」，也会显示在 /links 页面顶部。</p>
      <div class="form-grid">
        <div class="field-block">
          <span class="field-label">站点名称</span>
          <input class="input" type="text" name="link_site_name" value="<?= e($field('link_site_name', $field('site_name'))) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">站点地址 <small class="admin-muted">可只写域名</small></span>
          <input class="input" type="text" name="link_site_url" value="<?= e($field('link_site_url', 'blog.lxlovo.top')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">图标地址</span>
          <input class="input" type="text" name="link_site_icon" value="<?= e($field('link_site_icon', url('assets/img/avatar.jpg'))) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">一句话介绍</span>
          <input class="input" type="text" name="link_site_desc" value="<?= e($field('link_site_desc', '喜欢发一些没意义的东西。')) ?>">
        </div>
      </div>
      <label class="check-row"><input type="checkbox" name="link_auto_check" value="1" <?= $field('link_auto_check', '1') === '1' ? 'checked' : '' ?>><span>提交时自动抓取对方的友链页，检测是否包含本站链接</span></label>
      <div class="field-block">
        <span class="field-label">GitHub 仓库 <small class="admin-muted">页脚「站点名」会链接到这里</small></span>
        <input class="input" type="text" name="github_url" value="<?= e($field('github_url', 'https://github.com/murenyous/yaohuo-blog')) ?>" placeholder="https://github.com/用户名/仓库">
      </div>
    </div>
  </section>

  <section class="form-card" id="mail" style="margin-top:16px">
    <header class="panel-head">
      <h3>邮件通知</h3>
      <span class="panel-note">QQ 邮箱默认 smtp.qq.com:465（SSL）</span>
    </header>
    <div class="stack" style="gap:14px">
      <label class="check-row"><input type="checkbox" name="mail_enabled" value="1" <?= $field('mail_enabled', '0') === '1' ? 'checked' : '' ?>><span>启用邮件通知（友链申请、评论待审时发信）</span></label>
      <div class="form-grid-3" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px">
        <div class="field-block">
          <span class="field-label">SMTP 服务器</span>
          <input class="input" type="text" name="mail_host" value="<?= e($field('mail_host', 'smtp.qq.com')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">端口</span>
          <input class="input" type="text" name="mail_port" value="<?= e($field('mail_port', '465')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">加密方式</span>
          <select class="select" name="mail_secure">
            <?php foreach (['ssl' => 'SSL（465）', 'tls' => 'STARTTLS（587）', 'none' => '不加密（25）'] as $k => $v): ?>
              <option value="<?= e($k) ?>" <?= $field('mail_secure', 'ssl') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid">
        <div class="field-block">
          <span class="field-label">发信账号</span>
          <input class="input" type="text" name="mail_user" value="<?= e($field('mail_user')) ?>" placeholder="2728984538@qq.com">
        </div>
        <div class="field-block">
          <span class="field-label">密码 / 授权码 <small class="admin-muted">QQ 邮箱填授权码，不是登录密码</small></span>
          <input class="input" type="password" name="mail_pass" value="<?= e($field('mail_pass')) ?>" autocomplete="new-password">
        </div>
        <div class="field-block">
          <span class="field-label">发件人地址 <small class="admin-muted">留空同发信账号</small></span>
          <input class="input" type="text" name="mail_from" value="<?= e($field('mail_from')) ?>">
        </div>
        <div class="field-block">
          <span class="field-label">接收提醒的邮箱</span>
          <input class="input" type="text" name="mail_to" value="<?= e($field('mail_to')) ?>" placeholder="你的 QQ 邮箱">
        </div>
      </div>
      <div style="display:flex;gap:18px;flex-wrap:wrap">
        <label class="check-row"><input type="checkbox" name="mail_notify_link" value="1" <?= $field('mail_notify_link', '1') === '1' ? 'checked' : '' ?>><span>友链申请提醒</span></label>
        <label class="check-row"><input type="checkbox" name="mail_notify_comment" value="1" <?= $field('mail_notify_comment', '1') === '1' ? 'checked' : '' ?>><span>评论待审提醒</span></label>
      </div>
      <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <button class="btn btn-sm btn-tonal" type="submit" name="test_mail" value="1"><?= icon('mail') ?>保存并发送测试邮件</button>
        <span class="field-hint">先保存，再发测试；发送失败会显示具体原因</span>
      </div>
      <p class="field-hint">QQ 邮箱开启方式：QQ邮箱 → 设置 → 账户 → 开启 SMTP 服务 → 生成授权码，把授权码填到上面。</p>
    </div>
  </section>

  <div class="form-actions" style="position:sticky;bottom:0;background:var(--md-surface-container-lowest);padding:14px 0;z-index:10">
    <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存设置</button>
    <span class="admin-muted">部分设置（如主题色）保存后前台立即生效</span>
  </div>
</form>
