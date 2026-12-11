<?php
/**
 * wzCMS · 标签数据层
 * ------------------------------------------------------------------
 * 引擎编译出的 PHP 调用这里的函数取数据，模板作者只需要记标签名。
 * 所有函数都以 wz_ 开头，避免与 api.php 里的业务函数重名。
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/helpers.php';

/* ==================================================================
 *  运行时上下文
 * ================================================================== */

$GLOBALS['__wz_stack'] = $GLOBALS['__wz_stack'] ?? [];   // 块内当前数据栈
$GLOBALS['__wz_ctx']   = $GLOBALS['__wz_ctx'] ?? [];     // 页面上下文
$GLOBALS['__wz_meta']  = $GLOBALS['__wz_meta'] ?? null;  // 最近一次分页信息

/** 设置页面上下文（由 render.php / detail.php 调用） */
function wz_set_ctx(array $ctx): void {
    $GLOBALS['__wz_ctx'] = array_merge($GLOBALS['__wz_ctx'], $ctx);
}

/**
 * 只填空值：模板里 {wzcms:set … fallback="1"} 走这条路。
 * 目的是让「栏目单独配的 SEO」优先于模板写死的静态文案，没配时才用静态文案兜底。
 */
function wz_set_ctx_default(array $ctx): void {
    foreach ($ctx as $k => $v) {
        $cur = $GLOBALS['__wz_ctx'][$k] ?? '';
        if ($cur === '' || $cur === null) $GLOBALS['__wz_ctx'][$k] = $v;
    }
}

function wz_ctx(string $key = '', $default = '') {
    if ($key === '') return $GLOBALS['__wz_ctx'];
    return $GLOBALS['__wz_ctx'][$key] ?? $default;
}

/** 取栈顶数据 */
function wz_top(): array {
    $stack = $GLOBALS['__wz_stack'];
    if (!$stack) return [];
    $top = end($stack);
    return is_array($top) ? $top : [];
}

/* ==================================================================
 *  图标：区块条目里存的是图标名，这里转成与前台一致的 SVG
 * ================================================================== */

function wz_icon_paths(): array {
    static $map = null;
    if ($map !== null) return $map;
    return $map = [
        'browser'   => '<rect x="2" y="3" width="20" height="15" rx="2"/><path d="M8 21h8M12 18v3"/><path d="M6 7h6M6 11h4"/>',
        'cart'      => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h2.4l2.2 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 7H6"/>',
        'mobile'    => '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 18h4"/><path d="M9 7h6M9 11h4"/>',
        'megaphone' => '<path d="m3 11 18-5v8L3 19v-8Z"/><path d="M7 9v6"/><path d="M19 10v6a3 3 0 0 1-3 3"/>',
        'code'      => '<path d="m8 6-6 6 6 6M16 6l6 6-6 6"/><path d="m13.5 4-3 16"/>',
        'cloud'     => '<path d="M18 10a6 6 0 0 0-12 0"/><rect x="2" y="10" width="4" height="7" rx="1.5"/><rect x="18" y="10" width="4" height="7" rx="1.5"/><path d="M20 17v1a3 3 0 0 1-3 3h-3"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'chat'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/><path d="M8 9h8M8 13h5"/>',
        'spark'     => '<path d="M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/>',
        'compass'   => '<circle cx="12" cy="12" r="9"/><path d="M12 17a5 5 0 0 0 0-10"/><circle cx="12" cy="7" r="1"/>',
        'chart'     => '<path d="M3 3v18h18"/><path d="m7 14 3.5-4 3 2.5L20 6"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/>',
        'bank'      => '<path d="M3 10h18M3 6h18M3 14h18M3 18h18"/><rect x="3" y="4" width="18" height="16" rx="2"/>',
        'card'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18"/>',
        'wallet'    => '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'layers'    => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
        'book'      => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
        'truck'     => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'store'     => '<path d="M4 9h16v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9Z"/><path d="m3 9 2-5h14l2 5"/><path d="M9 21v-6h6v6"/>',
    ];
}

/** 图标名 -> 完整 SVG（与前台 api.js 输出一致，stroke-width 1.7） */
function wz_icon(string $name): string {
    $paths = wz_icon_paths();
    $p = $paths[$name] ?? $paths['browser'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
}

/* ==================================================================
 *  站点设置
 * ================================================================== */

function wz_settings(): array {
    static $s = null;
    if ($s !== null) return $s;
    $s = [];
    try {
        $row = db_connect()->query('SELECT * FROM settings WHERE id=1')->fetch();
        if ($row) $s = $row;
    } catch (Throwable $e) {
        $s = [];
    }
    return $s;
}

function wz_setting(string $key, string $default = ''): string {
    $v = wz_settings()[$key] ?? '';
    return $v === null || $v === '' ? $default : (string)$v;
}

/** 站点根路径（部署在子目录时自动识别） */
function wz_base(): string {
    static $base = null;
    if ($base !== null) return $base;
    $base = '';
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    // 模板渲染统一走根目录入口，SCRIPT_NAME 形如 /index.html 或 /php/detail.php
    if (str_starts_with($script, '/php/')) $base = '';
    return $base;
}

function wz_asset(string $path): string {
    return wz_base() . '/' . ltrim($path, '/');
}

/** 二维码图片标签：设置里没配就输出空串（前台不留破图） */
function wz_qr_img(string $settingKey, string $alt): string {
    $v = wz_setting($settingKey);
    if ($v === '') return '';
    $src = preg_match('#^https?://#i', $v) ? $v : wz_asset($v);
    return '<img src="' . esc_html_v($src) . '" alt="' . esc_html_v($alt) . '">';
}

/** 内容详情页地址（旧规则，保留作兜底与 301 源） */
function wz_url_news(string $id): string {
    return wz_base() . '/news/' . rawurlencode($id) . '.html';
}
function wz_url_case(string $id): string {
    return wz_base() . '/case/' . rawurlencode($id) . '.html';
}
function wz_url_page(string $slug): string {
    return wz_base() . '/page/' . rawurlencode($slug) . '.html';
}
function wz_url_product(string $id): string {
    return wz_base() . '/product/' . rawurlencode($id) . '.html';
}
/** 自定义内容类型的详情地址：/{type}/{id}.html */
function wz_url_content(string $type, string $id): string {
    return wz_base() . '/' . rawurlencode($type) . '/' . rawurlencode($id) . '.html';
}

/* ------------------------- 统一地址规则 ------------------------- *
 * 栏目：/{栏目标识}/
 * 文章：/{栏目标识}/{文章编号}        例：/hangye/1
 * 所有内容都用同一套地址，不再区分 news/case/product 前缀。
 */

/** 栏目标识 → 栏目地址 /{slug}/ */
function wz_url_category(string $slug): string {
    $slug = trim($slug);
    return $slug === '' ? wz_base() . '/' : wz_base() . '/' . rawurlencode($slug) . '/';
}

/** 文章地址：/{栏目标识}/{编号}；参数不足时返回空串 */
function wz_url_article(string $catId, $nid): string {
    $u = article_url_of($catId, $nid);
    return $u === '' ? '' : wz_base() . $u;
}

/* ==================================================================
 *  当前栏目（页面上下文）的通用字段
 * ------------------------------------------------------------------
 *  多个栏目共用同一个列表 / 详情模板时，靠它判断「现在渲染的是哪个栏目」。
 *  三种取法：
 *    1. 页面级标签：{wzcms:cat_name} {wzcms:cat_id} {wzcms:cat_url} …
 *    2. 页面级字段：[curcat:name] [curcat:url] [curcat:slug] …
 *    3. 块内字段：  [list:curcat_name] [detail:curcat_name] …
 *
 *  注意：这里的「当前栏目」指页面所在的栏目；内容自己所属的栏目用
 *  [list:cat] [list:catname] [list:catslug] [list:caturl]。
 * ================================================================== */

/** 当前栏目的统一字段集（按 ctx 里的 cat / cat_slug 定位，单次请求内缓存） */
function wz_cur_cat_ctx(): array {
    static $cache = [];
    $catId = trim((string)wz_ctx('cat', ''));
    $slug  = trim((string)wz_ctx('cat_slug', ''));
    $key   = $catId !== '' ? 'id:' . $catId : ($slug !== '' ? 'slug:' . $slug : '');
    if ($key === '') return [];
    if (isset($cache[$key])) return $cache[$key];

    $row = null;
    try {
        $pdo = db_connect();
        if ($catId !== '') {
            $st = $pdo->prepare('SELECT * FROM categories WHERE id=? LIMIT 1');
            $st->execute([$catId]);
            $row = $st->fetch() ?: null;
        }
        if (!$row && $slug !== '') {
            $st = $pdo->prepare('SELECT * FROM categories WHERE slug=? LIMIT 1');
            $st->execute([$slug]);
            $row = $st->fetch() ?: null;
        }
    } catch (Throwable $e) {
        $row = null;
    }
    if (!$row) return [];

    $type = strtolower((string)($row['type'] ?? 'news'));
    $out = [
        'id'              => (string)$row['id'],
        'slug'            => (string)($row['slug'] ?? ''),
        'name'            => (string)($row['name'] ?? ''),
        'desc'            => (string)($row['description'] ?? ''),
        'custom_title'    => (string)($row['custom_title'] ?? ''),
        'custom_desc'     => (string)($row['custom_desc'] ?? ''),
        // title 是 custom_title 的别名：没配自定义标题时回退栏目名
        'title'           => (string)($row['custom_title'] ?? '') ?: (string)($row['name'] ?? ''),
        'url'             => wz_url_category((string)($row['slug'] ?? '')),
        'model'           => $type,
        'count'           => wz_cat_content_count((string)$row['id'], $type),
        'parent'          => (string)($row['parent_id'] ?? ''),
        'template'        => (string)($row['template'] ?? ''),
        'list_template'   => (string)($row['list_template'] ?? ''),
        'detail_template' => (string)($row['detail_template'] ?? ''),
        'seo_title'       => (string)($row['seo_title'] ?? ''),
        'seo_description' => (string)($row['seo_description'] ?? ''),
        'seo_keywords'    => (string)($row['seo_keywords'] ?? ''),
    ];
    $cache[$key] = $out;
    return $out;
}

/** 栏目下已发布的内容条数 */
function wz_cat_content_count(string $catId, string $type): int {
    if ($catId === '') return 0;
    try {
        $pdo = db_connect();
        if ($type === 'page') {
            $sql = 'SELECT COUNT(*) FROM pages WHERE cat=? AND visible=1';
            $bind = [$catId];
        } elseif ($type === 'news') {
            $sql = 'SELECT COUNT(*) FROM news WHERE cat=? AND published=1';
            $bind = [$catId];
        } elseif ($type === 'case') {
            $sql = 'SELECT COUNT(*) FROM cases WHERE cat=? AND published=1';
            $bind = [$catId];
        } elseif ($type === 'product') {
            $sql = 'SELECT COUNT(*) FROM products WHERE cat=? AND published=1';
            $bind = [$catId];
        } else {
            $sql = 'SELECT COUNT(*) FROM contents WHERE cat=? AND type=? AND published=1';
            $bind = [$catId, $type];
        }
        $st = $pdo->prepare($sql);
        $st->execute($bind);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/** 当前栏目字段（带 curcat_ 前缀），挂到 list / detail / related 的条目上 */
function wz_cur_cat_item(): array {
    $out = [];
    foreach (wz_cur_cat_ctx() as $k => $v) $out['curcat_' . $k] = $v;
    return $out;
}

/** 取当前栏目的某个字段：[curcat:xxx] 与 {wzcms:cat_xxx} 共用 */
function wz_cur_cat_value(string $field, array $args = []): string {
    $ctx = wz_cur_cat_ctx();
    if (!$ctx) return '';
    $field = strtolower($field);
    if (!array_key_exists($field, $ctx)) return '';
    $val = $ctx[$field];
    if (is_array($val)) $val = implode('、', array_map('strval', $val));
    $val = (string)$val;
    if (isset($args['len']) && (int)$args['len'] > 0) {
        $len = (int)$args['len'];
        if (mb_strlen($val) > $len) $val = mb_substr($val, 0, $len) . '…';
    }
    if (isset($args['default']) && $val === '') $val = (string)$args['default'];
    return esc_html_v($val);
}

/** 栏目 ID 或标识 → 栏目 ID（认标识，方便模板里写 cat="[curcat:slug]"） */
function wz_cat_id_of(string $key): string {
    $key = trim($key);
    if ($key === '' || $key === 'all') return $key;
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    $id = '';
    try {
        $st = db_connect()->prepare('SELECT id FROM categories WHERE id=? OR slug=? LIMIT 1');
        $st->execute([$key, $key]);
        $id = (string)($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $id = '';
    }
    return $cache[$key] = $id;
}


/** 自定义内容类型是否存在（content_types 表） */
function wz_content_type_exists(string $type): bool {
    if ($type === '') return false;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_connect()->query('SELECT id FROM content_types WHERE visible=1')->fetchAll() as $r) {
                $cache[(string)$r['id']] = true;
            }
        } catch (Throwable $e) { $cache = []; }
    }
    return isset($cache[$type]);
}

/* ==================================================================
 *  单标签：{wzcms:company}
 * ================================================================== */

function wz_tag_value(string $name, array $args = []): string {
    $name = strtolower($name);
    $s = wz_settings();

    switch ($name) {
        /* ---- 站点信息 ---- */
        case 'sitename':
        case 'site_name':
            return esc_html_v(wz_setting('site_name', '网站名称'));
        case 'company':
            return esc_html_v(wz_setting('company', wz_setting('site_name', '公司名称')));
        case 'slogan':
            return esc_html_v(wz_setting('slogan'));
        case 'logo':
            $logo = wz_setting('logo');
            return $logo === '' ? '' : esc_html_v(wz_asset($logo));
        case 'logo_img':
            $logo = wz_setting('logo');
            return $logo === '' ? '' : '<img src="' . esc_html_v(wz_asset($logo)) . '" alt="' . esc_html_v(wz_setting('company')) . '">';
        /* 二维码：wechat_qr / official_qr 输出图片地址，*_img 直接输出 <img> */
        case 'wechat_qr':
        case 'official_qr':
            $qr = wz_setting($name);
            if ($qr === '') return '';
            return esc_html_v(preg_match('#^https?://#i', $qr) ? $qr : wz_asset($qr));
        case 'wechat_qr_img':
            return wz_qr_img('wechat_qr', '微信二维码');
        case 'official_qr_img':
            return wz_qr_img('official_qr', '公众号二维码');
        case 'phone':
            return esc_html_v(wz_setting('phone'));
        case 'phone_display':
            return esc_html_v(wz_setting('phone_display', wz_setting('phone')));
        case 'tel':
            $p = wz_setting('phone');
            return $p === '' ? esc_html_v(wz_setting('phone_display'))
                : '<a href="tel:' . esc_html_v(preg_replace('/[^\d+]/', '', $p)) . '">' . esc_html_v(wz_setting('phone_display', $p)) . '</a>';
        case 'email':
            return esc_html_v(wz_setting('email'));
        case 'email_link':
            $e = wz_setting('email');
            return $e === '' ? '' : '<a href="mailto:' . esc_html_v($e) . '">' . esc_html_v($e) . '</a>';
        case 'address':
            return esc_html_v(wz_setting('address'));
        case 'hours':
            return esc_html_v(wz_setting('hours'));
        case 'icp':
            return esc_html_v(wz_setting('icp'));
        case 'wechat':
            return esc_html_v(wz_setting('wechat'));
        case 'copyright':
            $c = wz_setting('copyright');
            if ($c !== '') return esc_html_v(str_replace(['{year}', '{company}'], [date('Y'), wz_setting('company')], $c));
            return '© ' . date('Y') . ' ' . esc_html_v(wz_setting('company', wz_setting('site_name')));
        case 'year':
            return date('Y');

        /* ---- SEO ---- */
        case 'seo_title':
        case 'page_title':
        case 'title':
            $t = (string)wz_ctx('title');
            if ($t === '') $t = (string)wz_ctx('cat_name', '');
            if ($t === '') $t = (string)wz_ctx('page_name', '');
            return esc_html_v($t !== '' ? $t : wz_setting('seo_title', wz_setting('site_name')));
        case 'seo_description':
        case 'page_desc':
        case 'description':
            $d = (string)wz_ctx('desc');
            if ($d === '') $d = (string)wz_ctx('cat_desc', '');
            return esc_html_v($d !== '' ? $d : wz_setting('seo_description'));
        case 'keywords':
        case 'page_keywords':
            $k = (string)wz_ctx('keywords');
            return esc_html_v($k !== '' ? $k : wz_setting('keywords'));
        case 'canonical':
            $host = (($_SERVER['HTTPS'] ?? '') !== '' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '');
            return esc_html_v($host . ($_SERVER['REQUEST_URI'] ?? '/'));

        /* ---- 当前栏目（栏目列表页 / 专题页生效） ---- */
        case 'cat_name':
            $v = (string)wz_ctx('cat_name', '');
            return esc_html_v($v !== '' ? $v : wz_cur_cat_value('name'));
        case 'cat_desc':
            $v = (string)wz_ctx('cat_desc', '');
            return esc_html_v($v !== '' ? $v : wz_cur_cat_value('desc'));
        // 栏目单独配的 SEO 原值：没配就是空，模板里可配合 {wzcms:if} 判断
        case 'cat_seo_title':
            return esc_html_v((string)wz_ctx('cat_seo_title', ''));
        case 'cat_seo_description':
            return esc_html_v((string)wz_ctx('cat_seo_description', ''));
        case 'cat_seo_keywords':
            return esc_html_v((string)wz_ctx('cat_seo_keywords', ''));
        // 当前栏目的通用字段：共用同一个模板时用它区分「现在渲染的是哪个栏目」
        case 'cat_id':
        case 'cat_slug':
        case 'cat_url':
        case 'cat_model':
        case 'cat_count':
        case 'cat_parent':
        case 'cat_template':
        case 'cat_list_template':
        case 'cat_detail_template':
        case 'cat_custom_title':
        case 'cat_custom_desc':
            return wz_cur_cat_value(substr($name, 4), $args);
        // 栏目自定义标题：没填就回退栏目名（模板里最常用的一种）
        case 'cat_title':
            $v = wz_cur_cat_value('custom_title');
            if ($v !== '') return $v;
            $v = wz_cur_cat_value('name');
            if ($v !== '') return $v;
            $v = (string)wz_ctx('cat_name', '');
            if ($v !== '') return esc_html_v($v);
            return esc_html_v(wz_setting('site_name', '网站名称'));

        /* ---- 模板 / 环境 ---- */
        case 'template':
            return esc_html_v(wz_tpl_name());
        case 'asset':
            return esc_html_v(wz_asset((string)($args['src'] ?? '')));
        case 'url':
        case 'base':
            return esc_html_v(wz_base());
        case 'host':
            return esc_html_v((($_SERVER['HTTPS'] ?? '') !== '' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? ''));
        case 'version':
            return esc_html_v(WZ_TPL_VERSION);

        /* ---- 结构化 ---- */
        case 'breadcrumb':
            return wz_breadcrumb();
        case 'pager':
            return wz_pager($args);
        case 'form':
            return wz_inquiry_form($args);

        /* ---- 统计 ---- */
        case 'count':
            $t = strtolower((string)($args['type'] ?? 'news'));
            $t = $t === 'cases' ? 'case' : $t;
            $t = $t === 'case' ? 'cases' : ($t === 'product' ? 'products' : $t);
            try {
                if (!in_array($t, ['news', 'cases', 'products'], true)) {
                    // 自定义内容类型：统计 contents 表里该类型的内容数
                    if (!wz_content_type_exists($t)) return '0';
                    $st = db_connect()->prepare('SELECT COUNT(*) FROM contents WHERE published=1 AND type=?');
                    $st->execute([$t]);
                    return (string)(int)$st->fetchColumn();
                }
                return (string)(int)db_connect()->query('SELECT COUNT(*) FROM `' . $t . '` WHERE published=1')->fetchColumn();
            } catch (Throwable $e) { return '0'; }
        case 'catcount':
            $t = strtolower((string)($args['type'] ?? 'news'));
            try {
                $st = db_connect()->prepare('SELECT COUNT(*) FROM categories WHERE visible=1 AND type=?');
                $st->execute([$t]);
                return (string)(int)$st->fetchColumn();
            } catch (Throwable $e) { return '0'; }
    }

    // 兜底：自定义标签（后台「模板与标签 → 自定义标签」里维护）
    return wz_custom_tag_value($name);
}

/* ==================================================================
 *  自定义标签：后台自定义名字 + 呈现方式，前台 {wzcms:key} 直接输出
 * ================================================================== */

/** 读取自定义标签定义（settings.custom_tags，缓存） */
function wz_custom_tags(): array {
    static $tags = null;
    if ($tags !== null) return $tags;
    $tags = [];
    try {
        $raw = db_connect()->query('SELECT custom_tags FROM settings WHERE id=1')->fetchColumn();
        if ($raw) {
            $arr = json_decode((string)$raw, true);
            if (is_array($arr)) {
                foreach ($arr as $t) {
                    if (!is_array($t)) continue;
                    $key = strtolower((string)($t['key'] ?? ''));
                    if ($key === '') continue;
                    $tags[$key] = [
                        'label' => (string)($t['label'] ?? $key),
                        'type'  => (string)($t['type'] ?? 'text'),
                        'value' => (string)($t['value'] ?? ''),
                    ];
                }
            }
        }
    } catch (Throwable $e) { $tags = []; }
    return $tags;
}

/** 输出某个自定义标签，按 type 决定呈现方式 */
function wz_custom_tag_value(string $name): string {
    $tags = wz_custom_tags();
    $t = $tags[strtolower($name)] ?? null;
    if ($t === null) return '';

    $type = $t['type'];
    $value = $t['value'];

    switch ($type) {
        case 'image':
            if ($value === '') return '';
            return '<img src="' . esc_html_v(wz_asset($value)) . '" alt="' . esc_html_v($t['label']) . '">';
        case 'rich':
            // 富文本已在后台保存前做白名单清洗，这里原样输出
            return $value;
        case 'link':
            if ($value === '') return '';
            return '<a href="' . esc_html_v($value) . '">' . esc_html_v($t['label']) . '</a>';
        case 'number':
        case 'text':
        default:
            return esc_html_v($value);
    }
}

/* ==================================================================
 *  列表标签：{wzcms:list type=news cat=hangye num=6}
 * ================================================================== */

function wz_tag_list(array $args): array {
    // 内容模型：没写 type 时跟随当前页面（栏目页=该栏目的模型，详情页=这条内容的模型），
    // 这样一个列表模板能通用给任意栏目。
    $type = strtolower((string)($args['type'] ?? ''));
    if ($type === '') $type = strtolower((string)wz_ctx('type', ''));
    if ($type === '') $type = 'news';
    if ($type === 'cases') $type = 'case';
    if ($type === 'product') $type = 'product';
    // 自定义内容类型：登记在 content_types 表，标识形如 service
    $custom = !in_array($type, ['news', 'case', 'product'], true);
    if ($custom && !wz_content_type_exists($type)) return [];

    $table = $custom ? 'contents' : ($type === 'news' ? 'news' : ($type === 'case' ? 'cases' : 'products'));
    $num = (int)($args['num'] ?? 10);
    if ($num < 1) $num = 10;
    if ($num > 100) $num = 100;

    $where = ['published=1'];
    $bind = [];

    $cat = trim((string)($args['cat'] ?? ''));
    // 模板没写 cat 时跟随地址栏 ?cat=，这样栏目切换不用给每个页面写参数
    if ($cat === '') $cat = (string)wz_ctx('cat', '');
    if ($cat === '') $cat = (string)($_GET['cat'] ?? '');
    if ($cat !== '' && $cat !== 'all') {
        // cat 同时认栏目 ID 和栏目标识（slug），模板里可以直接写 cat="[curcat:slug]"
        $catId = wz_cat_id_of($cat);
        if ($catId !== '') $cat = $catId;
        if ($type === 'news') { $where[] = 'cat=?'; $bind[] = $cat; }
        elseif ($type === 'product') { $where[] = 'cat=?'; $bind[] = $cat; }
        elseif ($custom) { $where[] = 'cat=?'; $bind[] = $cat; }
        else {
            // 案例：栏目id 走 cat 列；也兼容老写法「按行业标签筛」(tag / type 文本)
            $where[] = '(cat=? OR tag=? OR type=?)';
            $bind[] = $cat; $bind[] = $cat; $bind[] = $cat;
        }
    }
    $kw = trim((string)($args['keyword'] ?? ''));
    if ($kw !== '') {
        $where[] = '(title LIKE ? OR summary LIKE ?)';
        $bind[] = '%' . $kw . '%';
        $bind[] = '%' . $kw . '%';
    }
    if (!empty($args['featured'])) {
        if ($type === 'case' || $type === 'product' || $custom) $where[] = 'featured=1';
    }
    // 自定义类型的数据都存在 contents 表里，用 type 列区分
    if ($custom) { $where[] = 'type=?'; $bind[] = $type; }

    // 排序：date 最新 / sort 后台排序 / rand 随机
    $order = strtolower((string)($args['order'] ?? ''));
    if ($order === '') $order = ($type === 'case' || $type === 'product' || $custom) ? 'sort' : 'date';
    $dateCol = ($type === 'product' || $custom) ? 'created_at' : 'date';
    $orderSql = match ($order) {
        'sort'  => 'sort_order ASC, ' . $dateCol . ' DESC',
        'rand'  => 'RAND()',
        'hot'   => 'sort_order ASC, ' . $dateCol . ' DESC',
        default => $dateCol . ' DESC, sort_order ASC',
    };

    $paged = !empty($args['paged']) || ($args['paged'] ?? '') === '1';
    $page = (int)($args['page'] ?? 0);
    if ($page < 1) $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;

    $pdo = db_connect();
    $sqlWhere = implode(' AND ', $where);

    if ($paged) {
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM `' . $table . '` WHERE ' . $sqlWhere);
        $cnt->execute($bind);
        $total = (int)$cnt->fetchColumn();
        $pages = $total > 0 ? (int)ceil($total / $num) : 1;
        if ($page > $pages) $page = $pages;
        $off = ($page - 1) * $num;
        $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE ' . $sqlWhere . ' ORDER BY ' . $orderSql . ' LIMIT ' . $num . ' OFFSET ' . $off);
        $stmt->execute($bind);
        $rows = $stmt->fetchAll();
        $GLOBALS['__wz_meta'] = ['page' => $page, 'pageSize' => $num, 'total' => $total, 'pages' => $pages, 'type' => $type, 'cat' => $cat];
    } else {
        $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE ' . $sqlWhere . ' ORDER BY ' . $orderSql . ' LIMIT ' . $num);
        $stmt->execute($bind);
        $rows = $stmt->fetchAll();
    }

    $out = [];
    foreach ($rows as $i => $r) {
        // 附带「当前栏目」通用字段：共用模板时块内也能取 [list:curcat_name]
        $out[] = wz_content_item($r, $type, $i) + wz_cur_cat_item();
    }
    return $out;
}

/** 把 cases/news/products 行统一成模板可用的字段 */
function wz_content_item(array $r, string $type, int $i = 0): array {
    $body = json_arr($r['body'] ?? '');
    $html = (string)($r['body_html'] ?? '');
    if ($html === '' && $body) {
        $html = '';
        foreach ($body as $p) $html .= '<p>' . nl2br(esc_html_v($p)) . '</p>';
    }
    $points = json_arr($r['points'] ?? '');
    $image = trim((string)($r['image'] ?? ''));
    $cover = trim((string)($r['cover'] ?? ''));
    if ($image !== '' && !preg_match('#^(https?:)?//#', $image) && $image[0] !== '/') {
        $image = wz_asset($image);
    }
    if ($image === '' && $cover === '') $cover = 'cv-1';

    $url = wz_url_article((string)($r['cat'] ?? ''), $r['nid'] ?? 0);
    if ($url === '') {
        // 兼容：没有栏目或编号的老数据仍用模型前缀地址
        $url = $type === 'news' ? wz_url_news((string)$r['id'])
             : ($type === 'case' ? wz_url_case((string)$r['id'])
             : ($type === 'product' ? wz_url_product((string)$r['id'])
             : wz_url_content($type, (string)$r['id'])));
    }
    $date = (string)($r['date'] ?? $r['created_at'] ?? '');
    // 没有独立日期列的模型（产品 / 自定义内容）回退到创建时间，这里统一只取日期部分
    if (strlen($date) > 10) $date = substr($date, 0, 10);

    // 内容自己所属的栏目：标识与链接（对应 [list:catslug] / [list:caturl]）
    $catId = (string)($r['cat'] ?? '');
    $catSlug = cat_slug_of($catId);

    return [
        'id'        => (string)($r['id'] ?? ''),
        'title'     => (string)($r['title'] ?? ''),
        'url'       => $url,
        'image'     => $image,
        'cover'     => $cover,
        'date'      => $date,
        'summary'   => (string)($r['summary'] ?? ''),
        'intro'     => (string)($r['intro'] ?? ''),
        'content'   => $html,
        'cat'       => $catId,
        'catname'   => (string)($r['cat_label'] ?? '') ?: cat_name_of($catId),
        'catslug'   => $catSlug,
        'caturl'    => $catSlug !== '' ? wz_url_category($catSlug) : '',
        'tag'       => (string)($r['tag'] ?? ''),
        'type'      => (string)($r['type'] ?? '') ?: $type,
        'ctype'     => $type,
        'mono'      => (string)($r['mono'] ?? ''),
        'price'     => (string)($r['price'] ?? ''),
        'unit'      => (string)($r['unit'] ?? ''),
        'points'    => $points,
        'tags'      => json_arr($r['tags'] ?? ''),
        'seo_title' => (string)($r['seo_title'] ?? ''),
        'seo_description' => (string)($r['seo_description'] ?? ''),
        'seo_keywords'    => (string)($r['seo_keywords'] ?? ''),
        'featured'  => !empty($r['featured']),
        'i'         => $i + 1,
        'n'         => $i,
    ];
}

/** 详情：{wzcms:detail}…{/wzcms:detail} */
function wz_tag_detail(array $args): array {
    $type = strtolower((string)($args['type'] ?? wz_ctx('type', '')));
    $id = (string)($args['id'] ?? wz_ctx('id', ''));
    if ($id === '') return [];
    if ($type === 'cases') $type = 'case';
    if ($type === 'product') $type = 'product';
    $custom = !in_array($type, ['news', 'case', 'product'], true);
    if ($custom && !wz_content_type_exists($type)) return [];

    if ($custom) {
        $stmt = db_connect()->prepare('SELECT * FROM contents WHERE id=? AND type=? AND published=1');
        $stmt->execute([$id, $type]);
    } else {
        $table = $type === 'news' ? 'news' : ($type === 'case' ? 'cases' : 'products');
        $stmt = db_connect()->prepare('SELECT * FROM `' . $table . '` WHERE id=? AND published=1');
        $stmt->execute([$id]);
    }
    $r = $stmt->fetch();
    return $r ? wz_content_item($r, $type, 0) + wz_cur_cat_item() : [];
}

/** 专题内容：{wzcms:page slug="about"} 或 {wzcms:page cat="page-about"}...{/wzcms:page}
 * 一个专题栏目对应一篇文章；字段 [page:title] [page:content] [page:summary] 等。
 */
function wz_tag_page(array $args): array {
    $slug = trim((string)($args['slug'] ?? ''));
    $cat  = trim((string)($args['cat'] ?? ''));
    $id   = trim((string)($args['id'] ?? ''));
    if ($slug === '' && $cat === '' && $id === '') return [];
    $where = []; $bind = [];
    if ($slug !== '') { $where[] = 'slug=?'; $bind[] = $slug; }
    if ($cat !== '')  { $where[] = 'cat=?';  $bind[] = $cat; }
    if ($id !== '')   { $where[] = 'id=?';   $bind[] = $id; }
    $stmt = db_connect()->prepare('SELECT * FROM pages WHERE visible=1 AND ' . implode(' AND ', $where) . ' ORDER BY sort_order ASC LIMIT 1');
    $stmt->execute($bind);
    $r = $stmt->fetch();
    if (!$r) return [];
    return [
        'id' => $r['id'], 'cat' => $r['cat'], 'slug' => $r['slug'], 'title' => $r['title'],
        'subtitle' => (string)($r['subtitle'] ?? ''),
        'summary' => $r['summary'], 'content' => $r['content'] ?? '', 'image' => $r['image'],
        'date' => (string)($r['date'] ?? ''),
        'seoTitle' => $r['seo_title'], 'seoDescription' => $r['seo_description'], 'keywords' => $r['keywords'],
    ] + wz_cur_cat_item();
}

/** 相关推荐：{wzcms:related num=3} */
function wz_tag_related(array $args): array {
    $cur = wz_top();
    if (!$cur) return [];
    $type = (string)($cur['ctype'] ?? 'news');
    $num = min(20, max(1, (int)($args['num'] ?? 3)));
    $cat = (string)($cur['cat'] ?? '');
    $id = (string)($cur['id'] ?? '');

    $custom = !in_array($type, ['news', 'case', 'product'], true);
    $table = $custom ? 'contents' : ($type === 'news' ? 'news' : ($type === 'case' ? 'cases' : 'products'));
    $dateCol = ($type === 'product' || $custom) ? 'created_at' : 'date';

    $where = ['published=1', 'id<>?'];
    $bind = [$id];
    if ($custom) { $where[] = 'type=?'; $bind[] = $type; }
    if ($cat !== '' && ($type === 'news' || $custom || $type === 'product')) { $where[] = 'cat=?'; $bind[] = $cat; }

    $stmt = db_connect()->prepare('SELECT * FROM `' . $table . '` WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $dateCol . ' DESC LIMIT ' . $num);
    $stmt->execute($bind);
    $rows = $stmt->fetchAll();

    // 同栏目不够 num 条时，用其他栏目补齐，避免详情页「相关」留空位
    if (count($rows) < $num && $cat !== '' && ($type === 'news' || $custom || $type === 'product')) {
        $skip = array_merge([$id], array_map(static fn($r) => (string)$r['id'], $rows));
        $ph = implode(',', array_fill(0, count($skip), '?'));
        $extra = $custom ? ' AND type=?' : '';
        $stmt2 = db_connect()->prepare('SELECT * FROM `' . $table . '` WHERE published=1 AND id NOT IN (' . $ph . ')' . $extra . ' ORDER BY ' . $dateCol . ' DESC LIMIT ' . ($num - count($rows)));
        $stmt2->execute($custom ? array_merge($skip, [$type]) : $skip);
        $rows = array_merge($rows, $stmt2->fetchAll());
    }

    $out = [];
    foreach ($rows as $i => $r) $out[] = wz_content_item($r, $type, $i) + wz_cur_cat_item();
    return $out;
}

/* ==================================================================
 *  导航 / 栏目 / 友链 / 区块 / 单页
 * ================================================================== */

function wz_tag_navs(array $args = []): array {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $pdo = db_connect();
            $rows = $pdo->query("SELECT n.*, c.slug AS cat_slug, c.template AS cat_template FROM navs n LEFT JOIN categories c ON c.id=n.cat_id WHERE n.visible=1 AND (n.parent_id IS NULL OR n.parent_id='') ORDER BY n.sort_order ASC, n.id ASC")->fetchAll();
            $childCount = [];
            $childUrls = [];
            foreach ($pdo->query("SELECT n.parent_id, n.url, n.cat_id, n.model, c.slug AS cat_slug, c.template AS cat_template FROM navs n LEFT JOIN categories c ON c.id=n.cat_id WHERE n.visible=1 AND n.parent_id<>'' ORDER BY n.sort_order ASC, n.id ASC")->fetchAll() as $cr) {
                $pid = (string)$cr['parent_id'];
                $childCount[$pid] = ($childCount[$pid] ?? 0) + 1;
                $childUrls[$pid][] = wz_nav_link($cr);
            }
            foreach ($rows as $i => $r) {
                $act = wz_nav_active_row($r);
                // 子菜单命中时父项也高亮（仅限不同页面的子项；
                // news.html?cat=xxx 这种同页筛选仍让位给子项，避免父子同时点亮）
                if ($act === '' && !empty($childUrls[(string)$r['id']])) {
                    $parentPath = basename((string)(parse_url(wz_nav_link($r), PHP_URL_PATH) ?? ''));
                    foreach ($childUrls[(string)$r['id']] as $cu) {
                        if (basename((string)(parse_url($cu, PHP_URL_PATH) ?? '')) === $parentPath) continue;
                        if (wz_nav_active($cu) !== '') { $act = ' is-active'; break; }
                    }
                }
                $cache[] = [
                    'id'       => (string)$r['id'],
                    'name'     => (string)$r['name'],
                    'url'      => wz_nav_link($r),
                    'target'   => ($r['target'] ?? '') === '_blank' ? '_blank' : '_self',
                    'active'   => $act,
                    'active_class' => trim($act),
                    'children' => $childCount[(string)$r['id']] ?? 0,
                    'i'        => $i + 1,
                    'n'        => $i,
                ];
            }
        } catch (Throwable $e) { $cache = []; }
    }
    // 排除指定项：exclude 按导航名称，excludeid 按导航 ID（逗号分隔多个）
    $exNames = [];
    $exIds = [];
    foreach (preg_split('/[,，]/', (string)($args['exclude'] ?? '')) as $x) {
        $x = trim($x);
        if ($x !== '') $exNames[] = $x;
    }
    foreach (preg_split('/[,，]/', (string)($args['excludeid'] ?? '')) as $x) {
        $x = trim($x);
        if ($x !== '') $exIds[] = $x;
    }
    if (!$exNames && !$exIds) return $cache;
    $out = [];
    foreach ($cache as $item) {
        if ($exIds && in_array($item['id'], $exIds, true)) continue;
        if ($exNames && in_array($item['name'], $exNames, true)) continue;
        $out[] = $item;
    }
    return $out;
}

/**
 * 导航项的真实前台地址：
 * - 绑定了内容栏目的导航 → /{栏目标识}/
 * - 专题模型 → 栏目模板页（如 /about.html）
 * - 纯链接 → 后台填的地址
 */
function wz_nav_link(array $r): string {
    $model = (string)($r['model'] ?? '');
    $catId = (string)($r['cat_id'] ?? '');
    $slug  = trim((string)($r['cat_slug'] ?? ''));
    if ($catId !== '' && $slug !== '' && $model !== 'link') {
        if ($model === 'page') {
            $tpl = (string)($r['cat_template'] ?? '');
            return $tpl !== '' ? wz_base() . '/' . rawurlencode($tpl) : wz_url_category($slug);
        }
        return wz_url_category($slug);
    }
    return wz_nav_url((string)($r['url'] ?? ''));
}

/** 导航高亮：绑定栏目的按当前栏目标识比对，纯链接按地址比对 */
function wz_nav_active_row(array $r): string {
    $model = (string)($r['model'] ?? '');
    $slug  = strtolower(trim((string)($r['cat_slug'] ?? '')));
    $curSlug = strtolower((string)wz_ctx('cat_slug', ''));
    if ($slug !== '' && $model !== 'link') {
        if ($curSlug !== '') return $curSlug === $slug ? ' is-active' : '';
        if ($model === 'page') return wz_nav_active((string)($r['cat_template'] ?? ''));
    }
    return wz_nav_active((string)($r['url'] ?? ''));
}

/** 后台填的导航地址多为相对路径，统一补成根路径，避免详情页里相对跳转失效 */
function wz_nav_url(string $url): string {
    $url = trim($url);
    if ($url === '') return wz_base() . '/index.html';
    if (preg_match('~^(https?:)?//|^mailto:|^tel:|^#~i', $url)) return $url;
    if ($url[0] === '/') return wz_base() . $url;
    return wz_base() . '/' . $url;
}

function wz_nav_active(string $url): string {
    $cur = strtolower((string)wz_ctx('page', ''));
    $curCat = strtolower((string)wz_ctx('cat', ''));

    $parts = parse_url($url) ?: [];
    $path = ltrim(strtolower((string)($parts['path'] ?? '')), '/');
    parse_str((string)($parts['query'] ?? ''), $q);
    $cat = strtolower((string)($q['cat'] ?? ''));

    if ($path === '' || $path === 'index.html') return $cur === 'index' ? ' is-active' : '';

    // 新地址：/{栏目标识}/ 或 /{栏目标识}/{文章编号}
    $segs = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
    if ($segs && !str_contains($segs[0], '.')) {
        $curSlug = strtolower((string)wz_ctx('cat_slug', ''));
        if ($curSlug !== '' && strtolower($segs[0]) === $curSlug) return ' is-active';
        return '';
    }

    // 栏目专属列表页（/list/{栏目ID}.html）：只按栏目匹配，不再看页面文件名
    if ($cur === 'list') {
        return ($cat !== '' && $curCat === $cat) ? ' is-active' : '';
    }

    $name = pathinfo(basename($path), PATHINFO_FILENAME);
    // 栏目专属列表页的导航项：在对应栏目下高亮（无论当前是哪个列表模板）
    if ($name === 'list') {
        return ($cat !== '' && $curCat === $cat) ? ' is-active' : '';
    }
    if ($cur === '' || $name === '' || !str_starts_with($cur, $name)) return '';

    // 带栏目的导航项（news.html?cat=hangye）只在对应栏目下高亮；
    // 不带栏目的列表页，在筛选状态下让位给子栏目
    if ($cat !== '') return $curCat === $cat ? ' is-active' : '';
    if ($curCat !== '' && $name === 'news') return '';
    return ' is-active';
}

function wz_tag_subnavs(array $args = []): array {
    $parent = wz_top();
    $pid = (string)($parent['id'] ?? '');
    if ($pid === '') return [];
    $stmt = db_connect()->prepare("SELECT n.*, c.slug AS cat_slug, c.template AS cat_template FROM navs n LEFT JOIN categories c ON c.id=n.cat_id WHERE n.visible=1 AND n.parent_id=? ORDER BY n.sort_order ASC, n.id ASC");
    $stmt->execute([$pid]);
    $out = [];
    foreach ($stmt->fetchAll() as $i => $r) {
        $act = wz_nav_active_row($r);
        $out[] = [
            'id' => (string)$r['id'], 'name' => (string)$r['name'], 'url' => wz_nav_link($r),
            'target' => ($r['target'] ?? '') === '_blank' ? '_blank' : '_self',
            'active' => $act, 'active_class' => trim($act), 'i' => $i + 1, 'n' => $i,
        ];
    }
    return $out;
}

function wz_tag_cats(array $args = []): array {
    $type = (string)($args['type'] ?? 'news');
    // type="all"：列出全部可见栏目（不限内容模型），统计按各栏目自己的模型来算
    $allTypes = ($type === 'all' || $type === '');
    $pdo = db_connect();
    try {
        if ($allTypes) {
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE visible=1 ORDER BY sort_order ASC');
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE visible=1 AND type=? ORDER BY sort_order ASC');
            $stmt->execute([$type]);
        }
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) { return []; }

    // 层级：取所有栏目建 id=>行 映射，用于计算 level 与面包屑 path
    $allRows = $pdo->query('SELECT id,name,parent_id FROM categories')->fetchAll();
    $byId = [];
    foreach ($allRows as $x) $byId[(string)$x['id']] = $x;

    $cur = (string)wz_ctx('cat', '');
    $out = [];
    foreach ($rows as $i => $r) {
        // 每个栏目按自己的内容模型统计条数
        $rowType = strtolower((string)($r['type'] ?? $type));
        $rowIsCustom = !in_array($rowType, ['news', 'case', 'product', 'page'], true) && wz_content_type_exists($rowType);
        $cntTable = $rowType === 'news' ? 'news' : ($rowType === 'case' ? 'cases' : ($rowType === 'product' ? 'products' : ($rowType === 'page' ? 'pages' : ($rowIsCustom ? 'contents' : 'news'))));
        $cntSql = $rowIsCustom
            ? 'SELECT COUNT(*) FROM contents WHERE published=1 AND cat=? AND type=?'
            : 'SELECT COUNT(*) FROM `' . $cntTable . '` WHERE cat=?' . ($rowType === 'page' ? '' : ' AND published=1');
        $cnt = 0;
        try {
            $c = $pdo->prepare($cntSql);
            if ($rowIsCustom) $c->execute([$r['id'], $rowType]);
            else $c->execute([$r['id']]);
            $cnt = (int)$c->fetchColumn();
        } catch (Throwable $e) {}
        // 层级深度与面包屑（防环形：最多 8 层）
        $level = 0; $path = []; $pid = (string)($r['parent_id'] ?? '');
        while ($pid !== '' && isset($byId[$pid]) && $level < 8) {
            array_unshift($path, (string)$byId[$pid]['name']);
            $pid = (string)($byId[$pid]['parent_id'] ?? '');
            $level++;
        }
        $catIdStr = (string)$r['id'];
        $listTpl = (string)($r['list_template'] ?? '');
        $catSlug = (string)($r['slug'] ?? '');
        // 新地址规则：栏目统一走 /{栏目标识}/；
        // 专题栏目没有列表页，指向它的模板页（如 /about.html）。
        if ($rowType === 'page') {
            $pageTpl = (string)($r['template'] ?? '');
            $url = $pageTpl !== '' ? wz_base() . '/' . rawurlencode($pageTpl) : wz_url_category($catSlug);
        } elseif ($catSlug !== '') {
            $url = wz_url_category($catSlug);
        } else {
            $url = wz_base() . '/list/' . rawurlencode($catIdStr) . '.html';
        }
        $out[] = [
            'id' => (string)$r['id'], 'name' => (string)$r['name'], 'slug' => (string)($r['slug'] ?? ''),
            'url' => $url,
            'parentId' => (string)($r['parent_id'] ?? ''), 'level' => $level,
            'path' => implode(' / ', $path),
            'template' => (string)($r['template'] ?? ''),
            'listTemplate' => $listTpl,
            'detailTemplate' => (string)($r['detail_template'] ?? ''),
            'desc' => (string)($r['description'] ?? ''), 'count' => $cnt,
            // 栏目独立 SEO：没配时 cat_seo_* 为空，seo_title/seo_description 回退名称与简介
            'seo_title' => (string)($r['seo_title'] ?? ''),
            'seo_description' => (string)($r['seo_description'] ?? ''),
            'seo_keywords' => (string)($r['seo_keywords'] ?? ''),
            'active' => $cur === (string)$r['id'] ? ' is-active' : '',
            'active_class' => $cur === (string)$r['id'] ? 'is-active' : '',
            'i' => $i + 1, 'n' => $i,
        ];
    }
    return $out;
}

function wz_tag_links(array $args = []): array {
    try {
        $rows = db_connect()->query('SELECT * FROM friend_links WHERE visible=1 ORDER BY sort_order ASC, name ASC')->fetchAll();
    } catch (Throwable $e) { return []; }
    $out = [];
    foreach ($rows as $i => $r) {
        $out[] = [
            'id' => (string)$r['id'], 'name' => (string)$r['name'], 'url' => (string)$r['url'],
            'desc' => (string)($r['descr'] ?? ''), 'logo' => (string)($r['logo'] ?? ''),
            'i' => $i + 1, 'n' => $i,
        ];
    }
    return $out;
}

/** 当前生效的模板包名（区块按模板包隔离）；未启用模板包时为空 */

/** 遍历当前条目的数组字段：{wzcms:each field="tags"}…{/wzcms:each} */
function wz_tag_each(array $args = []): array {
    $field = (string)($args['field'] ?? $args['name'] ?? '');
    $top = wz_top();
    $list = $field !== '' ? ($top[$field] ?? []) : $top;
    if (!is_array($list)) return [];

    $out = [];
    foreach ($list as $i => $v) {
        $row = is_array($v) ? $v : ['value' => $v];
        $row['i'] = $i + 1;
        $row['n'] = $i;
        $row['no'] = sprintf('%02d', $i + 1);
        $out[] = $row;
    }
    return $out;
}

/* ==================================================================
 *  字段输出：[list:title len=20]
 * ================================================================== */

function wz_item(string $field, array $args = []): string {
    $field = strtolower($field);
    // 当前栏目通用字段：与所在条目无关，任何位置都能取
    if (strpos($field, 'curcat:') === 0) return wz_cur_cat_value(substr($field, 7), $args);
    $item = wz_top();
    if (!$item) return '';

    // 字段名大小写不敏感：后台 JSON 里是 ctaLink / dayText，模板写 [item:ctaLink] 或 [item:ctalink] 都行
    if (!array_key_exists($field, $item)) {
        foreach ($item as $k => $v) {
            if (strtolower((string)$k) === $field) { $field = $k; break; }
        }
    }

    if ($field === 'i') return (string)($item['i'] ?? 1);
    if ($field === 'n') return (string)($item['n'] ?? 0);
    if ($field === 'no') return (string)($item['no'] ?? sprintf('%02d', (int)($item['i'] ?? 1)));

    $val = $item[$field] ?? '';

    if (is_array($val)) {
        $val = implode('、', array_map('strval', $val));
    }
    $val = (string)$val;

    // 截断：len=20
    if (isset($args['len']) && (int)$args['len'] > 0) {
        $len = (int)$args['len'];
        if (mb_strlen($val) > $len) $val = mb_substr($val, 0, $len) . '…';
    }
    if (isset($args['default']) && $val === '') $val = (string)$args['default'];

    // 富文本 / 已生成的 HTML 原样输出，其余转义
    if (in_array(strtolower((string)$field), ['content', 'bodyhtml', 'desc_html', 'icon_svg'], true)) {
        return $val;
    }

    return esc_html_v($val);
}

/* ==================================================================
 *  条件：{wzcms:if company} / {wzcms:if cat=='news'} / {wzcms:if !image}
 * ================================================================== */

function wz_cond(string $expr): bool {
    $expr = trim($expr);
    if ($expr === '') return false;
    // 整体被括号包住时先剥掉外层括号：('[nav:name]' != '首页') → '[nav:name]' != '首页'
    if (strlen($expr) > 1 && $expr[0] === '(' && substr($expr, -1) === ')') {
        $inner = trim(substr($expr, 1, -1));
        if (substr_count($inner, '(') === 0 && substr_count($inner, ')') === 0) $expr = $inner;
    }
    // 左边可以是上下文键（cat / type …）、item.xxx，也可以是字段标签 [nav:name]
    // 左边允许带引号：'[nav:name]' != '首页'
    if (preg_match('/^([\'"]?)([a-zA-Z_][\w.]*|\[[a-zA-Z_]+:[a-zA-Z_][\w]*\])\1\s*(==|!=)\s*(.+)$/', $expr, $m)) {
        $left = wz_cond_value($m[2]);
        $right = trim(trim($m[4]), "\"'");
        return $m[3] === '==' ? $left === $right : $left !== $right;
    }
    $neg = false;
    if (str_starts_with($expr, '!')) { $neg = true; $expr = trim(substr($expr, 1)); }
    $v = wz_cond_value($expr);
    return $neg ? ($v === '' || $v === '0') : !($v === '' || $v === '0');
}

/**
 * 条件里的取值：
 *  - [nav:name] / [list:catname] 这种字段标签 → 取当前条目的原始值
 *  - item.xxx / cat / type 等 → 走上下文
 *  - 其余 → 当站点设置项
 */
function wz_cond_value(string $path): string {
    $path = trim($path);
    // 字段标签可能被引号包着：'[nav:name]'
    if (strlen($path) > 1 && $path[0] === "'" && substr($path, -1) === "'") {
        $path = trim(substr($path, 1, -1));
    }
    if (preg_match('/^\[([a-zA-Z_]+):([a-zA-Z_][a-zA-Z0-9_]*)\]$/', $path, $fm)) {
        $item = wz_top();
        $k = $fm[2];
        if (isset($item[$k])) {
            $v = $item[$k];
            return is_array($v) ? implode('、', array_map('strval', $v)) : (string)$v;
        }
        return '';
    }
    return wz_ctx_get($path);
}

/** 取值：item.xxx 取栈顶；page/type/cat/id 取上下文；curcat.xxx 取当前栏目；其余当设置项 */
function wz_ctx_get(string $path): string {
    $path = trim($path);
    if (str_starts_with($path, 'item.')) {
        $item = wz_top();
        $k = substr($path, 5);
        $v = $item[$k] ?? '';
        return is_array($v) ? implode('、', array_map('strval', $v)) : (string)$v;
    }
    // 当前栏目的字段：{wzcms:if curcat.custom_desc} 这类条件判断
    if (str_starts_with($path, 'curcat.')) {
        $k = strtolower(substr($path, 7));
        $cur = wz_cur_cat_ctx();
        return (string)($cur[$k] ?? '');
    }
    $ctx = wz_ctx();
    if (array_key_exists($path, $ctx)) return (string)$ctx[$path];

    $map = [
        'company' => wz_setting('company'), 'phone' => wz_setting('phone'),
        'email' => wz_setting('email'), 'logo' => wz_setting('logo'),
        'address' => wz_setting('address'), 'sitename' => wz_setting('site_name'),
    ];
    if (isset($map[$path])) return $map[$path];
    return wz_setting($path);
}

/* ==================================================================
 *  分页：{wzcms:pager}
 * ================================================================== */

function wz_pager(array $args = []): string {
    $m = $GLOBALS['__wz_meta'];
    if (!$m || (int)$m['pages'] <= 1) return '';

    $page = (int)$m['page'];
    $pages = (int)$m['pages'];
    $cat = (string)($m['cat'] ?? '');
    $base = (string)wz_ctx('list_url', '');
    if ($base === '') $base = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?');

    // 栏目专属列表页地址里已经带了栏目，无需再拼 ?cat=
    $isCatList = str_contains($base, '/list/');
    $link = function (int $p) use ($base, $cat, $isCatList) {
        $qs = [];
        if ($p > 1) $qs['page'] = $p;
        if (!$isCatList && $cat !== '' && $cat !== 'all') $qs['cat'] = $cat;
        return $base . ($qs ? '?' . http_build_query($qs) : '');
    };

    // 页码窗口：当前页前后各 2 页
    $start = max(1, $page - 2);
    $end = min($pages, $start + 4);
    $start = max(1, $end - 4);

    // 复用前台已有的 .pager 样式，模板不需要额外 CSS
    $html = '<nav class="pager" aria-label="分页">';
    $html .= $page > 1
        ? '<a class="pager-btn" href="' . esc_html_v($link($page - 1)) . '" rel="prev">上一页</a>'
        : '<span class="pager-btn is-disabled">上一页</span>';
    $html .= '<span class="pager-nums">';
    if ($start > 1) {
        $html .= '<a class="pager-num" href="' . esc_html_v($link(1)) . '">1</a>';
        if ($start > 2) $html .= '<span class="pager-gap">…</span>';
    }
    for ($p = $start; $p <= $end; $p++) {
        $html .= $p === $page
            ? '<span class="pager-num is-active" aria-current="page">' . $p . '</span>'
            : '<a class="pager-num" href="' . esc_html_v($link($p)) . '">' . $p . '</a>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) $html .= '<span class="pager-gap">…</span>';
        $html .= '<a class="pager-num" href="' . esc_html_v($link($pages)) . '">' . $pages . '</a>';
    }
    $html .= '</span>';
    $html .= $page < $pages
        ? '<a class="pager-btn" href="' . esc_html_v($link($page + 1)) . '" rel="next">下一页</a>'
        : '<span class="pager-btn is-disabled">下一页</span>';
    $html .= '<span class="pager-info">共 ' . (int)$m['total'] . ' 条 · 第 ' . $page . '/' . $pages . ' 页</span>';
    $html .= '</nav>';
    return $html;
}

/* ==================================================================
 *  询盘表单：{wzcms:form}
 * ================================================================== */

/**
 * 自定义表单：{wzcms:form id="form-xxx"}
 * 后台「询盘管理 → 自定义表单」里搭好字段，前台直接输出并收集到询盘。
 */
function wz_custom_form(string $id, array $args = []): string {
    $row = [];
    try {
        $st = db_connect()->prepare('SELECT * FROM custom_forms WHERE id=? AND visible=1');
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
    } catch (Throwable $e) { $row = []; }
    if (!$row) return '';

    $fields = [];
    $i = 0;
    foreach (json_arr($row['fields'] ?? '') as $f) {
        if (!is_array($f)) continue;
        $fields[] = [
            'key'         => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($f['key'] ?? '')) ?: ('f' . ($i + 1)),
            'label'       => (string)($f['label'] ?? ''),
            'type'        => in_array($f['type'] ?? '', ['text','textarea','tel','email','number','select','radio','checkbox','date'], true) ? (string)$f['type'] : 'text',
            'required'    => !empty($f['required']),
            'placeholder' => (string)($f['placeholder'] ?? ''),
            'options'     => array_slice((array)($f['options'] ?? []), 0, 20),
        ];
        $i++;
    }
    if (!$fields) return '';

    $btn = esc_html_v((string)($args['btn'] ?? '提交'));
    $notice = esc_html_v((string)($row['notice'] ?? ''));

    $html = '<form class="wz-form wz-form--custom" data-wz-cform="' . esc_html_v((string)$row['id']) . '" novalidate>';
    $html .= '<div class="wz-form-row">';
    foreach ($fields as $f) {
        $key = esc_html_v($f['key']);
        $label = esc_html_v($f['label']);
        $ph = esc_html_v($f['placeholder']);
        $req = $f['required'] ? ' required' : '';
        $inp = '';
        switch ($f['type']) {
            case 'textarea':
                $inp = '<textarea name="' . $key . '" rows="4" maxlength="1000" placeholder="' . $ph . '"' . $req . '></textarea>';
                break;
            case 'select':
                $inp = '<select name="' . $key . '"' . $req . '>';
                foreach ($f['options'] as $o) {
                    $inp .= '<option value="' . esc_html_v((string)$o) . '">' . esc_html_v((string)$o) . '</option>';
                }
                $inp .= '</select>';
                break;
            case 'radio':
                $inp = '<span class="wz-form-opts">';
                foreach ($f['options'] as $o) {
                    $inp .= '<label><input type="radio" name="' . $key . '" value="' . esc_html_v((string)$o) . '"> ' . esc_html_v((string)$o) . '</label>';
                }
                $inp .= '</span>';
                break;
            case 'checkbox':
                $inp = '<span class="wz-form-opts">';
                foreach ($f['options'] as $o) {
                    $inp .= '<label><input type="checkbox" name="' . $key . '[]" value="' . esc_html_v((string)$o) . '"> ' . esc_html_v((string)$o) . '</label>';
                }
                $inp .= '</span>';
                break;
            default:
                $t = in_array($f['type'], ['text','tel','email','number','date'], true) ? $f['type'] : 'text';
                $inp = '<input type="' . $t . '" name="' . $key . '" maxlength="200" placeholder="' . $ph . '"' . $req . '>';
        }
        $html .= '<label>' . $label . $inp . '</label>';
    }
    $html .= '</div>';
    $html .= '<button type="submit" class="wz-form-submit">' . $btn . '</button>';
    if ($notice !== '') {
        $html .= '<p class="wz-form-tip" data-wz-tip>' . $notice . '</p>';
    }
    $html .= '</form>';

    // 提交脚本：与内置询盘表单同样的交互，提交到 /api/forms/{id}/submit
    $html .= <<<HTML
<script>
(function () {
  var forms = document.querySelectorAll('form[data-wz-cform]');
  Array.prototype.forEach.call(forms, function (form) {
    if (form.dataset.bound) return;
    form.dataset.bound = '1';
    var tip = form.querySelector('[data-wz-tip]');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form), payload = {};
      fd.forEach(function (v, k) {
        var s = String(v).trim();
        if (k.slice(-2) === '[]') { var bk = k.slice(0, -2); (payload[bk] = payload[bk] || []); payload[bk].push(s); }
        else payload[k] = s;
      });
      var btn = form.querySelector('button[type=submit]');
      btn.disabled = true;
      if (tip) tip.textContent = '正在提交…';
      fetch('/api/forms/' + encodeURIComponent(form.dataset.wzCform) + '/submit', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ data: payload })
      }).then(function (r) { return r.json(); }).then(function (j) {
        if (j.ok) { form.reset(); if (tip) tip.textContent = '提交成功，我们会尽快联系您。'; }
        else { if (tip) tip.textContent = j.error || '提交失败，请稍后再试'; btn.disabled = false; }
      }).catch(function () { if (tip) tip.textContent = '网络异常，请稍后再试'; btn.disabled = false; });
    });
  });
})();
</script>
HTML;
    return $html;
}

function wz_inquiry_form(array $args = []): string {
  // 带 id 时输出后台自定义表单
  $fid = trim((string)($args['id'] ?? ''));
  if ($fid !== '') {
      $custom = wz_custom_form($fid, $args);
      if ($custom !== '') return $custom;
  }
  $btn = esc_html_v((string)($args['btn'] ?? '免费获取方案'));
    return <<<HTML
<form class="wz-form" data-wz-form novalidate>
  <div class="wz-form-row">
    <label>您的称呼<input type="text" name="name" maxlength="40" placeholder="怎么称呼您" required></label>
    <label>手机号<input type="tel" name="phone" maxlength="20" placeholder="方便回电的手机号" required></label>
  </div>
  <div class="wz-form-row">
    <label>咨询类型
      <select name="type">
        <option value="网站建设">网站建设</option>
        <option value="电商系统">电商系统</option>
        <option value="代运营服务">代运营服务</option>
        <option value="AI 落地">AI 落地</option>
        <option value="其他需求">其他需求</option>
      </select>
    </label>
    <label>预算范围
      <select name="budget">
        <option value="未确定">未确定</option>
        <option value="1 万以内">1 万以内</option>
        <option value="1-3 万">1-3 万</option>
        <option value="3-10 万">3-10 万</option>
        <option value="10 万以上">10 万以上</option>
      </select>
    </label>
  </div>
  <label class="wz-form-block">需求说明<textarea name="message" rows="4" maxlength="800" placeholder="简单说下您的行业、想解决的问题和期望上线时间"></textarea></label>
  <button type="submit" class="wz-form-submit">{$btn}</button>
  <p class="wz-form-tip" data-wz-tip>提交后我们会在 1 个工作日内联系您，信息仅用于本次沟通。</p>
</form>
<script>
(function () {
  var forms = document.querySelectorAll('form[data-wz-form]');
  Array.prototype.forEach.call(forms, function (form) {
    if (form.dataset.bound) return;
    form.dataset.bound = '1';
    var tip = form.querySelector('[data-wz-tip]');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = new FormData(form), payload = {};
      d.forEach(function (v, k) { payload[k] = String(v).trim(); });
      if (!payload.name) { tip.textContent = '请填写您的称呼'; return; }
      if (!/^1[3-9]\\d{9}$/.test((payload.phone || '').replace(/[\\s-]/g, ''))) { tip.textContent = '请填写正确的手机号'; return; }
      var btn = form.querySelector('button[type=submit]');
      btn.disabled = true; tip.textContent = '正在提交…';
      fetch('/api/inquiries', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function (r) { return r.json(); }).then(function (j) {
        if (j.ok) { form.reset(); tip.textContent = '提交成功，我们会尽快联系您。'; }
        else { tip.textContent = j.error || '提交失败，请稍后再试'; btn.disabled = false; }
      }).catch(function () { tip.textContent = '网络异常，请稍后再试'; btn.disabled = false; });
    });
  });
})();
</script>
HTML;
}

/**
 * 列表页自动取标题：先看栏目，再看导航项，都没有就用页面文件名。
 * 这样模板里不用为每个页面单独写 SEO 标题，后台改导航名就同步生效。
 */
function wz_page_title(string $pageFile, string $cat = ''): string {
    $pdo = db_connect();
    if ($cat !== '' && $cat !== 'all') {
        try {
            $st = $pdo->prepare('SELECT name FROM categories WHERE id=? LIMIT 1');
            $st->execute([$cat]);
            $n = (string)$st->fetchColumn();
            if ($n !== '') return $n;
        } catch (Throwable $e) {}
    }
    try {
        $st = $pdo->prepare('SELECT name FROM navs WHERE visible=1 AND url LIKE ? ORDER BY sort_order ASC LIMIT 1');
        $st->execute(['%' . $pageFile]);
        $n = (string)$st->fetchColumn();
        if ($n !== '') return $n;
    } catch (Throwable $e) {}
    return '';
}

/** 面包屑 */

function wz_breadcrumb(): string {
    $parts = [['首页', wz_base() . '/index.html']];
    $type = (string)wz_ctx('type', '');
    $title = (string)wz_ctx('title', '');
    if ($type === 'news') $parts[] = ['新闻资讯', wz_base() . '/news.html'];
    elseif ($type === 'case') $parts[] = ['客户案例', wz_base() . '/cases.html'];
    if ($title !== '') $parts[] = [$title, ''];
    elseif (wz_ctx('page', '') !== '') $parts[] = [(string)wz_ctx('page_name', ''), ''];

    $html = '<nav class="wz-crumb" aria-label="面包屑">';
    $last = count($parts) - 1;
    foreach ($parts as $i => $p) {
        if ($i > 0) $html .= '<span class="wz-crumb-sep">/</span>';
        $html .= ($i === $last || $p[1] === '')
            ? '<span>' . esc_html_v($p[0]) . '</span>'
            : '<a href="' . esc_html_v($p[1]) . '">' . esc_html_v($p[0]) . '</a>';
    }
    return $html . '</nav>';
}
