<?php
/**
 * 极简 SMTP 发信（无 Composer 依赖）
 * 支持 SSL / STARTTLS，AUTH LOGIN；QQ 邮箱用「授权码」当密码。
 */
declare(strict_types=1);

namespace App\Lib;

final class Mailer
{
    /** @return array{host:string,port:int,secure:string,user:string,pass:string,from:string,to:string} */
    public static function conf(): array
    {
        $user = (string) Settings::get('mail_user', '');
        return [
            'host'   => (string) Settings::get('mail_host', 'smtp.qq.com'),
            'port'   => (int) Settings::get('mail_port', '465'),
            'secure' => (string) Settings::get('mail_secure', 'ssl'),
            'user'   => $user,
            'pass'   => (string) Settings::get('mail_pass', ''),
            'from'   => (string) (Settings::get('mail_from', '') ?: $user),
            'to'     => (string) Settings::get('mail_to', ''),
        ];
    }

    public static function configured(): bool
    {
        $c = self::conf();
        return (string) Settings::get('mail_enabled', '0') === '1'
            && $c['host'] !== ''
            && $c['user'] !== ''
            && $c['pass'] !== ''
            && $c['to'] !== '';
    }

    /**
     * @return array{ok:bool,error:string}
     */
    public static function send(string $subject, string $html): array
    {
        $c = self::conf();
        if (!self::configured()) {
            return ['ok' => false, 'error' => '邮件通知未配置或未启用'];
        }
        if (!filter_var($c['to'], FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '收件邮箱格式不正确'];
        }

        $ssl = $c['secure'] === 'ssl';
        $target = ($ssl ? 'ssl://' : '') . $c['host'];
        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($target, $c['port'], $errno, $errstr, 15);
        if (!$socket) {
            return ['ok' => false, 'error' => '无法连接 SMTP：' . $errstr];
        }
        stream_set_timeout($socket, 20);

        try {
            $code = self::expect($socket, [220]);

            $ehloHost = 'localhost';
            $code = self::command($socket, 'EHLO ' . $ehloHost, [250]);

            if ($c['secure'] === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS 握手失败');
                }
                self::command($socket, 'EHLO ' . $ehloHost, [250]);
            }

            if ($c['user'] !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($c['user']), [334]);
                self::command($socket, base64_encode($c['pass']), [235]);
            }

            $from = $c['from'] !== '' ? $c['from'] : $c['user'];
            self::command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $c['to'] . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $siteName = (string) Settings::get('site_name', '夭获博客');
            $fromName = '=?UTF-8?B?' . base64_encode($siteName) . '?=';
            $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $boundary = 'yh-' . bin2hex(random_bytes(8));
            $body = "Date: " . date('r') . "\r\n"
                . "From: " . $fromName . " <" . $from . ">\r\n"
                . "To: <" . $c['to'] . ">\r\n"
                . "Subject: " . $subjectEnc . "\r\n"
                . "Message-ID: <" . bin2hex(random_bytes(10)) . '@' . $c['host'] . ">\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "\r\n"
                . chunk_split(base64_encode($html), 76, "\r\n");

            $body = str_replace("\r\n.\r\n", "\r\n..\r\n", $body);
            fwrite($socket, $body . "\r\n.\r\n");
            self::expect($socket, [250]);
            @fwrite($socket, "QUIT\r\n");
            @fclose($socket);
            return ['ok' => true, 'error' => ''];
        } catch (\Throwable $e) {
            @fclose($socket);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** @param resource $socket */
    private static function command($socket, string $cmd, array $okCodes): int
    {
        fwrite($socket, $cmd . "\r\n");
        return self::expect($socket, $okCodes);
    }

    /** @param resource $socket */
    private static function expect($socket, array $okCodes): int
    {
        $last = 0;
        for ($i = 0; $i < 30; $i++) {
            $line = fgets($socket, 2048);
            if ($line === false) {
                throw new \RuntimeException('SMTP 连接中断');
            }
            $last = (int) substr($line, 0, 3);
            $sep = substr($line, 3, 1);
            if ($sep === ' ') {
                break;
            }
        }
        if (!in_array($last, $okCodes, true)) {
            throw new \RuntimeException('SMTP 返回 ' . $last);
        }
        return $last;
    }

    /** 给链接申请的通知邮件 */
    public static function notifyLinkRequest(array $req): void
    {
        if (!self::configured() || (string) Settings::get('mail_notify_link', '1') !== '1') {
            return;
        }
        $checkText = match ($req['check_result'] ?? '') {
            'found'    => '✅ 已检测到贵站链接',
            'notfound' => '⚠️ 未在页面上检测到贵站链接',
            'error'    => '❓ 检测失败：' . ($req['check_note'] ?? ''),
            default    => '未检测',
        };
        $html = '<h2 style="margin:0 0 12px">新的友链申请</h2>'
            . '<p><b>网站名：</b>' . e((string) $req['name']) . '</p>'
            . '<p><b>网址：</b><a href="' . e((string) $req['url']) . '">' . e((string) $req['url']) . '</a></p>'
            . '<p><b>回链页面：</b><a href="' . e((string) $req['backlink_url']) . '">' . e((string) $req['backlink_url']) . '</a></p>'
            . '<p><b>简介：</b>' . e((string) ($req['description'] ?? '')) . '</p>'
            . '<p><b>邮箱：</b>' . e((string) ($req['email'] ?? '')) . '</p>'
            . '<p><b>检测结果：</b>' . $checkText . '</p>'
            . '<p style="margin-top:18px"><a href="' . e(admin_url('links')) . '">去后台审核 →</a></p>';
        self::send('【友链申请】' . $req['name'], $html);
    }

    /** 新评论待审提醒 */
    public static function notifyComment(array $comment): void
    {
        if (!self::configured() || (string) Settings::get('mail_notify_comment', '1') !== '1') {
            return;
        }
        $html = '<h2 style="margin:0 0 12px">新的评论待审</h2>'
            . '<p><b>' . e((string) $comment['nickname']) . '：</b></p>'
            . '<blockquote style="margin:8px 0;padding:8px 12px;background:#f6f0ee;border-left:3px solid #9A3E2E">'
            . nl2br(e((string) $comment['content'])) . '</blockquote>'
            . '<p><a href="' . e(admin_url('comments')) . '">去后台审核 →</a></p>';
        self::send('【评论待审】' . mb_substr((string) $comment['content'], 0, 20), $html);
    }
}
