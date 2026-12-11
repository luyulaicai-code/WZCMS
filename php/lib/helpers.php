<?php
/** 与原 server.js 对齐的工具函数 */

function str_v($v, $max = 200): string {
    $s = is_null($v) ? '' : (string)$v;
    // 去掉 NUL 等控制字符（保留 \t \n \r），避免被带进日志、响应头或邮件头
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
    if ($clean !== null) $s = $clean;
    return mb_substr(trim($s), 0, $max);
}

/**
 * 取客户端真实 IP。
 * 安全要点：X-Forwarded-For 可被客户端任意伪造，只有直连对端是可信反向代理时才参考它，
 * 且只取代理追加在最右侧的地址（左侧部分是客户端自己写的，不可信）。
 */
function client_ip(): string {
    $remote = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $trusted = array_filter(array_map('trim', explode(',', (string)(getenv('TRUSTED_PROXIES') ?: '127.0.0.1,::1'))));
    if (!in_array($remote, $trusted, true)) return $remote;

    $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($xff === '') return $remote;
    $parts = array_values(array_filter(array_map('trim', explode(',', $xff)), 'strlen'));
    for ($i = count($parts) - 1; $i >= 0; $i--) {
        if (filter_var($parts[$i], FILTER_VALIDATE_IP)) return $parts[$i];
    }
    return $remote;
}

/* ------------------------------ 访问限流（库表 rate_limits） ------------------------------ */

function rate_status(string $bucket, int $limit, int $window): array {
    $stmt = db_connect()->prepare('SELECT hits, reset_at FROM rate_limits WHERE bucket=?');
    $stmt->execute([$bucket]);
    $r = $stmt->fetch();
    $now = time();
    if (!$r || (int)$r['reset_at'] <= $now) {
        return ['blocked' => false, 'left' => $window];
    }
    $left = (int)$r['reset_at'] - $now;
    return ['blocked' => ((int)$r['hits'] >= $limit), 'left' => max(0, $left)];
}

/** 记一次访问；窗口过期则重新计数 */
function rate_hit(string $bucket, int $window): void {
    $now = time();
    $until = $now + $window;
    db_connect()->prepare(
        'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE
           hits = IF(reset_at <= ?, 1, hits + 1),
           reset_at = IF(reset_at <= ?, ?, reset_at)'
    )->execute([$bucket, $until, $now, $now, $until]);
}

function rate_clear(string $bucket): void {
    db_connect()->prepare('DELETE FROM rate_limits WHERE bucket=?')->execute([$bucket]);
}


/** 字符串数组字段：原 list() */
function list_v($v, $maxItems = 30, $maxLen = 800): array {
    if (!is_array($v)) return [];
    $out = [];
    foreach ($v as $s) {
        $s = str_v($s, $maxLen);
        if ($s !== '') $out[] = $s;
        if (count($out) >= $maxItems) break;
    }
    return $out;
}

function is_date_v($v): bool {
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v);
}

/** 站内 /uploads、/assets 或 http(s) 外链 */
function image_url_value($v): string {
    $s = str_v($v, 300);
    if ($s === '') return '';
    if (preg_match('#^https?://#i', $s)) return $s;
    if ($s[0] === '/') return preg_match('#^/(uploads|assets)/#', $s) ? $s : '';
    if (preg_match('#^(uploads|assets)/#', $s)) return '/' . $s;
    return '';
}

/** 富文本白名单清洗：与 Node sanitizeRichHtml 等价 */
function sanitize_rich_html($html): string {
    if (!is_string($html) || $html === '') return '';
    $allowed = [
        'p'=>1,'br'=>1,'img'=>1,'strong'=>1,'b'=>1,'em'=>1,'i'=>1,'u'=>1,
        'h2'=>1,'h3'=>1,'h4'=>1,'ul'=>1,'ol'=>1,'li'=>1,'a'=>1,'span'=>1,
        'blockquote'=>1,'hr'=>1,'code'=>1,'pre'=>1,
        'table'=>1,'thead'=>1,'tbody'=>1,'tr'=>1,'td'=>1,'th'=>1,
    ];
    $tokens = [];
    $out = preg_replace('/<!--[\s\S]*?-->/', '', $html);
    $out = preg_replace_callback('/<\/?([a-zA-Z][a-zA-Z0-9]*)((\s[^<>]*?)?)\/?>/', function ($m) use (&$tokens, $allowed) {
        $tag = strtolower($m[1]);
        $attrs = $m[2] ?? '';
        $isClose = str_starts_with($m[0], '</');
        if (!isset($allowed[$tag])) return '';
        if ($isClose) $rebuilt = '</' . $tag . '>';
        elseif ($tag === 'br') $rebuilt = '<br>';
        elseif ($tag === 'img') {
            $src = attr_value($attrs, 'src');
            $alt = attr_value($attrs, 'alt');
            $clean = image_url_value($src);
            if ($clean === '') return '';
            $rebuilt = '<img src="' . htmlspecialchars($clean, ENT_QUOTES) . '"' .
                ($alt !== '' ? ' alt="' . htmlspecialchars($alt, ENT_QUOTES) . '"' : '') . '>';
        } elseif ($tag === 'a') {
            $href = str_replace('&amp;', '&', attr_value($attrs, 'href'));
            $clean = preg_match('#^(https?://|/|#)#i', $href) ? $href : '';
            $rebuilt = '<a href="' . htmlspecialchars($clean, ENT_QUOTES) . '">';
        } else {
            $rebuilt = '<' . $tag . '>';
        }
        $key = "\0" . count($tokens) . "\0";
        $tokens[] = $rebuilt;
        return $key;
    }, $out);
    $out = str_replace(['<', '>'], ['&lt;', '&gt;'], $out);
    foreach ($tokens as $i => $tok) $out = str_replace("\0$i\0", $tok, $out);
    return $out;
}

function attr_value(string $attrs, string $name): string {
    if (preg_match('/\b' . preg_quote($name, '/') . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $m)) {
        $v = $m[2] ?? $m[3] ?? $m[4] ?? '';
        return str_replace('&amp;', '&', $v);
    }
    return '';
}

function esc_html_v($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 统一安全响应头（页面与接口共用）。
 * 只设置不会影响页面正常渲染的指令：不使用 default-src，避免拦截站内内联脚本/样式。
 */
function security_headers(): void {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    $https = ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    if ($https) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

/**
 * CSV 单元格安全处理：Excel / WPS 会把以 = + - @ 开头的内容当公式执行，
 * 导出后由管理员打开可能触发外部命令，故前置单引号强制按文本处理。
 */
function csv_safe($v): string {
    $s = (string)$v;
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) $s = "'" . $s;
    return $s;
}


/** 生成与 Node db.uid() 类似的短 id */
function uid_v(string $prefix): string {
    return $prefix . '-' . bin2hex(random_bytes(4));
}

/**
 * 发放一个全局唯一的文章编号（跨所有内容表不重复）。
 * 编号由 article_seq 自增发放，删除文章后号作废、不复用。
 */
function next_nid(?PDO $pdo = null): int {
    $pdo = $pdo ?: db_connect();
    $pdo->prepare('INSERT INTO article_seq (created_at) VALUES (?)')->execute([now_sql()]);
    return (int)$pdo->lastInsertId();
}

/** 规范化栏目标识：只保留英文小写、数字与连字符 */
function slugify_cat(string $s, int $max = 30): string {
    $s = strtolower(trim($s));
    $s = (string)preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return substr($s, 0, $max);
}

/**
 * 生成全局唯一的栏目标识。
 * - 用户填了英文标识 → 规范化后使用，冲突自动加后缀
 * - 用户没填 → 自动生成一个编码（c + 6 位十六进制）
 */
function unique_cat_slug(string $want, string $ignoreId = '', int $max = 30): string {
    $pdo = db_connect();
    $base = slugify_cat($want, $max);
    if ($base === '') $base = 'c' . substr(bin2hex(random_bytes(4)), 0, 6);
    // 纯数字标识会和「/数字/」这类地址混淆，补前缀
    if (preg_match('/^\d+$/', $base)) $base = 'c' . $base;

    $slug = $base;
    for ($i = 0; $i < 30; $i++) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug=? AND id<>?');
        $st->execute([$slug, $ignoreId]);
        if ((int)$st->fetchColumn() === 0) return $slug;
        $slug = $base . '-' . substr(bin2hex(random_bytes(2)), 0, 3);
    }
    return $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

/** 栏目 ID → 栏目标识（前台拼地址用，单次请求内缓存） */
function cat_slug_of(string $catId): string {
    if ($catId === '') return '';
    static $cache = [];
    if (isset($cache[$catId])) return $cache[$catId];
    $slug = '';
    try {
        $st = db_connect()->prepare('SELECT slug FROM categories WHERE id=?');
        $st->execute([$catId]);
        $slug = (string)($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $slug = '';
    }
    return $cache[$catId] = $slug;
}

/**
 * 栏目 ID → 栏目名称（单次请求内缓存）。
 * 内容行上没有冗余栏目名（如 cases 表没有 cat_label 列）时用它兜底。
 */
function cat_name_of(string $catId): string {
    if ($catId === '') return '';
    static $cache = [];
    if (isset($cache[$catId])) return $cache[$catId];
    $name = '';
    try {
        $st = db_connect()->prepare('SELECT name FROM categories WHERE id=?');
        $st->execute([$catId]);
        $name = (string)($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $name = '';
    }
    return $cache[$catId] = $name;
}

/**
 * 内容的前台地址：/栏目标识/文章编号。
 * 没有栏目或编号时返回空串，调用方可回退到模型默认地址。
 */
function article_url_of(string $catId, $nid): string {
    $slug = cat_slug_of($catId);
    $nid = (int)$nid;
    if ($slug === '' || $nid <= 0) return '';
    return '/' . rawurlencode($slug) . '/' . $nid;
}

/** 把 DateTime 字符串转成 MySQL DATETIME，或当前时间 */
function now_sql(): string { return date('Y-m-d H:i:s'); }
function to_sql_date($v) {
    if (!$v) return null;
    $ts = strtotime($v);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}
/** 输出给前端的 ISO 时间（与原 JSON 一致） */
function to_iso($v) {
    if (!$v) return null;
    $ts = strtotime($v);
    return $ts ? gmdate('Y-m-d\TH:i:s\Z', $ts) : null;
}

/** JSON 列解码为数组 */
function json_arr($v): array {
    if ($v === null || $v === '') return [];
    $d = json_decode($v, true);
    return is_array($d) ? $d : [];
}

function looks_like_image(string $buf, string $mime): bool {
    if (strlen($buf) < 64) return false;
    if ($mime === 'image/jpeg') return ord($buf[0]) === 0xff && ord($buf[1]) === 0xd8;
    if ($mime === 'image/png') return substr($buf, 0, 8) === "\x89PNG\r\n\x1a\n";
    if ($mime === 'image/webp') return substr($buf, 0, 4) === 'RIFF' && substr($buf, 8, 4) === 'WEBP';
    if ($mime === 'image/gif') return substr($buf, 0, 3) === 'GIF';
    return false;
}
