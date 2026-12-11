<?php
/**
 * 密码与会话（兼容原 Node scrypt 哈希）
 * - 旧哈希格式 scrypt$N$salt$hash 用纯 PHP scrypt 校验
 * - 新密码用 PHP password_hash（bcrypt）
 * - 会话存 MySQL sessions 表（PHP 请求间不共享内存）
 */
require_once __DIR__ . '/../config.php';

/* ---------- scrypt 纯 PHP 实现（用于兼容旧密码） ---------- */

function rotl32(int $x, int $n): int {
    $x &= 0xffffffff;
    return (($x << $n) | ($x >> (32 - $n))) & 0xffffffff;
}

/** Salsa20/8 core，输入 64 字节，输出 64 字节 */
function salsa208_core(string $block): string {
    $x = array_values(unpack('V16', $block));
    $orig = $x;
    for ($i = 0; $i < 4; $i++) {
        // column round
        $x[4]  ^= rotl32($x[0]  + $x[12], 7);
        $x[8]  ^= rotl32($x[4]  + $x[0],  9);
        $x[12] ^= rotl32($x[8]  + $x[4], 13);
        $x[0]  ^= rotl32($x[12] + $x[8], 18);
        $x[9]  ^= rotl32($x[5]  + $x[1],  7);
        $x[13] ^= rotl32($x[9]  + $x[5],  9);
        $x[1]  ^= rotl32($x[13] + $x[9], 13);
        $x[5]  ^= rotl32($x[1]  + $x[13], 18);
        $x[14] ^= rotl32($x[10] + $x[6],  7);
        $x[2]  ^= rotl32($x[14] + $x[10], 9);
        $x[6]  ^= rotl32($x[2]  + $x[14], 13);
        $x[10] ^= rotl32($x[6]  + $x[2], 18);
        $x[3]  ^= rotl32($x[15] + $x[11], 7);
        $x[7]  ^= rotl32($x[3]  + $x[15], 9);
        $x[11] ^= rotl32($x[7]  + $x[3], 13);
        $x[15] ^= rotl32($x[11] + $x[7], 18);
        // row round
        $x[1]  ^= rotl32($x[0]  + $x[3],  7);
        $x[2]  ^= rotl32($x[1]  + $x[0],  9);
        $x[3]  ^= rotl32($x[2]  + $x[1], 13);
        $x[0]  ^= rotl32($x[3]  + $x[2], 18);
        $x[6]  ^= rotl32($x[5]  + $x[4],  7);
        $x[7]  ^= rotl32($x[6]  + $x[5],  9);
        $x[4]  ^= rotl32($x[7]  + $x[6], 13);
        $x[5]  ^= rotl32($x[4]  + $x[7], 18);
        $x[11] ^= rotl32($x[10] + $x[9],  7);
        $x[8]  ^= rotl32($x[11] + $x[10], 9);
        $x[9]  ^= rotl32($x[8]  + $x[11], 13);
        $x[10] ^= rotl32($x[9]  + $x[8], 18);
        $x[12] ^= rotl32($x[15] + $x[14], 7);
        $x[13] ^= rotl32($x[12] + $x[15], 9);
        $x[14] ^= rotl32($x[13] + $x[12], 13);
        $x[15] ^= rotl32($x[14] + $x[13], 18);
    }
    $out = [];
    for ($i = 0; $i < 16; $i++) $out[] = ($orig[$i] + $x[$i]) & 0xffffffff;
    return pack('V16', ...$out);
}

function blockmix_salsa8(string $B, int $r): string {
    $blocks = [];
    for ($i = 0; $i < 2 * $r; $i++) $blocks[] = substr($B, $i * 64, 64);
    $X = $blocks[2 * $r - 1];
    $Y = [];
    for ($i = 0; $i < 2 * $r; $i++) {
        $X = salsa208_core($X ^ $blocks[$i]);
        $Y[$i] = $X;
    }
    $out = '';
    for ($i = 0; $i < $r; $i++) $out .= $Y[2 * $i];
    for ($i = 0; $i < $r; $i++) $out .= $Y[2 * $i + 1];
    return $out;
}

function scrypt_raw(string $pass, string $salt, int $N, int $r, int $p, int $dkLen): string {
    $B = hash_pbkdf2('sha256', $pass, $salt, 1, $p * 128 * $r, true);
    $blockSize = 128 * $r;
    for ($i = 0; $i < $p; $i++) {
        $chunk = substr($B, $i * $blockSize, $blockSize);
        $V = [];
        $X = $chunk;
        for ($j = 0; $j < $N; $j++) {
            $V[$j] = $X;
            $X = blockmix_salsa8($X, $r);
        }
        $lastBlockOff = (2 * $r - 1) * 64;
        for ($j = 0; $j < $N; $j++) {
            // Integerify：最后 64 字节块的前 4 字节按小端 32 位整数取模 N
            $idx = unpack('V', substr($X, $lastBlockOff, 4))[1] % $N;
            $X = $X ^ $V[$idx];
            $X = blockmix_salsa8($X, $r);
        }
        $B = substr_replace($B, $X, $i * $blockSize, $blockSize);
    }
    return hash_pbkdf2('sha256', $pass, $B, 1, $dkLen, true);
}

/** 校验密码，兼容 scrypt 旧哈希与 PHP bcrypt 新哈希 */
function verify_password(string $password, string $stored): bool {
    if ($stored === '') return false;
    if (str_starts_with($stored, 'scrypt$')) {
        $parts = explode('$', $stored);
        if (count($parts) !== 4) return false;
        $N = (int)($parts[1] ?: 16384);
        $salt = $parts[2];
        $expected = hex2bin($parts[3]);
        if ($expected === false) return false;
        $actual = scrypt_raw($password, $salt, $N, 8, 1, strlen($expected));
        return hash_equals($expected, $actual);
    }
    return password_verify($password, $stored);
}

function hash_password(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 11]);
}

/* ---------- 会话（MySQL） ---------- */

function create_session(string $username): string {
    $pdo = db_connect();
    $token = bin2hex(random_bytes(24));
    $expires = time() + SESSION_TTL;
    $pdo->prepare('INSERT INTO sessions (token, username, expires_at) VALUES (?, ?, ?)')
        ->execute([$token, $username, $expires]);
    return $token;
}

function get_session(?string $token): ?array {
    if (!$token) return null;
    $pdo = db_connect();
    $stmt = $pdo->prepare('SELECT username, expires_at FROM sessions WHERE token = ?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if ((int)$row['expires_at'] < time()) {
        $pdo->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
        return null;
    }
    return ['username' => $row['username']];
}

function destroy_session(?string $token): void {
    if (!$token) return;
    db_connect()->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
}

function cleanup_expired_sessions(): void {
    db_connect()->exec('DELETE FROM sessions WHERE expires_at < ' . (int)time());
}

/* ---------- 登录限流（库表 rate_limits，按真实客户端 IP） ---------- */

const LOGIN_MAX_FAILS = 6;      // 同一 IP 连续失败次数上限
const LOGIN_WINDOW    = 600;    // 计数窗口（秒）

function check_rate(string $ip): ?string {
    $st = rate_status('login:' . $ip, LOGIN_MAX_FAILS, LOGIN_WINDOW);
    if ($st['blocked']) {
        $mins = max(1, (int)ceil($st['left'] / 60));
        return "尝试次数过多，请 $mins 分钟后再试";
    }
    return null;
}

function note_failure(string $ip): void {
    rate_hit('login:' . $ip, LOGIN_WINDOW);
}

function clear_failures(string $ip): void {
    rate_clear('login:' . $ip);
}

/* ---------- 图片验证码（GD 生成，答案存 captcha 表一次一用） ---------- */

const CAPTCHA_TTL = 300;   // 验证码有效期 5 分钟
const CAPTCHA_LEN = 4;     // 验证码位数

/** 生成验证码字符集：去掉易混淆的 0/O、1/I/L */
function captcha_charset(): string {
    return '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
}

/** 生成一个验证码：答案入库，返回 [token, png 二进制] */
function captcha_generate(): array {
    if (!function_exists('imagecreatetruecolor')) {
        // GD 不可用时降级为纯文本（图片接口返回空，登录端会提示）
        throw new RuntimeException('GD 扩展不可用，无法生成图片验证码');
    }
    $chars = captcha_charset();
    $code = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < CAPTCHA_LEN; $i++) {
        $code .= $chars[random_int(0, $max)];
    }

    $token = bin2hex(random_bytes(24));
    $pdo = db_connect();
    // 清理过期验证码（顺带做，避免单独定时任务）
    $pdo->prepare('DELETE FROM captcha WHERE expires_at < ?')->execute([time()]);
    $pdo->prepare('INSERT INTO captcha (token, code, expires_at) VALUES (?, ?, ?)')
        ->execute([$token, $code, time() + CAPTCHA_TTL]);

    $png = captcha_draw_png($code);
    return [$token, $png];
}

/** 用 GD 画验证码 PNG，带干扰线/噪点/字符扭曲 */
function captcha_draw_png(string $code): string {
    $w = 120;
    $h = 40;
    // 全程缓冲：任何意外输出（Warning/Notice）都不许混进 PNG 数据流
    $level = ob_get_level();
    ob_start();
    try {
        $png = captcha_render_png($code, $w, $h);
        $stray = (string)ob_get_clean();
        if ($stray !== '' && str_starts_with($png, "\x89PNG") === false) {
            $png = '';
        }
        return $png;
    } catch (Throwable $e) {
        while (ob_get_level() > $level) { ob_end_clean(); }
        throw $e;
    }
}

/** 实际绘制（内部函数，输出由 captcha_draw_png 统一缓冲） */
function captcha_render_png(string $code, int $w, int $h): string {
    $img = imagecreatetruecolor($w, $h);
    // 背景：浅色渐变
    $bg = imagecolorallocate($img, 246, 248, 251);
    imagefilledrectangle($img, 0, 0, $w, $h, $bg);

    $len = strlen($code);
    $cx = $w / ($len + 1);
    for ($i = 0; $i < $len; $i++) {
        $ch = $code[$i];
        // 每个字符随机颜色（深色系，保证可读）
        $r = random_int(20, 80);
        $g = random_int(30, 90);
        $b = random_int(40, 120);
        $color = imagecolorallocate($img, $r, $g, $b);
        // 字号 20~24，随机上下偏移、轻微倾斜用 imagettftext 若字体可用
        $size = random_int(18, 24);
        $x = (int)($cx * ($i + 0.5)) - 8;
        $y = random_int(24, 30);
        $angle = random_int(-12, 12);
        $font = captcha_font_path();
        if ($font !== '' && function_exists('imagettftext')) {
            imagettftext($img, $size, $angle, $x, $y, $color, $font, $ch);
        } else {
            // 无字体时用内置字体放大近似（imagestring 字号固定 5 最大）
            imagestring($img, 5, $x, (int)($y - $size / 2), $ch, $color);
        }
    }

    // 干扰线
    for ($i = 0; $i < 6; $i++) {
        $color = imagecolorallocate($img, random_int(150, 210), random_int(150, 210), random_int(150, 210));
        imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $color);
    }
    // 噪点
    for ($i = 0; $i < 120; $i++) {
        $color = imagecolorallocate($img, random_int(180, 230), random_int(180, 230), random_int(180, 230));
        imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $color);
    }

    ob_start();
    imagepng($img);
    $png = (string)ob_get_clean();
    imagedestroy($img);
    return $png;
}

/** 找一个可用的 TTF 字体（优先站点自带，其次系统路径），找不到返回空串 */
function captcha_font_path(): string {
    static $cached = null;
    if ($cached !== null) return $cached;

    $candidates = [
        // 站点自带（不受 open_basedir 限制）
        __DIR__ . '/../../assets/fonts/captcha.ttf',
        __DIR__ . '/../../assets/fonts/DejaVuSans-Bold.ttf',
        // Windows
        'C:/Windows/Fonts/arial.ttf',
        'C:/Windows/Fonts/verdana.ttf',
        'C:/Windows/Fonts/segoeui.ttf',
        // Linux 常见路径
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
    ];
    // open_basedir 限制下 is_file() 会抛 Warning 并污染 PNG 输出，必须静默探测
    $old = ini_get('open_basedir');
    foreach ($candidates as $f) {
        $ok = false;
        set_error_handler(static fn() => true);
        try {
            $ok = is_file($f) && is_readable($f);
        } finally {
            restore_error_handler();
        }
        if ($ok) {
            return $cached = $f;
        }
    }
    return $cached = '';
}

/** 校验验证码：一次性、忽略大小写；成功或失败都删除该 token */
function captcha_verify(?string $token, ?string $code): bool {
    $token = (string)$token;
    $code = (string)$code;
    if ($token === '' || $code === '') return false;
    $pdo = db_connect();
    $stmt = $pdo->prepare('SELECT code, expires_at FROM captcha WHERE token=?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) return false;
    // 无论对错，一次性使用，立即删除
    $pdo->prepare('DELETE FROM captcha WHERE token=?')->execute([$token]);
    if ((int)$row['expires_at'] < time()) return false;
    return strtoupper(trim($code)) === strtoupper((string)$row['code']);
}

