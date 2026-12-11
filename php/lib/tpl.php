<?php
/**
 * wzCMS · 模板标签引擎
 * ------------------------------------------------------------------
 * 模板文件为纯 HTML，里面写标签，引擎在编译期把它转成 PHP 并缓存。
 *
 *   {wzcms:company}                      单标签
 *   {wzcms:list type=news num=6}…{/wzcms:list}    块标签
 *   [list:title]                         块内字段标签
 *   {wzcms:if company}…{else}…{/wzcms:if}
 *   {wzcms:include file="head"}          编译期内联
 *
 * 设计原则：
 * 1. 编译成 PHP 再执行，循环/条件走原生语法，比字符串替换快且支持嵌套；
 * 2. 缓存键含模板包内所有文件的 mtime，改模板即失效，不需要手动清缓存；
 * 3. 模板目录禁止公网访问，编译产物放 runtime/tpl 同样禁止访问。
 */

const WZ_TPL_VERSION = '1.0.0';

/** 块标签（有闭合标签的） */
const WZ_BLOCK_TAGS = ['list', 'detail', 'page', 'nav', 'subnav', 'catlist', 'links', 'each', 'if', 'related'];

/** 站点根目录 */
function wz_root(): string {
    return dirname(__DIR__, 2);
}

/** 模板包根目录 */
function wz_tpl_root(): string {
    return wz_root() . '/templates';
}

/** 编译缓存目录 */
function wz_cache_dir(): string {
    $dir = wz_root() . '/runtime/tpl';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir;
}

/** 模板包名：settings.template 或 ?tpl= 预览；未配置时返回空字符串（走站点根目录老页面） */
function wz_tpl_name(): string {
    static $name = null;
    if ($name !== null) return $name;
    $name = '';
    $want = (string)($GLOBALS['__wz_tpl_override'] ?? '');
    if ($want === '' && function_exists('wz_settings')) {
        $want = (string)(wz_settings()['template'] ?? '');
    }
    if ($want !== '' && preg_match('/^[a-z0-9_-]+$/i', $want) && is_dir(wz_tpl_root() . '/' . $want)) {
        $name = $want;
    }
    return $name;
}

/** 临时切换模板包（模板预览 / 多站点），传 null 恢复按设置读取 */
function wz_tpl_set(?string $name): void {
    $GLOBALS['__wz_tpl_override'] = $name;
}

/** 解析模板包内的相对路径，拒绝目录穿越 */
function wz_tpl_path(string $file): string {
    $pack = wz_tpl_name();
    if ($pack === '') return '';
    $file = str_replace('\\', '/', trim($file));
    $file = ltrim($file, '/');
    if ($file === '' || str_contains($file, '..')) return '';
    if (!preg_match('/\.[a-z0-9]+$/i', $file)) $file .= '.html';
    $path = wz_tpl_root() . '/' . $pack . '/' . $file;
    return is_file($path) ? $path : '';
}

/** 模板包内文件的最大修改时间，用于缓存失效 */
function wz_tpl_stamp(): int {
    static $stamp = null;
    if ($stamp !== null) return $stamp;
    $pack = wz_tpl_name();
    if ($pack === '') return $stamp = 0;
    $dir = wz_tpl_root() . '/' . $pack;
    $max = 0;
    $it = @new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    if ($it) {
        foreach ($it as $f) {
            if ($f->isFile()) $max = max($max, (int)$f->getMTime());
        }
    }
    return $stamp = $max;
}

/** 渲染模板包内的文件，$vars 会以局部变量注入模板 */
function wz_render(string $file, array $vars = []): string {
    $path = wz_tpl_path($file);
    if ($path === '') return '';
    $php = wz_compile_file($path);
    if ($php === '') return '';
    extract($vars, EXTR_SKIP);
    ob_start();
    try {
        include $php;
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
    return (string)ob_get_clean();
}

/** 编译文件（带缓存），返回可 include 的 PHP 路径 */
function wz_compile_file(string $path): string {
    $key = md5($path . '|' . wz_tpl_stamp() . '|' . WZ_TPL_VERSION);
    $cache = wz_cache_dir() . '/' . $key . '.php';
    if (is_file($cache)) return $cache;

    $src = (string)@file_get_contents($path);
    $php = "<?php if (!defined('WZ_TPL_VERSION')) { http_response_code(404); exit; } ?>\n"
         . wz_compile_source($src, dirname($path), 0);

    $tmp = $cache . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $php) === false) {
        // 缓存目录不可写时退化为内存执行，保证前台不白屏
        $mem = wz_cache_dir() . '/mem_' . $key . '.php';
        @file_put_contents($mem, $php);
        return is_file($mem) ? $mem : $tmp;
    }
    @rename($tmp, $cache);
    return is_file($cache) ? $cache : $tmp;
}

/** 清空编译缓存 */
function wz_clear_cache(): int {
    $dir = wz_cache_dir();
    $n = 0;
    foreach ((array)@glob($dir . '/*.php') as $f) {
        if (@unlink($f)) $n++;
    }
    return $n;
}

/* ==================================================================
 *  编译：模板源码 -> PHP
 * ================================================================== */

function wz_compile_source(string $src, string $baseDir = '', int $depth = 0): string {
    if ($depth > 8) return '';
    $tokens = wz_tokenize($src);
    $i = 0;
    $hit = null;
    return wz_seq($tokens, $i, [], $hit, $baseDir, $depth);
}

/** 词法分析：切成 text / open / close / else 四类 */
function wz_tokenize(string $src): array {
    $tokens = [];
    // {wzcms:xxx ...} 与 {/wzcms:xxx}；{else} / {wzcms:else} 两种写法都认
    $re = '/\{(\/?)(wzcms:[a-zA-Z_][a-zA-Z0-9_]*|else)((?:"[^"]*"|\'[^\']*\'|[^}])*)\}/';
    if (!preg_match_all($re, $src, $m, PREG_OFFSET_CAPTURE)) {
        return [['type' => 'text', 'raw' => $src]];
    }
    $pos = 0;
    foreach ($m[0] as $k => $whole) {
        $offset = (int)$whole[1];
        if ($offset > $pos) {
            $tokens[] = ['type' => 'text', 'raw' => substr($src, $pos, $offset - $pos)];
        }
        $slash = $m[1][$k][0];
        $rawName = $m[2][$k][0];
        $name = str_starts_with($rawName, 'wzcms:') ? strtolower(substr($rawName, 6)) : strtolower($rawName);
        $args = (string)($m[3][$k][0] ?? '');
        if ($name === 'else') {
            $tokens[] = ['type' => 'else', 'name' => 'else', 'args' => '', 'raw' => $whole[0]];
        } elseif ($slash === '/') {
            $tokens[] = ['type' => 'close', 'name' => $name, 'args' => '', 'raw' => $whole[0]];
        } else {
            $tokens[] = ['type' => 'open', 'name' => $name, 'args' => $args, 'raw' => $whole[0]];
        }
        $pos = $offset + strlen($whole[0]);
    }
    if ($pos < strlen($src)) $tokens[] = ['type' => 'text', 'raw' => substr($src, $pos)];
    return $tokens;
}

/**
 * 顺序编译一段 token。
 * $terms 是终止标签名集合（如 ['list']），遇到即返回；$hit 带出终止 token。
 */
function wz_seq(array $tokens, int &$i, array $terms, ?array &$hit, string $baseDir, int $depth): string {
    $out = '';
    $n = count($tokens);
    while ($i < $n) {
        $t = $tokens[$i];

        if ($t['type'] === 'close' && in_array($t['name'], $terms, true)) {
            $hit = $t;
            $i++;
            return $out;
        }
        if ($t['type'] === 'else' && in_array('else', $terms, true)) {
            $hit = $t;
            $i++;
            return $out;
        }
        if ($t['type'] === 'text') {
            $out .= wz_compile_text($t['raw']);
            $i++;
            continue;
        }
        if ($t['type'] === 'close' || $t['type'] === 'else') {
            $i++; // 孤立的闭合/else，直接丢弃
            continue;
        }

        $name = $t['name'];
        $args = wz_parse_args($t['args']);
        $i++;

        // 编译期内联：{wzcms:include file="head"}
        if ($name === 'include') {
            $file = (string)($args['file'] ?? '');
            if ($file !== '') {
                $inc = wz_tpl_path($file);
                if ($inc !== '') {
                    $out .= wz_compile_source((string)@file_get_contents($inc), dirname($inc), $depth + 1);
                }
            }
            continue;
        }

        // 设置页面上下文：{wzcms:set title="..." desc="..."}
        // 必须写在 {wzcms:include file="_head"} 之前才生效
        // 加 fallback="1" 表示「只填空值」：栏目单独配了 SEO 就用栏目的，没有才用这里的静态文案
        if ($name === 'set') {
            $pairs = $args;
            unset($pairs['_expr']);
            $fallback = false;
            if (isset($pairs['fallback'])) {
                $fallback = !in_array((string)$pairs['fallback'], ['0', 'false', 'no', ''], true);
                unset($pairs['fallback']);
            }
            if ($pairs) {
                $out .= $fallback
                    ? '<?php wz_set_ctx_default(' . var_export($pairs, true) . '); ?>'
                    : '<?php wz_set_ctx(' . var_export($pairs, true) . '); ?>';
            }
            continue;
        }

        // 非块标签：直接求值
        if (!in_array($name, WZ_BLOCK_TAGS, true)) {
            $out .= '<?php echo wz_tag_value(' . var_export($name, true) . ', ' . var_export($args, true) . '); ?>';
            continue;
        }

        // 条件标签单独处理（有 else 分支）
        if ($name === 'if') {
            $inner = null;
            $body = wz_seq($tokens, $i, ['if', 'else'], $inner, $baseDir, $depth);
            if ($inner && $inner['type'] === 'else') {
                $dummy = null;
                $elseBody = wz_seq($tokens, $i, ['if'], $dummy, $baseDir, $depth);
                $out .= '<?php if (wz_cond(' . var_export((string)($args['_expr'] ?? ''), true) . ')): ?>'
                      . $body . '<?php else: ?>' . $elseBody . '<?php endif; ?>';
            } else {
                $out .= '<?php if (wz_cond(' . var_export((string)($args['_expr'] ?? ''), true) . ')): ?>'
                      . $body . '<?php endif; ?>';
            }
            continue;
        }

        // 其余块标签：编译 body 后包一层循环
        $inner = null;
        $body = wz_seq($tokens, $i, [$name], $inner, $baseDir, $depth);
        $out .= wz_block_code($name, $args, $body);
    }
    return $out;
}

/** 块标签的 PHP 包装 */
function wz_block_code(string $name, array $args, string $body): string {
    $a = var_export($args, true);
    // 编译产物运行在 include 的局部作用域里，数据栈必须走 $GLOBALS 才能跨函数共享
    $push = "\$GLOBALS['__wz_stack'][] = ";
    $pop  = "array_pop(\$GLOBALS['__wz_stack']);";

    $loopFns = [
        'list'       => 'wz_tag_list',
        'related'    => 'wz_tag_related',
        'nav'        => 'wz_tag_navs',
        'subnav'     => 'wz_tag_subnavs',
        'catlist'    => 'wz_tag_cats',
        'links'      => 'wz_tag_links',
        'each'       => 'wz_tag_each',
    ];
    if (isset($loopFns[$name])) {
        return '<?php foreach (' . $loopFns[$name] . '(' . $a . ') as $__wz_it) { ' . $push . '$__wz_it; ?>'
             . $body . '<?php ' . $pop . ' } ?>';
    }

    $singleFns = ['detail' => 'wz_tag_detail', 'page' => 'wz_tag_page'];
    if (isset($singleFns[$name])) {
        return '<?php ' . $push . $singleFns[$name] . '(' . $a . '); ?>'
             . $body . '<?php ' . $pop . ' ?>';
    }
    return '';
}

/** 解析标签参数：key="v" / key='v' / key=v / 裸值（视为第一个参数） */
function wz_parse_args(string $s): array {
    $s = trim($s);
    $out = [];
    if ($s === '') return $out;
    // 条件标签：整串当作表达式
    $out['_expr'] = $s;

    if (preg_match_all('/([a-zA-Z_][\w-]*)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s"\']+))/', $s, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) {
            $key = strtolower($x[1]);
            if (isset($x[3]) && $x[3] !== '') $val = $x[3];
            elseif (isset($x[4]) && $x[4] !== '') $val = $x[4];
            else $val = $x[5] ?? '';
            $out[$key] = $val;
        }
    }
    // 裸值：{wzcms:list news} 里的 news
    $stripped = preg_replace('/([a-zA-Z_][\w-]*)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s"\']+))/', ' ', $s);
    $bare = trim((string)$stripped);
    if ($bare !== '' && !isset($out['type'])) $out['type'] = $bare;
    return $out;
}

/** 正文里的 [list:title len=20] 字段标签 */
function wz_compile_text(string $text): string {
    if (strpos($text, '[') === false) return $text;
    // 当前栏目的通用字段：[curcat:name] 等，页面任何位置都能取（不依赖当前条目）
    $out = preg_replace_callback('/\[curcat:([a-zA-Z_][a-zA-Z0-9_]*)((?:\s+[a-zA-Z_]+=(?:"[^"]*"|\'[^\']*\'|[^\s\]]+))*)\]/', function ($m) {
        $args = wz_parse_args($m[2] ?? '');
        unset($args['_expr']);
        return '<?php echo wz_cur_cat_value(' . var_export($m[1], true) . ', ' . var_export($args, true) . '); ?>';
    }, $text);
    if ($out === null) $out = $text;
    $re = '/\[(list|detail|nav|subnav|cat|link|item|page|field):([a-zA-Z_][a-zA-Z0-9_]*)((?:\s+[a-zA-Z_]+=(?:"[^"]*"|\'[^\']*\'|[^\s\]]+))*)\]/';
    $out = preg_replace_callback($re, function ($m) {
        $args = wz_parse_args($m[3] ?? '');
        unset($args['_expr']);
        return '<?php echo wz_item(' . var_export($m[2], true) . ', ' . var_export($args, true) . '); ?>';
    }, $out);
    return $out === null ? $text : $out;
}
