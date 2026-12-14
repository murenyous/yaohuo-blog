<?php
/**
 * 夭获博客 · 安装向导
 * 安装完成后请删除本文件（或保留，访问会被拒绝）
 */
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';

use App\Lib\Db;

$root        = __DIR__;
$configFile  = $root . '/config.php';
$lockFile    = $root . '/install.lock';
$installed   = is_file($configFile);

$errors  = [];
$notice  = '';

/* ---------------- 已安装 ---------------- */
if ($installed && empty($_GET['done'])) {
    render_page('已安装', <<<HTML
    <div class="done">
      <div class="done-icon">✓</div>
      <h2>夭获博客已经安装过了</h2>
      <p class="muted">如需重新安装，请先删除 <code>config.php</code> 与 <code>install.lock</code>，并清空数据库。</p>
      <div class="actions">
        <a class="btn primary" href="index.php">进入前台</a>
        <a class="btn" href="admin/">进入后台</a>
      </div>
    </div>
    HTML);
    exit;
}

/* ---------------- 环境检测 ---------------- */
function env_checks(): array
{
    $root = __DIR__;
    $checks = [];
    $checks[] = [
        'label'    => 'PHP 版本',
        'ok'       => PHP_VERSION_ID >= 80100,
        'required' => true,
        'note'     => '当前 ' . PHP_VERSION . '，需要 8.1 及以上（推荐 8.2）',
    ];
    foreach (['pdo_mysql' => 'MySQL 驱动', 'mbstring' => '中文字符', 'gd' => '图片处理'] as $ext => $desc) {
        $checks[] = [
            'label'    => '扩展 ' . $ext . '（' . $desc . '）',
            'ok'       => extension_loaded($ext),
            'required' => true,
            'note'     => $ext . ' 未安装',
        ];
    }
    foreach (['fileinfo' => '文件类型校验', 'openssl' => 'HTTPS 请求', 'curl' => '远程抓取', 'zip' => '备份压缩', 'exif' => '照片信息'] as $ext => $desc) {
        $checks[] = [
            'label'    => '扩展 ' . $ext . '（' . $desc . '）',
            'ok'       => extension_loaded($ext),
            'required' => false,
            'note'     => '可选，缺少不影响基本使用',
        ];
    }
    foreach (['.' => '程序根目录', 'uploads' => '上传目录', 'storage' => '数据目录'] as $dir => $desc) {
        $path = $root . '/' . $dir;
        $writable = is_dir($path) ? is_writable($path) : is_writable(dirname($path));
        $checks[] = [
            'label'    => $desc . ' 可写',
            'ok'       => $writable,
            'required' => true,
            'note'     => $path,
        ];
    }
    return $checks;
}

/* ---------------- 步骤 ---------------- */
$step = (int) ($_GET['step'] ?? 1);
$step = max(1, min(3, $step));

// 第 2 步是「填数据库」本身，允许直接进入；
// 第 3 步（站点信息）必须先把数据库连上，否则回到第 2 步。
if ($step === 3 && empty($_SESSION['install_db'])) {
    redirect('install.php?step=2');
}

/* ---------------- 提交处理 ---------------- */
if (is_post() && $step === 2) {
    $host = trim((string) post('db_host', '127.0.0.1'));
    $port = trim((string) post('db_port', '3306'));
    $name = trim((string) post('db_name', ''));
    $user = trim((string) post('db_user', ''));
    $pass = (string) post('db_pass', '');

    if ($name === '' || !preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        $errors[] = '数据库名只能包含字母、数字、下划线。';
    }
    if ($user === '') {
        $errors[] = '请填写数据库用户名。';
    }
    if (!$errors) {
        try {
            $server = Db::test($host, $port ?: '3306', '', $user, $pass);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $server->exec('USE `' . $name . '`');
            $_SESSION['install_db'] = ['host' => $host, 'port' => $port ?: '3306', 'name' => $name, 'user' => $user, 'pass' => $pass];
            redirect('install.php?step=3');
        } catch (Throwable $e) {
            $errors[] = '数据库连接失败：' . $e->getMessage();
        }
    }
}

if (is_post() && $step === 3) {
    $db = $_SESSION['install_db'];
    $siteName = trim((string) post('site_name', ''));
    $subtitle = trim((string) post('site_subtitle', ''));
    $username = trim((string) post('admin_user', ''));
    $password = (string) post('admin_pass', '');
    $password2 = (string) post('admin_pass2', '');
    $email    = trim((string) post('admin_email', ''));

    if ($siteName === '') {
        $errors[] = '请填写站点名称。';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = '管理员账号需为 3–30 位字母、数字或下划线。';
    }
    if (strlen($password) < 8) {
        $errors[] = '密码至少 8 位。';
    }
    if ($password !== $password2) {
        $errors[] = '两次输入的密码不一致。';
    }

    if (!$errors) {
        try {
            $pdo = Db::test($db['host'], $db['port'], $db['name'], $db['user'], $db['pass']);
            foreach (Db::splitStatements((string) file_get_contents($root . '/install/schema.sql')) as $stmt) {
                $pdo->exec($stmt);
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO users (username, password, nickname, email, role, created_at) VALUES (?,?,?,?,?,?)')
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $siteName, $email, 'admin', $now]);

            $base = base_url_from_request();
            $settings = default_settings($siteName, $subtitle, $base, $email);
            $stmt = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
            foreach ($settings as $k => $v) {
                $stmt->execute([$k, $v]);
            }

            foreach (['uploads', 'storage/cache', 'storage/logs', 'storage/tmp'] as $dir) {
                if (!is_dir($root . '/' . $dir)) {
                    @mkdir($root . '/' . $dir, 0775, true);
                }
            }
            foreach (['uploads', 'storage'] as $dir) {
                @file_put_contents($root . '/' . $dir . '/.gitkeep', '');
            }

            $config = [
                'db' => [
                    'host'    => $db['host'],
                    'port'    => $db['port'],
                    'name'    => $db['name'],
                    'user'    => $db['user'],
                    'pass'    => $db['pass'],
                    'charset' => 'utf8mb4',
                ],
                'app' => [
                    'url'        => $base,
                    'admin_path' => 'admin',
                    'timezone'   => 'Asia/Shanghai',
                    'debug'      => false,
                ],
                'secret' => bin2hex(random_bytes(24)),
            ];
            $code = "<?php\n// 夭获博客配置文件（安装时生成，请勿泄露）\nreturn " . var_export($config, true) . ";\n";
            if (file_put_contents($configFile, $code) === false) {
                throw new RuntimeException('无法写入 config.php，请检查根目录权限。');
            }
            file_put_contents($lockFile, date('Y-m-d H:i:s'));

            unset($_SESSION['install_db']);
            redirect('install.php?done=1');
        } catch (Throwable $e) {
            $errors[] = '安装失败：' . $e->getMessage();
        }
    }
}

/* ---------------- 完成页 ---------------- */
if (!empty($_GET['done'])) {
    render_page('安装完成', <<<HTML
    <div class="done">
      <div class="done-icon">✓</div>
      <h2>安装完成，欢迎使用</h2>
      <p class="muted">后台地址：<code>/admin/</code>　前台地址：<code>/</code></p>
      <div class="actions">
        <a class="btn primary" href="admin/">进入后台</a>
        <a class="btn" href="./">查看站点</a>
      </div>
      <div class="tip">安全提示：建议安装完成后删除根目录下的 <code>install.php</code>。</div>
    </div>
    HTML);
    exit;
}

/* ---------------- 渲染 ---------------- */
$checks = env_checks();
$requiredOk = true;
foreach ($checks as $c) {
    if ($c['required'] && !$c['ok']) {
        $requiredOk = false;
    }
}

$db = $_SESSION['install_db'] ?? [];
$steps = [1 => '环境检测', 2 => '数据库', 3 => '站点信息'];

ob_start();
?>
<div class="steps">
  <?php foreach ($steps as $n => $label): ?>
    <div class="step <?= $n === $step ? 'is-active' : '' ?> <?= $n < $step ? 'is-done' : '' ?>">
      <span class="step-num"><?= $n < $step ? '✓' : $n ?></span>
      <span class="step-label"><?= e($label) ?></span>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($errors): ?>
  <div class="alert error">
    <?php foreach ($errors as $err): ?>
      <div><?= e($err) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($step === 1): ?>
  <h2>环境检测</h2>
  <p class="muted">下面这些项目通过后即可继续。带「必需」的项目不通过时无法安装。</p>
  <ul class="checklist">
    <?php foreach ($checks as $c): ?>
      <li class="<?= $c['ok'] ? 'ok' : ($c['required'] ? 'bad' : 'warn') ?>">
        <span class="dot"><?= $c['ok'] ? '✓' : ($c['required'] ? '✕' : '!') ?></span>
        <span class="check-label"><?= e($c['label']) ?> <?= $c['required'] ? '<em>必需</em>' : '<em class="opt">可选</em>' ?></span>
        <span class="check-note"><?= e($c['note']) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="actions">
    <a class="btn primary <?= $requiredOk ? '' : 'disabled' ?>" href="<?= $requiredOk ? 'install.php?step=2' : '#' ?>">下一步</a>
    <a class="btn ghost" href="install.php">重新检测</a>
  </div>

<?php elseif ($step === 2): ?>
  <h2>数据库连接</h2>
  <p class="muted">填写宝塔「数据库」面板里创建的信息。数据库不存在时会自动创建（需要账号有建库权限）。</p>
  <form method="post" action="install.php?step=2" class="form">
    <div class="grid2">
      <label>主机地址<input name="db_host" value="<?= e((string) post('db_host', '127.0.0.1')) ?>" placeholder="127.0.0.1"></label>
      <label>端口<input name="db_port" value="<?= e((string) post('db_port', '3306')) ?>"></label>
    </div>
    <label>数据库名<input name="db_name" value="<?= e((string) post('db_name', 'yaohuo_blog')) ?>" placeholder="yaohuo_blog"></label>
    <div class="grid2">
      <label>用户名<input name="db_user" value="<?= e((string) post('db_user', '')) ?>" placeholder="yaohuo_blog"></label>
      <label>密码<input type="password" name="db_pass" value="<?= e((string) post('db_pass', '')) ?>"></label>
    </div>
    <div class="actions">
      <button class="btn primary" type="submit">测试并继续</button>
      <a class="btn ghost" href="install.php?step=1">上一步</a>
    </div>
  </form>

<?php else: ?>
  <h2>站点信息</h2>
  <p class="muted">数据库已连接成功，最后一步：设置站点信息与管理员账号。</p>
  <form method="post" action="install.php?step=3" class="form">
    <label>站点名称<input name="site_name" value="<?= e((string) post('site_name', '夭获博客')) ?>" required></label>
    <label>一句话简介<input name="site_subtitle" value="<?= e((string) post('site_subtitle', '写小说，也写代码。')) ?>"></label>
    <div class="grid2">
      <label>管理员账号<input name="admin_user" value="<?= e((string) post('admin_user', '')) ?>" required></label>
      <label>邮箱（找回密码用，可空）<input name="admin_email" value="<?= e((string) post('admin_email', '')) ?>"></label>
    </div>
    <div class="grid2">
      <label>登录密码（至少 8 位）<input type="password" name="admin_pass" required></label>
      <label>确认密码<input type="password" name="admin_pass2" required></label>
    </div>
    <div class="actions">
      <button class="btn primary" type="submit">开始安装</button>
      <a class="btn ghost" href="install.php?step=2">上一步</a>
    </div>
  </form>
<?php endif; ?>
<?php
$content = ob_get_clean();
render_page('安装 ' . ($steps[$step] ?? ''), $content);
exit;

/* ---------------- 辅助 ---------------- */

function base_url_from_request(): string
{
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($path === '.' || $path === '/') {
        $path = '';
    }
    return $scheme . '://' . $host . $path;
}

function default_settings(string $name, string $subtitle, string $base, string $email): array
{
    $social = [
        ['name' => 'QQ', 'url' => 'tencent://message/?uin=2728984538', 'icon' => 'qq'],
        ['name' => '邮箱', 'url' => 'mailto:' . $email, 'icon' => 'mail'],
    ];
    return [
        'site_name'         => $name,
        'site_subtitle'     => $subtitle,
        'site_description'  => $subtitle,
        'site_keywords'     => '个人博客,小说连载,技术笔记',
        'site_url'          => $base,
        'site_avatar'       => '',
        'site_footer'       => '内容版权归作者所有 · 代码 MIT 开源',
        'site_beian'        => '',
'site_beian_url'    => 'https://beian.miit.gov.cn/',
        'site_start_year'   => date('Y'),
        'social_json'       => json_encode($social, JSON_UNESCAPED_UNICODE),
        'per_page'          => '10',
        'comment_mode'      => 'approve',
        'theme_seed'        => 'zhusha',
        'theme_custom_seed' => '#9A3E2E',
        'theme_default_mode' => 'auto',
        'about_content'     => "## 关于我\n\n这里可以写你的自我介绍。\n\n进入后台 → 站点设置 → 关于页，可以随时修改这段文字。",
        'links_intro'       => '欢迎交换友链，可以在评论区或邮件联系我。',
        'home_show_books'   => '1',
        'home_show_albums'  => '1',
        'home_show_works'   => '1',
        'seo_og_image'      => '',
        'footer_powered'    => '1',
        'maintenance'       => '0',
        'schema_version'    => '4',
        'github_url'        => 'https://github.com/murenyous/yaohuo-blog',
        'link_site_name'    => $name,
        'link_site_url'     => (string) parse_url($base, PHP_URL_HOST),
        'link_site_icon'    => $base . '/assets/img/avatar.jpg',
        'link_site_desc'    => '喜欢发一些没意义的东西。',
        'link_auto_check'   => '1',
        'mail_enabled'      => '0',
        'mail_host'         => 'smtp.qq.com',
        'mail_port'         => '465',
        'mail_secure'       => 'ssl',
        'mail_user'         => '',
        'mail_pass'         => '',
        'mail_from'         => '',
        'mail_to'           => $email,
        'mail_notify_link'  => '1',
        'mail_notify_comment' => '1',
    ];
}

function render_page(string $title, string $body): void
{
    $version = APP_VERSION;
    echo <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title} · 夭获博客安装</title>
<style>
  :root{
    --p:#9A3E2E;--pc:#FFDAD2;--onpc:#3B0907;--s:#F5F5F7;--s2:#FFFFFF;
    --on:#1C1B1F;--onv:#5C5A61;--ol:#C9C5CE;--radius:28px;
  }
  *{box-sizing:border-box}
  body{margin:0;min-height:100vh;background:linear-gradient(160deg,#FBF7F5 0%,#F2ECEA 60%,#EDE4E1 100%);
       font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;color:var(--on);
       display:flex;align-items:flex-start;justify-content:center;padding:48px 16px}
  .card{width:100%;max-width:720px;background:rgba(255,255,255,.86);backdrop-filter:blur(20px);
        border:1px solid rgba(255,255,255,.7);border-radius:32px;padding:40px;
        box-shadow:0 24px 60px -20px rgba(80,40,30,.28),0 2px 8px rgba(0,0,0,.04)}
  .brand{display:flex;align-items:center;gap:12px;margin-bottom:28px}
  .brand-badge{width:44px;height:44px;border-radius:14px;background:var(--p);color:#fff;
        display:grid;place-items:center;font-weight:700;font-size:18px;letter-spacing:-.5px}
  .brand h1{font-size:19px;margin:0;font-weight:650}
  .brand p{margin:0;font-size:12.5px;color:var(--onv)}
  .steps{display:flex;gap:8px;margin-bottom:28px;flex-wrap:wrap}
  .step{display:flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:var(--s);
        font-size:13px;color:var(--onv)}
  .step-num{width:20px;height:20px;border-radius:50%;background:#fff;display:grid;place-items:center;font-size:11px;font-weight:700}
  .step.is-active{background:var(--pc);color:var(--onpc);font-weight:600}
  .step.is-active .step-num{background:var(--p);color:#fff}
  .step.is-done{background:#E8F3EC;color:#22543A}
  .step.is-done .step-num{background:#3E7A55;color:#fff}
  h2{font-size:22px;margin:0 0 8px;letter-spacing:-.3px}
  .muted{color:var(--onv);font-size:13.5px;margin:0 0 20px}
  .checklist{list-style:none;padding:0;margin:0 0 24px;display:flex;flex-direction:column;gap:8px}
  .checklist li{display:flex;align-items:center;gap:10px;padding:11px 14px;background:#fff;border-radius:16px;
                border:1px solid #EEE9E7;font-size:13.5px}
  .dot{width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:700;flex:none}
  li.ok .dot{background:#E3F2E8;color:#2F6B46}
  li.bad .dot{background:#FBE4E0;color:#A3352A}
  li.warn .dot{background:#FFF3D8;color:#8A6212}
  .check-label{flex:1}
  .check-label em{font-style:normal;font-size:11px;padding:1px 6px;border-radius:6px;background:#F3EEEC;color:#7A5B52;margin-left:6px}
  .check-label em.opt{background:#EEF1F5;color:#5A6A7A}
  .check-note{font-size:11.5px;color:var(--onv);max-width:46%;text-align:right;word-break:break-all}
  .form{display:flex;flex-direction:column;gap:14px}
  .form label{display:flex;flex-direction:column;gap:6px;font-size:13px;color:var(--onv);font-weight:500}
  .form input{padding:12px 14px;border-radius:14px;border:1px solid var(--ol);background:#fff;font-size:14px;
              color:var(--on);outline:none;transition:.18s}
  .form input:focus{border-color:var(--p);box-shadow:0 0 0 4px var(--pc)}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .actions{display:flex;gap:10px;margin-top:24px;flex-wrap:wrap}
  .btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 24px;border-radius:999px;
       background:var(--s);color:var(--on);text-decoration:none;font-size:14px;font-weight:600;border:0;cursor:pointer;
       transition:.18s}
  .btn:hover{background:#ECE7E5}
  .btn.primary{background:var(--p);color:#fff;box-shadow:0 6px 16px -6px rgba(154,62,46,.6)}
  .btn.primary:hover{filter:brightness(1.08)}
  .btn.ghost{background:transparent;border:1px solid var(--ol)}
  .btn.disabled{opacity:.45;pointer-events:none}
  .alert{padding:12px 16px;border-radius:14px;font-size:13.5px;margin-bottom:18px}
  .alert.error{background:#FBE4E0;color:#8C2E22}
  .done{text-align:center;padding:20px 0 8px}
  .done-icon{width:64px;height:64px;border-radius:50%;background:#E3F2E8;color:#2F6B46;display:grid;place-items:center;
             font-size:30px;margin:0 auto 18px}
  .done h2{margin-bottom:10px}
  .done .actions{justify-content:center}
  .tip{margin-top:22px;font-size:12.5px;color:#8A6212;background:#FFF3D8;padding:10px 14px;border-radius:12px}
  code{background:#F1ECEA;padding:2px 6px;border-radius:6px;font-size:12.5px}
  @media(max-width:560px){.card{padding:26px 20px;border-radius:26px}.grid2{grid-template-columns:1fr}.check-note{display:none}}
</style>
</head>
<body>
  <main class="card">
    <div class="brand">
      <div class="brand-badge">夭</div>
      <div><h1>夭获博客</h1><p>安装向导 v{$version}</p></div>
    </div>
    {$body}
  </main>
</body>
</html>
HTML;
}
