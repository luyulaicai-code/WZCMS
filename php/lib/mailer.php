<?php
/**
 * 轻量 SMTP 发信器（零第三方依赖）
 * 支持 SSL(465) / STARTTLS(587) / 明文(25)，AUTH PLAIN / LOGIN
 * UTF-8 中文主题与正文自动 base64，multipart/alternative。
 */

function mail_b64(string $s): string { return base64_encode($s); }
function fold_b64(string $s): string { return chunk_split($s, 76, "\r\n"); }
function encode_address(string $display, string $email): string {
    if ($display === '') return '<' . $email . '>';
    return '=?UTF-8?B?' . base64_encode($display) . '?= <' . $email . '>';
}
function strip_tags_mail(string $html): string {
    $s = preg_replace('/<br\s*\/?>/i', "\n", $html);
    $s = preg_replace('/<\/(p|div|li|h\d)>/i', "\n", $s);
    $s = strip_tags($s);
    $s = str_replace(['&nbsp;', '&lt;', '&gt;', '&amp;'], [' ', '<', '>', '&'], $s);
    return trim(preg_replace('/\n{3,}/', "\n\n", $s));
}

class SmtpClient {
    private $socket = null;
    private array $cfg;
    private int $timeout;

    public function __construct(array $cfg) {
        $this->cfg = $cfg;
        $this->timeout = (int)($cfg['timeout'] ?? 20);
    }

    private function readResponse(): array {
        $lines = [];
        $code = null;
        while (true) {
            $line = fgets($this->socket, 8192);
            if ($line === false) throw new Exception('SMTP 连接已关闭');
            $line = rtrim($line, "\r\n");
            if (!preg_match('/^(\d{3})([ -])(.*)$/', $line, $m)) continue;
            if ($code === null) $code = (int)$m[1];
            $lines[] = $line;
            if ($m[2] === ' ') break;
        }
        return [$code, $lines];
    }

    private function command(string $cmd, array $expected = []): array {
        fwrite($this->socket, $cmd . "\r\n");
        [$code, $lines] = $this->readResponse();
        if ($expected && !in_array($code, $expected, true)) {
            throw new Exception('SMTP 命令失败（' . strtok($cmd, ' ') . '）：' . end($lines));
        }
        return [$code, $lines];
    }

    public function connect(): void {
        $host = trim((string)($this->cfg['host'] ?? ''));
        $port = (int)($this->cfg['port'] ?? 465);
        $secure = $this->cfg['secure'] ?? 'ssl';
        if ($host === '') throw new Exception('SMTP 服务器地址不能为空');
        $target = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $errno = 0; $errstr = '';
        $ssl = [
            'verify_peer' => SMTP_VERIFY_PEER,
            'verify_peer_name' => SMTP_VERIFY_PEER,
            'allow_self_signed' => !SMTP_VERIFY_PEER,
            'SNI_enabled' => true,
        ];
        if (SMTP_CAFILE !== '' && is_file(SMTP_CAFILE)) $ssl['cafile'] = SMTP_CAFILE;
        $ctx = stream_context_create(['ssl' => $ssl]);
        $this->socket = @stream_socket_client($target, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->socket) throw new Exception('连接 SMTP 服务器失败：' . $errstr);
        stream_set_timeout($this->socket, $this->timeout);
        [$code] = $this->readResponse();
        if ($code !== 220) throw new Exception('SMTP 连接被拒绝（' . $code . '）');
    }

    public function authenticate(): void {
        [$code, $lines] = $this->command('EHLO ' . (gethostname() ?: 'localhost'), [250]);
        $caps = strtoupper(implode("\n", $lines));

        if (($this->cfg['secure'] ?? '') === 'starttls') {
            $this->command('STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception('TLS 升级失败');
            }
            stream_set_timeout($this->socket, $this->timeout);
            [$code, $lines] = $this->command('EHLO ' . (gethostname() ?: 'localhost'), [250]);
            $caps = strtoupper(implode("\n", $lines));
        }

        $user = trim((string)($this->cfg['user'] ?? ''));
        $pass = trim((string)($this->cfg['pass'] ?? ''));
        if ($user === '' || $pass === '') throw new Exception('SMTP 发件邮箱或授权码未配置');

        $canPlain = (strpos($caps, 'PLAIN') !== false) || (strpos($caps, 'AUTH') === false);
        if ($canPlain) {
            try {
                $this->command('AUTH PLAIN ' . base64_encode("\0" . $user . "\0" . $pass), [235]);
                return;
            } catch (Exception $e) { /* 回退 LOGIN */ }
        }
        $this->command('AUTH LOGIN', [334]);
        $this->command(base64_encode($user), [334]);
        $this->command(base64_encode($pass), [235]);
    }

    public function deliver(array $mail): array {
        $from = trim((string)($this->cfg['user'] ?? ''));
        $toList = array_values(array_filter(array_map('trim', preg_split('/[,;，；]/', (string)($mail['to'] ?? '')))));
        if (!$toList) throw new Exception('收件邮箱不能为空');

        $this->command('MAIL FROM:<' . $from . '>', [250]);
        foreach ($toList as $to) $this->command('RCPT TO:<' . $to . '>', [250, 251]);
        $this->command('DATA', [354]);

        $html = (string)($mail['html'] ?? '');
        $text = (string)($mail['text'] ?? strip_tags_mail($html));
        $boundary = '----=_WZWZ_' . base_convert((string)time(), 10, 36);
        $fromName = trim((string)($this->cfg['from'] ?? $from));
        $headers = implode("\r\n", [
            'From: ' . encode_address($fromName, $from),
            'To: ' . implode(', ', array_map(fn($t) => '<' . $t . '>', $toList)),
            'Subject: =?UTF-8?B?' . base64_encode((string)($mail['subject'] ?? '(无主题)')) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
            'X-Mailer: WZWZ Site Notifier',
            '',
        ]);
        $body = implode("\r\n", [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(fold_b64(base64_encode($text))),
            '',
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(fold_b64(base64_encode($html))),
            '',
            '--' . $boundary . '--',
            '.',
            '',
        ]);
        fwrite($this->socket, $headers . $body);
        [$code, $lines] = $this->readResponse();
        if ($code !== 250) throw new Exception('邮件投递失败：' . end($lines));
        try { $this->command('QUIT', [221]); } catch (Exception $e) { /* ignore */ }
        return ['ok' => true, 'to' => $toList];
    }

    public function close(): void {
        if ($this->socket) { @fclose($this->socket); $this->socket = null; }
    }
}

/** 发送一封邮件。config: {host,port,secure,user,pass,from,timeout}；mail: {to,subject,html,text} */
function send_mail(array $config, array $mail): array {
    $client = new SmtpClient($config);
    try {
        $client->connect();
        $client->authenticate();
        return $client->deliver($mail);
    } finally {
        $client->close();
    }
}
