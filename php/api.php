<?php
/**
 * 微站官网 · PHP API 入口（替代原 Node server.js 的全部 /api 路由）
 * 前端零改动：路径与返回格式 {ok,data} 与原版完全一致。
 *
 * Nginx 需把 /api/* 重写到本文件；Apache 用同目录 .htaccess；
 * 本地验证用：php -S 127.0.0.1:3000 router.php
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/mailer.php';
require_once __DIR__ . '/lib/tags.php';   // 模板包区块同步等 wz_* 函数

/* ------------------------------ 响应工具 ------------------------------ */
function send_json(int $status, array $payload): void {
    http_response_code($status);
    security_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function ok(array $data = null, array $extra = []): void {
    send_json(200, array_merge(['ok' => true, 'data' => $data], $extra));
}
function fail(int $status, string $message): void {
    send_json($status, ['ok' => false, 'error' => $message]);
}
function read_json_body(int $limit = BODY_LIMIT): array {
    static $parsed = null;
    if ($parsed !== null) return $parsed;
    // 限制请求体大小，避免超大 JSON 拖垮进程
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) fail(413, '请求内容过大');
    $raw = file_get_contents('php://input', false, null, 0, $limit + 1);
    if ($raw !== false && strlen($raw) > $limit) fail(413, '请求内容过大');
    if ($raw === '' || $raw === false) return $parsed = [];
    $d = json_decode($raw, true);
    if (!is_array($d)) fail(400, '请求格式错误');
    return $parsed = $d;
}

/* ------------------------------ 请求上下文 ------------------------------ */
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// 兼容重写后带 /api 前缀或 index.php/api 形式
$path = preg_replace('#^/index\.php#', '', $path);
if (strpos($path, '/api/') === 0) $path = substr($path, 4); // 去掉 /api -> /xxx
$path = '/' . trim($path, '/');

$token = $_COOKIE['wz_sid'] ?? null;
$session = null;
if ($token) $session = get_session($token);

// 真实客户端 IP：只信任可信代理追加的 X-Forwarded-For（详见 client_ip()）
$clientIp = client_ip();

/* ------------------------------ 数据读取辅助 ------------------------------ */
$pdo = db_connect();

function setting_all(): array {
    global $pdo;
    $row = $pdo->query('SELECT * FROM settings WHERE id=1')->fetch();
    if (!$row) return [];
    $row['mail'] = $row['mail'] ? json_decode($row['mail'], true) : null;
    return $row;
}

/* ------------------------------ 行 <-> API 映射 ------------------------------ */
function case_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'title' => $r['title'], 'mono' => $r['mono'],
        'nid' => (int)($r['nid'] ?? 0),
        'url' => article_url_of((string)($r['cat'] ?? ''), $r['nid'] ?? 0),
        'cover' => $r['cover'], 'image' => $r['image'], 'tag' => $r['tag'], 'type' => $r['type'],
        'cat' => $r['cat'] ?? '',
        'date' => $r['date'], 'summary' => $r['summary'], 'intro' => $r['intro'],
        'body' => json_arr($r['body']), 'bodyHtml' => $r['body_html'] ?? '',
        'points' => json_arr($r['points']), 'tags' => json_arr($r['tags']),
        'seoTitle' => (string)($r['seo_title'] ?? ''),
        'seoDescription' => (string)($r['seo_description'] ?? ''),
        'seoKeywords' => (string)($r['seo_keywords'] ?? ''),
        'published' => (bool)$r['published'], 'featured' => (bool)$r['featured'],
        'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at']), 'updatedAt' => to_iso($r['updated_at']),
    ];
}
function page_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'cat' => $r['cat'], 'slug' => $r['slug'], 'title' => $r['title'],
        'nid' => (int)($r['nid'] ?? 0),
        'url' => article_url_of((string)$r['cat'], $r['nid'] ?? 0),
        'subtitle' => (string)($r['subtitle'] ?? ''),
        'summary' => $r['summary'], 'content' => $r['content'] ?? '', 'image' => $r['image'],
        'date' => (string)($r['date'] ?? ''),
        'seoTitle' => $r['seo_title'], 'seoDescription' => $r['seo_description'], 'keywords' => $r['keywords'],
        'visible' => (bool)$r['visible'], 'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at'] ?? null), 'updatedAt' => to_iso($r['updated_at'] ?? null),
    ];
}
function normalize_page_content(array $b, array $base = []): array {
    $cat = str_v($b['cat'] ?? ($base['cat'] ?? ''), 60);
    $row = $cat !== '' ? find_row('categories', $cat) : [];
    if (!$row || $row['type'] !== 'page') $cat = '';
    return [
        'cat' => $cat,
        'slug' => strtolower(preg_replace('/[^a-z0-9-]/', '', str_v($b['slug'] ?? ($base['slug'] ?? ''), 60))),
        'title' => str_v($b['title'] ?? '', 200),
        'subtitle' => str_v($b['subtitle'] ?? ($base['subtitle'] ?? ''), 200),
        'summary' => str_v($b['summary'] ?? '', 400),
        'content' => sanitize_rich_html($b['content'] ?? ''),
        'image' => image_url_value($b['image'] ?? ''),
        'date' => is_date_v($b['date'] ?? '') ? $b['date'] : (string)($base['date'] ?? date('Y-m-d')),
        'seoTitle' => str_v($b['seoTitle'] ?? ($b['seo_title'] ?? ''), 300),
        'seoDescription' => str_v($b['seoDescription'] ?? ($b['seo_description'] ?? ''), 600),
        'keywords' => str_v($b['keywords'] ?? '', 300),
        'visible' => ($b['visible'] ?? true) !== false,
    ];
}
function news_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'title' => $r['title'], 'mono' => $r['mono'], 'image' => $r['image'],
        'nid' => (int)($r['nid'] ?? 0),
        'url' => article_url_of((string)$r['cat'], $r['nid'] ?? 0),
        'cat' => $r['cat'], 'catLabel' => $r['cat_label'], 'date' => $r['date'],
        'summary' => $r['summary'], 'intro' => $r['intro'],
        'body' => json_arr($r['body']), 'bodyHtml' => $r['body_html'] ?? '',
        'points' => json_arr($r['points']),
        'seoTitle' => (string)($r['seo_title'] ?? ''),
        'seoDescription' => (string)($r['seo_description'] ?? ''),
        'seoKeywords' => (string)($r['seo_keywords'] ?? ''),
        'published' => (bool)$r['published'], 'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at']), 'updatedAt' => to_iso($r['updated_at']),
    ];
}
function product_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'title' => $r['title'], 'mono' => $r['mono'],
        'nid' => (int)($r['nid'] ?? 0),
        'url' => article_url_of((string)$r['cat'], $r['nid'] ?? 0),
        'cover' => $r['cover'], 'image' => $r['image'],
        'cat' => $r['cat'], 'catLabel' => $r['cat_label'],
        'price' => $r['price'], 'unit' => $r['unit'],
        'summary' => $r['summary'], 'intro' => $r['intro'],
        'body' => json_arr($r['body']), 'bodyHtml' => $r['body_html'] ?? '',
        'points' => json_arr($r['points']),
        'seoTitle' => (string)($r['seo_title'] ?? ''),
        'seoDescription' => (string)($r['seo_description'] ?? ''),
        'seoKeywords' => (string)($r['seo_keywords'] ?? ''),
        'published' => (bool)$r['published'], 'featured' => (bool)$r['featured'],
        'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at']), 'updatedAt' => to_iso($r['updated_at']),
    ];
}
function inquiry_row_to_api(array $r): array {
    $formId = (string)($r['form_id'] ?? '');
    $formName = '内置询盘';
    if ($formId !== '') {
        $f = find_row('custom_forms', $formId);
        $formName = $f ? (string)$f['name'] : $formId;
    }
    $formData = json_arr($r['form_data'] ?? '');
    return [
        'id' => $r['id'], 'name' => $r['name'], 'phone' => $r['phone'],
        'type' => $r['type'], 'budget' => $r['budget'], 'message' => $r['message'],
        'status' => $r['status'], 'source' => $r['source'],
        'formId' => $formId, 'formName' => $formName, 'formData' => $formData,
        'createdAt' => to_iso($r['created_at']),
        'updatedAt' => $r['updated_at'] ? to_iso($r['updated_at']) : null,
    ];
}
function category_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'name' => $r['name'], 'slug' => $r['slug'], 'type' => $r['type'],
        'parentId' => (string)($r['parent_id'] ?? ''), 'template' => (string)($r['template'] ?? ''),
        'listTemplate' => (string)($r['list_template'] ?? ''),
        'detailTemplate' => (string)($r['detail_template'] ?? ''),
        'navId' => (string)($r['nav_id'] ?? ''),
        'cover' => $r['cover'], 'description' => $r['description'],
        'customTitle' => (string)($r['custom_title'] ?? ''),
        'customDesc' => (string)($r['custom_desc'] ?? ''),
        'seoTitle' => (string)($r['seo_title'] ?? ''),
        'seoDescription' => (string)($r['seo_description'] ?? ''),
        'seoKeywords' => (string)($r['seo_keywords'] ?? ''),
        'visible' => (bool)$r['visible'], 'order' => (int)$r['sort_order'],
    ];
}
function link_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'name' => $r['name'], 'url' => $r['url'],
        'desc' => $r['descr'], 'logo' => $r['logo'],
        'visible' => (bool)$r['visible'], 'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at']), 'updatedAt' => to_iso($r['updated_at']),
    ];
}
function nav_row_to_api(array $r): array {
    global $pdo;
    $catId = (string)($r['cat_id'] ?? '');
    // model 以 navs.model 为准；老数据没有该列时按关联关系推断
    $model = (string)($r['model'] ?? '');
    if ($model === '') {
        if (!empty($r['is_module'])) $model = (string)($r['module_id'] ?? '');
        elseif ($catId !== '') {
            $st = $pdo->prepare('SELECT type FROM categories WHERE id=?');
            $st->execute([$catId]);
            $model = (string)$st->fetchColumn();
        }
        if ($model === '') $model = 'link';
    }
    $pageId = '';
    $template = '';
    $slug = '';
    $listTpl = '';
    $detailTpl = '';
    $seoTitle = '';
    $seoDesc = '';
    $seoKeys = '';
    $customTitle = '';
    $customDesc = '';
    $count = 0;
    if ($catId !== '') {
        $st = $pdo->prepare('SELECT * FROM categories WHERE id=?');
        $st->execute([$catId]);
        $c = $st->fetch(PDO::FETCH_ASSOC);
        if ($c) {
            $template  = (string)($c['template'] ?? '');
            $slug      = (string)($c['slug'] ?? '');
            $listTpl   = (string)($c['list_template'] ?? '');
            $detailTpl = (string)($c['detail_template'] ?? '');
            $seoTitle  = (string)($c['seo_title'] ?? '');
            $seoDesc   = (string)($c['seo_description'] ?? '');
            $seoKeys   = (string)($c['seo_keywords'] ?? '');
            $customTitle = (string)($c['custom_title'] ?? '');
            $customDesc  = (string)($c['custom_desc'] ?? '');
            // 栏目下已有内容条数：删导航前要先看这个，有内容不让删
            $count     = category_usage($c);
        }
    }
    if ($model === 'page' && $catId !== '') {
        $st = $pdo->prepare('SELECT id FROM pages WHERE cat=? LIMIT 1');
        $st->execute([$catId]);
        $pageId = (string)$st->fetchColumn();
    }
    return [
        'id' => $r['id'], 'name' => $r['name'], 'url' => $r['url'],
        'target' => $r['target'] ?: '_self', 'parent' => (string)($r['parent_id'] ?? ''),
        'model' => $model, 'catId' => $catId, 'pageId' => $pageId,
        'isModule' => !empty($r['is_module']),
        'moduleId' => (string)($r['module_id'] ?? ''),
        'template' => $template, 'slug' => $slug,
        'listTemplate' => $listTpl, 'detailTemplate' => $detailTpl,
        'seoTitle' => $seoTitle, 'seoDescription' => $seoDesc, 'seoKeywords' => $seoKeys,
        'customTitle' => $customTitle, 'customDesc' => $customDesc,
        'count' => $count,
        'visible' => (bool)$r['visible'], 'order' => (int)$r['sort_order'],
    ];
}
function settings_row_to_api(array $r): array {    return [
        'siteName' => $r['site_name'], 'company' => $r['company'], 'phone' => $r['phone'],
        'phoneDisplay' => $r['phone_display'], 'email' => $r['email'], 'address' => $r['address'],
        'icp' => $r['icp'], 'hours' => $r['hours'], 'wechat' => $r['wechat'], 'logo' => $r['logo'],
        'seoTitle' => $r['seo_title'], 'seoDescription' => $r['seo_description'],
        'keywords' => $r['keywords'] ?? '', 'copyright' => $r['copyright'] ?? '',
        'slogan' => $r['slogan'] ?? '', 'template' => $r['template'] ?? '',
        'wechatQr' => $r['wechat_qr'] ?? '',
        'officialQr' => $r['official_qr'] ?? '',
        'customTags' => custom_tags_from_row($r),
        'mail' => $r['mail'],
    ];
}

/* ------------------------------ 自定义标签 ------------------------------ */

// 自定义标签支持的呈现方式（type）
const CUSTOM_TAG_TYPES = ['text', 'image', 'rich', 'link', 'number'];

// 自定义标签类型的中文名（前后台共用）
function custom_tag_type_label(string $t): string {
    return match ($t) {
        'text'   => '文本',
        'image'  => '图片',
        'rich'   => '富文本',
        'link'   => '链接',
        'number' => '数字',
        default  => '文本',
    };
}

/**
 * 从 settings 行里解析自定义标签数组。
 * 结构：[{key, label, type, value}]；key 是前台 {wzcms:key} 里的名字（小写字母/数字/下划线）。
 */
function custom_tags_from_row(array $r): array {
    $raw = $r['custom_tags'] ?? null;
    if (!$raw) return [];
    $arr = json_arr($raw);
    if (!$arr || !is_array($arr)) return [];
    $out = [];
    foreach ($arr as $i => $t) {
        if (!is_array($t)) continue;
        $key = strtolower((string)($t['key'] ?? ''));
        if ($key === '') continue;
        $type = (string)($t['type'] ?? 'text');
        if (!in_array($type, CUSTOM_TAG_TYPES, true)) $type = 'text';
        $out[] = [
            'key'   => $key,
            'label' => str_v($t['label'] ?? $t['name'] ?? $key, 40),
            'type'  => $type,
            'value' => (string)($t['value'] ?? ''),
        ];
    }
    return $out;
}

/**
 * 校验并规整后台提交的自定义标签数组，返回可落库的 JSON 或抛错。
 */
function normalize_custom_tags(mixed $in): array {
    if ($in === null) return [];
    if (!is_array($in)) fail(400, '自定义标签数据格式不正确');
    $out = [];
    $seen = [];
    foreach ($in as $i => $t) {
        if (!is_array($t)) continue;
        $key = strtolower(preg_replace('/[^a-z0-9_]/', '', (string)($t['key'] ?? '')));
        if ($key === '') continue; // 空项忽略
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key)) {
            fail(400, '标签名「' . $key . '」不合法：只能以字母开头，可含字母/数字/下划线');
        }
        if (isset($seen[$key])) fail(400, '标签名「' . $key . '」重复');
        $seen[$key] = true;
        $type = (string)($t['type'] ?? 'text');
        if (!in_array($type, CUSTOM_TAG_TYPES, true)) $type = 'text';
        $value = (string)($t['value'] ?? '');
        // 按类型规整值：图片校验 URL，富文本做白名单清洗
        if ($type === 'image') {
            $value = image_url_value($value);
        } elseif ($type === 'rich') {
            $value = sanitize_rich_html($value);
        } else {
            $value = str_v($value, $type === 'text' ? 2000 : 200);
        }
        $out[] = [
            'key'   => $key,
            'label' => str_v($t['label'] ?? $t['name'] ?? $key, 40),
            'type'  => $type,
            'value' => $value,
        ];
    }
    if (count($out) > 50) fail(400, '自定义标签最多 50 个');
    return $out;
}

/* ------------------------------ 常量 ------------------------------ */
const COVERS = ['cv-1','cv-2','cv-3','cv-4','cv-5','cv-6','cv-7','cv-8'];
const CATS = ['hangye'=>'行业资讯','baike'=>'微站百科','dongtai'=>'微站动态','cjwt'=>'常见问题'];
const STATUSES = ['new','processing','done'];
const CAT_TYPES = ['news','case','product','page'];
/** 内置内容模型：决定栏目里放什么内容、后台进哪个管理菜单 */
const MODELS = [
    ['id'=>'news',    'name'=>'文章模型', 'desc'=>'多篇资讯，列表 + 详情', 'admin'=>'news'],
    ['id'=>'case',    'name'=>'案例模型', 'desc'=>'多个客户案例，列表 + 详情', 'admin'=>'cases'],
    ['id'=>'product', 'name'=>'产品模型', 'desc'=>'多个产品，列表 + 详情', 'admin'=>'products'],
    ['id'=>'page',    'name'=>'专题模型', 'desc'=>'一个栏目对应一篇文章，如关于我们', 'admin'=>'pages'],
];

/** 按 id 取一行（预编译，杜绝把外部输入拼进 SQL） */
function find_row(string $table, string $id): array {
    static $allowed = ['cases' => 1, 'news' => 1, 'products' => 1, 'inquiries' => 1, 'categories' => 1, 'friend_links' => 1, 'navs' => 1, 'content_types' => 1, 'contents' => 1, 'custom_forms' => 1, 'pages' => 1];
    if (!isset($allowed[$table])) return [];
    $stmt = db_connect()->prepare('SELECT * FROM `' . $table . '` WHERE id = ?');
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    return $r ?: [];
}
/** 某类型下的栏目数量 */
function count_cats_of_type(string $type): int {
    $stmt = db_connect()->prepare('SELECT COUNT(*) FROM categories WHERE type = ?');
    $stmt->execute([$type]);
    return (int)$stmt->fetchColumn();
}

/* ------------------------- 自定义内容类型 ------------------------- */

/** 读取全部自定义内容类型（按排序） */
function content_types_all(): array {
    try {
        return db_connect()->query('SELECT * FROM content_types ORDER BY sort_order ASC, created_at ASC')->fetchAll();
    } catch (Throwable $e) { return []; }
}

/** 按 id 取自定义内容类型 */
function content_type_by_id(string $id): array {
    if ($id === '') return [];
    try {
        $st = db_connect()->prepare('SELECT * FROM content_types WHERE id=?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ?: [];
    } catch (Throwable $e) { return []; }
}

/** 校验内容类型 id 合法性：只允许小写字母数字与短横线，且长度 2–40 */
function valid_type_id(string $id): bool {
    return (bool)preg_match('/^[a-z][a-z0-9-]{1,39}$/', $id);
}

/** 内容类型 id → 英文标识（从名称生成，用于 type=xxx 标签） */
function slugify_type(string $name): string {
    $s = strtolower(trim($name));
    // 中文无法音译，改用随机短码，保证唯一可用
    if (!preg_match('/[a-z]/', $s)) return 'ct' . substr(bin2hex(random_bytes(3)), 0, 5);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return substr($s, 0, 30);
}

/** 内容类型允许的字段（决定后台编辑器显示哪些输入项 + 前台字段名） */
const CT_FIELDS = [
    'summary'   => ['label' => '简介',     'type' => 'textarea'],
    'intro'     => ['label' => '详细介绍', 'type' => 'textarea'],
    'body'      => ['label' => '正文',     'type' => 'rich'],
    'points'    => ['label' => '要点',     'type' => 'lines'],
    'price'     => ['label' => '价格',     'type' => 'text'],
    'unit'      => ['label' => '单位',     'type' => 'text'],
    'mono'      => ['label' => '编号',     'type' => 'text'],
    'image'     => ['label' => '图片',     'type' => 'image'],
    'featured'  => ['label' => '推荐',     'type' => 'bool'],
    'date'      => ['label' => '日期',     'type' => 'date'],
];

/** 解析内容类型的字段配置：返回启用字段的 key 列表 */
function content_type_fields(array $ct): array {
    $raw = json_arr($ct['fields'] ?? '');
    $out = parse_ct_fields($raw);
    if (!$out) $out = ['summary', 'intro', 'body', 'points', 'image'];
    return $out;
}

/** 解析内容类型的字段配置：返回启用字段的 key 列表。
 *  兼容三种写法：["summary","body"] / {"summary":true,"body":true} / [{"key":"summary","on":true}] */
function parse_ct_fields($src): array {
    $out = [];
    if (!is_array($src) || !$src) return $out;
    foreach ($src as $k => $v) {
        $key = '';
        $on = false;
        if (is_string($k)) {            // {key: bool}
            $key = $k;
            $on = (bool)$v;
        } elseif (is_array($v)) {        // [{key, on}]
            $key = (string)($v['key'] ?? '');
            $on = !empty($v['on']);
        } elseif (is_string($v)) {       // ["summary"]
            $key = $v;
            $on = true;
        } elseif (is_bool($v)) {         // [true, false] 顺序对应 CT_FIELDS
            $keys = array_keys(CT_FIELDS);
            $key = $keys[(int)$k] ?? '';
            $on = $v;
        }
        $key = trim((string)$key);
        if ($key !== '' && isset(CT_FIELDS[$key]) && $on && !in_array($key, $out, true)) $out[] = $key;
    }
    return $out;
}

/** 内容类型 → API 结构 */
function content_type_row_to_api(array $r): array {
    return [
        'id'         => (string)$r['id'],
        'name'       => (string)$r['name'],
        'titleLabel' => (string)($r['title_label'] ?? ''),
        'icon'       => (string)($r['icon'] ?? 'blocks'),
        'catId'      => (string)($r['cat_id'] ?? ''),
        'fields'     => content_type_fields($r),
        'order'      => (int)($r['sort_order'] ?? 0),
        'visible'    => (bool)$r['visible'],
        'createdAt'  => to_iso($r['created_at']),
        'updatedAt'  => to_iso($r['updated_at']),
    ];
}

/** 自定义内容行 → API 结构（字段与 products 一致，便于通用编辑器复用） */
function content_row_to_api(array $r): array {
    return [
        'id' => $r['id'], 'type' => $r['type'], 'title' => $r['title'], 'mono' => $r['mono'],
        'nid' => (int)($r['nid'] ?? 0),
        'url' => article_url_of((string)$r['cat'], $r['nid'] ?? 0),
        'cover' => $r['cover'], 'image' => $r['image'],
        'cat' => $r['cat'], 'catLabel' => $r['cat_label'],
        'price' => $r['price'], 'unit' => $r['unit'],
        'summary' => $r['summary'], 'intro' => $r['intro'],
        'body' => json_arr($r['body']), 'bodyHtml' => $r['body_html'] ?? '',
        'points' => json_arr($r['points']),
        'seoTitle' => (string)($r['seo_title'] ?? ''),
        'seoDescription' => (string)($r['seo_description'] ?? ''),
        'seoKeywords' => (string)($r['seo_keywords'] ?? ''),
        'published' => (bool)$r['published'], 'featured' => (bool)$r['featured'],
        'order' => (int)$r['sort_order'],
        'createdAt' => to_iso($r['created_at']), 'updatedAt' => to_iso($r['updated_at']),
    ];
}

/* ------------------------- 自定义表单 ------------------------- */

/** 表单字段类型白名单 */
const FORM_FIELD_TYPES = ['text','textarea','tel','email','number','select','radio','checkbox','date'];

/** 表单字段 → API 结构 */
function form_field_to_api(array $f, int $i): array {
    $type = (string)($f['type'] ?? 'text');
    if (!in_array($type, FORM_FIELD_TYPES, true)) $type = 'text';
    $opts = [];
    foreach ((array)($f['options'] ?? []) as $o) {
        $o = trim((string)$o);
        if ($o !== '') $opts[] = $o;
    }
    return [
        'key'         => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($f['key'] ?? '')) ?: ('f' . ($i + 1)),
        'label'       => str_v($f['label'] ?? '', 40),
        'type'        => $type,
        'required'    => !empty($f['required']),
        'placeholder' => str_v($f['placeholder'] ?? '', 80),
        'options'     => array_slice($opts, 0, 20),
    ];
}

/** 自定义表单 → API 结构 */
function custom_form_row_to_api(array $r): array {
    $fields = [];
    $i = 0;
    foreach (json_arr($r['fields'] ?? '') as $f) {
        if (is_array($f)) $fields[] = form_field_to_api($f, $i++);
    }
    return [
        'id'         => (string)$r['id'],
        'name'       => (string)$r['name'],
        'fields'     => $fields,
        'notice'     => (string)($r['notice'] ?? ''),
        'visible'    => (bool)$r['visible'],
        'order'      => (int)($r['sort_order'] ?? 0),
        'createdAt'  => to_iso($r['created_at']),
        'updatedAt'  => to_iso($r['updated_at']),
    ];
}

/** 解析表单字段：校验 key 唯一与合法性 */
function normalize_form_fields($src): array {
    $out = [];
    $seen = [];
    $i = 0;
    foreach ((is_array($src) ? $src : []) as $f) {
        if (!is_array($f)) continue;
        if ($i >= 40) break;
        $item = form_field_to_api($f, $i);
        if ($item['label'] === '') { $i++; continue; }
        $base = $item['key'];
        $key = $base;
        $n = 2;
        while (isset($seen[$key])) { $key = $base . $n; $n++; }
        $seen[$key] = true;
        $item['key'] = $key;
        $out[] = $item;
        $i++;
    }
    return $out;
}

/**
 * 创建自定义内容类型（后台管理入口）。
 * @return array API 结构的类型信息
 */
function create_content_type(array $b): array {
    global $pdo;
    $name = str_v($b['name'] ?? '', 60);
    if ($name === '') fail(400, '请填写管理入口名称');
    $id = strtolower(str_v($b['id'] ?? '', 60));
    $id = preg_replace('/[^a-z0-9-]/', '', $id);
    if ($id === '') $id = slugify_type($name);
    if (!valid_type_id($id)) fail(400, '标识只能是 2–40 位小写字母、数字或短横线，且以字母开头');
    $dup = $pdo->prepare('SELECT COUNT(*) FROM content_types WHERE id=?');
    $dup->execute([$id]);
    if ($dup->fetchColumn() > 0) fail(400, '标识「' . $id . '」已被占用');

    $titleLabel = str_v($b['titleLabel'] ?? '', 40);
    if ($titleLabel === '') $titleLabel = $name;
    $icon = str_v($b['icon'] ?? 'blocks', 40);
    $catId = str_v($b['catId'] ?? '', 60);

    // 字段配置：只保留白名单内的 key
    $fields = parse_ct_fields($b['fields'] ?? null);
    if (!$fields) $fields = ['summary', 'intro', 'body', 'points', 'image'];

    $order = (int)$pdo->query('SELECT COUNT(*) FROM content_types')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO content_types (id,name,title_label,icon,cat_id,fields,sort_order,visible,created_at,updated_at) VALUES (?,?,?,?,?,?,?,1,?,?)');
    $stmt->execute([$id, $name, $titleLabel, $icon, $catId, jencode($fields), $order, now_sql(), now_sql()]);
    return content_type_row_to_api(find_row('content_types', $id));
}

/** 自定义内容的字段归一化（按类型启用的字段过滤） */
function normalize_content(array $b, array $ct, ?array $base = null): array {
    $allowed = content_type_fields($ct);
    $in = function (string $k) use ($allowed): bool { return in_array($k, $allowed, true); };

    $out = [];
    $out['title'] = str_v($b['title'] ?? '', 200);
    $out['mono'] = $in('mono') ? str_v($b['mono'] ?? '', 40) : ($base['mono'] ?? '');
    $out['cover'] = in_array($b['cover'] ?? '', COVERS, true) ? $b['cover'] : ($base['cover'] ?? 'cv-1');
    $out['image'] = $in('image') ? image_url_value($b['image'] ?? '') : ($base['image'] ?? '');
    $out['cat'] = str_v($b['cat'] ?? ($base['cat'] ?? ''), 60);
    // 没指定栏目时挂到该模型下第一个栏目，保证前台 /{栏目标识}/{编号} 有地址可用
    if ($out['cat'] === '') {
        $st = db_connect()->prepare('SELECT id,name FROM categories WHERE type=? ORDER BY sort_order ASC LIMIT 1');
        $st->execute([(string)$ct['id']]);
        $first = $st->fetch();
        if ($first) $out['cat'] = (string)$first['id'];
    }
    $out['cat_label'] = str_v($b['catLabel'] ?? '', 60);
    if ($out['cat_label'] === '' && $out['cat'] !== '') {
        // 没传分类名时按栏目 id 自动补上
        $st = db_connect()->prepare('SELECT name FROM categories WHERE id=?');
        $st->execute([$out['cat']]);
        $nm = $st->fetchColumn();
        if ($nm) $out['cat_label'] = (string)$nm;
    }
    if ($out['cat_label'] === '') $out['cat_label'] = (string)($base['cat_label'] ?? '');
    $out['price'] = $in('price') ? str_v($b['price'] ?? '', 40) : ($base['price'] ?? '');
    $out['unit'] = $in('unit') ? str_v($b['unit'] ?? '', 20) : ($base['unit'] ?? '');
    $out['summary'] = $in('summary') ? str_v($b['summary'] ?? '', 400) : ($base['summary'] ?? '');
    $out['intro'] = $in('intro') ? str_v($b['intro'] ?? '', 1600) : ($base['intro'] ?? '');
    $out['body'] = $in('body') ? list_v($b['body'] ?? [], 30, 1500) : ($base['body'] ?? null);
    $out['body_html'] = $in('body') ? mb_substr(sanitize_rich_html($b['bodyHtml'] ?? ''), 0, 60000) : ($base['body_html'] ?? '');
    $out['points'] = $in('points') ? list_v($b['points'] ?? [], 12, 200) : ($base['points'] ?? null);
    $out['seo_title'] = str_v($b['seoTitle'] ?? ($base['seo_title'] ?? ''), 300);
    $out['seo_description'] = str_v($b['seoDescription'] ?? ($base['seo_description'] ?? ''), 600);
    $out['seo_keywords'] = str_v($b['seoKeywords'] ?? ($base['seo_keywords'] ?? ''), 300);
    $out['published'] = ($b['published'] ?? true) !== false;
    $out['featured'] = $in('featured')
        ? (array_key_exists('featured', $b) ? !empty($b['featured']) : (bool)($base['featured'] ?? false))
        : false;
    return $out;
}

function require_auth(): void {
    if (!$GLOBALS['session']) fail(401, '请先登录');
}
function jencode($v): ?string {
    return $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** 批量操作的 id 列表：去空、限条数，避免超长 IN 子句 */
function batch_ids(array $b): array {
    $raw = $b['ids'] ?? [];
    if (!is_array($raw)) fail(400, '请选择要操作的内容');
    $ids = [];
    foreach ($raw as $v) {
        $s = trim((string)$v);
        if ($s !== '') $ids[] = $s;
    }
    $ids = array_values(array_unique($ids));
    if (!$ids) fail(400, '请选择要操作的内容');
    if (count($ids) > 200) fail(400, '一次最多操作 200 条');
    return $ids;
}

/** 分页参数：页码从 1 起，每页条数限幅，避免一次拉爆内存 */
function page_params(int $defSize = 20, int $maxSize = 100): array {
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $size = (int)($_GET['pageSize'] ?? $defSize);
    if ($size < 1) $size = $defSize;
    if ($size > $maxSize) $size = $maxSize;
    return [$page, $size];
}
/** 是否显式要求分页（不传 page/pageSize 时保持旧的“全量数组”返回，兼容首页等调用方） */
function wants_paging(): bool {
    return isset($_GET['page']) || isset($_GET['pageSize']);
}
/** 输出分页结果：data 为当前页，meta 带总数与总页数 */
function paged_ok(array $rows, int $total, int $page, int $size, callable $mapper): void {
    ok(array_map($mapper, $rows), ['meta' => [
        'page' => $page,
        'pageSize' => $size,
        'total' => $total,
        'pages' => $total > 0 ? (int)ceil($total / $size) : 1,
    ]]);
}

/* ==================================================================
 *  路由分发
 * ================================================================== */
switch (true) {

/* ---------------------------- 公开接口 ---------------------------- */
case $method === 'GET' && $path === '/site':
    $s = settings_row_to_api(setting_all());
    unset($s['mail']); // 邮件配置（含授权码）绝不下发
    ok($s);

case $method === 'GET' && $path === '/cases':
    if (!wants_paging()) {
        // 兼容模式：首页推荐位等一次性取全量
        $rows = $pdo->query('SELECT * FROM cases WHERE published=1 ORDER BY sort_order ASC')->fetchAll();
        ok(array_map('case_row_to_api', $rows));
    }
    [$page, $size] = page_params(9, 60);
    $total = (int)$pdo->query('SELECT COUNT(*) FROM cases WHERE published=1')->fetchColumn();
    $off = ($page - 1) * $size;
    $rows = $pdo->query('SELECT * FROM cases WHERE published=1 ORDER BY sort_order ASC LIMIT ' . $size . ' OFFSET ' . $off)->fetchAll();
    paged_ok($rows, $total, $page, $size, 'case_row_to_api');

case $method === 'GET' && $path === '/news':
    $cat = trim((string)($_GET['cat'] ?? ''));
    if ($cat === 'all') $cat = '';
    $where = 'published=1';
    $args = [];
    if ($cat !== '') { $where .= ' AND cat=?'; $args[] = str_v($cat, 40); }
    if (!wants_paging()) {
        $stmt = $pdo->prepare('SELECT * FROM news WHERE ' . $where . ' ORDER BY sort_order ASC');
        $stmt->execute($args);
        ok(array_map('news_row_to_api', $stmt->fetchAll()));
    }
    [$page, $size] = page_params(9, 60);
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM news WHERE ' . $where);
    $cnt->execute($args);
    $total = (int)$cnt->fetchColumn();
    $off = ($page - 1) * $size;
    $stmt = $pdo->prepare('SELECT * FROM news WHERE ' . $where . ' ORDER BY sort_order ASC LIMIT ' . $size . ' OFFSET ' . $off);
    $stmt->execute($args);
    paged_ok($stmt->fetchAll(), $total, $page, $size, 'news_row_to_api');

case $method === 'GET' && $path === '/pages':
    $where = 'visible=1'; $args = [];
    if (($slug = trim((string)($_GET['slug'] ?? ''))) !== '') { $where .= ' AND slug=?'; $args[] = $slug; }
    if (($cat = trim((string)($_GET['cat'] ?? ''))) !== '') { $where .= ' AND cat=?'; $args[] = $cat; }
    $rows = $pdo->prepare('SELECT * FROM pages WHERE ' . $where . ' ORDER BY sort_order ASC');
    $rows->execute($args);
    ok(array_map('page_row_to_api', $rows->fetchAll()));

case $method === 'GET' && $path === '/categories':
    $rows = $pdo->query("SELECT * FROM categories ORDER BY (type='news') DESC, sort_order ASC")->fetchAll();
    ok(array_map('category_row_to_api', $rows));

case $method === 'GET' && $path === '/links':
    // 前台只取已启用的友链，按后台排序输出
    $rows = $pdo->query('SELECT * FROM friend_links WHERE visible=1 ORDER BY sort_order ASC, name ASC')->fetchAll();
    ok(array_map('link_row_to_api', $rows));

case $method === 'POST' && $path === '/inquiries':
    // 公开表单限流：避免被脚本刷单，同时防止通知邮件被当成轰炸工具
    $throttle = rate_status('inq:' . $clientIp, INQUIRY_MAX, INQUIRY_WINDOW);
    if ($throttle['blocked']) fail(429, '提交过于频繁，请稍后再试');
    $b = read_json_body();
    $name = str_v($b['name'] ?? '', 40);
    $phone = preg_replace('/[\s-]/', '', str_v($b['phone'] ?? '', 20));
    if ($name === '') fail(400, '请填写姓名');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) fail(400, '请填写正确的手机号');
    rate_hit('inq:' . $clientIp, INQUIRY_WINDOW);
    $id = uid_v('inq');
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $stmt = $pdo->prepare('INSERT INTO inquiries (id,name,phone,type,budget,message,status,source,created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id, $name, $phone, str_v($b['type'] ?? '', 30) ?: '未填写',
        str_v($b['budget'] ?? '', 30) ?: '未填写', str_v($b['message'] ?? '', 800),
        'new', str_v($b['source'] ?? '', 60) ?: ($referer ?: '/'), now_sql(),
    ]);
    $q = ['id'=>$id,'name'=>$name,'phone'=>$phone,'type'=>str_v($b['type'] ?? '',30) ?: '未填写',
          'budget'=>str_v($b['budget'] ?? '',30) ?: '未填写','message'=>str_v($b['message'] ?? '',800),
          'status'=>'new','createdAt'=>gmdate('Y-m-d\TH:i:s\Z')];
    // 发通知邮件：失败只记日志，不影响客户提交结果（PHP 同步模型下先发信再响应）
    try { notify_inquiry($q); } catch (Throwable $e) { error_log('[邮件通知] 触发异常：' . $e->getMessage()); }
    ok(['id' => $id]);
    break;

/* ------------------- 自定义表单（前台公开） ------------------- */
case $method === 'GET' && $path === '/forms':
    // 前台拉取表单定义（按 id），供 {wzcms:form id="xxx"} 之外的场景使用
    $fid = trim((string)($_GET['id'] ?? ''));
    if ($fid === '') fail(400, '缺少表单 id');
    $st = $pdo->prepare('SELECT * FROM custom_forms WHERE id=? AND visible=1');
    $st->execute([$fid]);
    $row = $st->fetch();
    if (!$row) fail(404, '表单不存在');
    ok(custom_form_row_to_api($row));

case preg_match('#^/forms/([^/]+)/submit$#', $path, $mm) && $method === 'POST':
    // 自定义表单提交：校验必填后写入询盘表，用 form_id / form_data 标记来源
    $fid = urldecode($mm[1]);
    $throttle = rate_status('inq:' . $clientIp, INQUIRY_MAX, INQUIRY_WINDOW);
    if ($throttle['blocked']) fail(429, '提交过于频繁，请稍后再试');
    $st = $pdo->prepare('SELECT * FROM custom_forms WHERE id=? AND visible=1');
    $st->execute([$fid]);
    $form = $st->fetch();
    if (!$form) fail(404, '表单不存在或已停用');

    $b = read_json_body();
    $data = is_array($b['data'] ?? null) ? $b['data'] : $b;
    $fields = custom_form_row_to_api($form)['fields'];
    $clean = [];
    $missing = '';
    foreach ($fields as $f) {
        $key = $f['key'];
        $raw = $data[$key] ?? '';
        if (is_array($raw)) $raw = implode('、', array_map('strval', $raw));
        $val = trim((string)$raw);
        if ($f['type'] === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            fail(400, '「' . $f['label'] . '」填写格式不正确');
        }
        if ($f['required'] && $val === '') {
            if ($missing === '') $missing = $f['label'];
            continue;
        }
        $clean[$key] = mb_substr($val, 0, 1000);
    }
    if ($missing !== '') fail(400, '请填写「' . $missing . '」');
    if (!$clean) fail(400, '请至少填写一项内容');

    rate_hit('inq:' . $clientIp, INQUIRY_WINDOW);
    $id = uid_v('inq');
    // 从自定义字段里提取姓名与电话，方便后台列表与通知邮件直接可用
    $name = '';
    $phone = '';
    foreach ($clean as $k => $v) {
        $lk = strtolower($k);
        if ($name === '' && in_array($lk, ['name','xingming','yourname','contact','联系人','姓名','称呼'], true)) $name = $v;
        if ($phone === '' && in_array($lk, ['phone','mobile','tel','shouji','电话','手机','联系电话'], true)) $phone = $v;
    }
    if ($name === '') $name = '表单提交';
    $phone = preg_replace('/[\s-]/', '', $phone);
    if ($phone !== '' && !preg_match('/^1[3-9]\d{9}$/', $phone)) $phone = '';
    $message = '自定义表单：' . $form['name'];
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $stmt = $pdo->prepare('INSERT INTO inquiries (id,name,phone,type,budget,message,status,source,form_id,form_data,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id, mb_substr($name, 0, 40), mb_substr($phone, 0, 20),
        mb_substr((string)$form['name'], 0, 30), '未填写',
        mb_substr($message, 0, 800), 'new',
        mb_substr(str_v($b['source'] ?? '', 60) ?: ($referer ?: '/'), 0, 60),
        $fid, jencode($clean), now_sql(),
    ]);
    try {
        notify_inquiry([
            'id' => $id, 'name' => $name, 'phone' => $phone,
            'type' => (string)$form['name'], 'budget' => '未填写', 'message' => $message,
            'status' => 'new', 'createdAt' => gmdate('Y-m-d\TH:i:s\Z'),
        ]);
    } catch (Throwable $e) { error_log('[邮件通知] 触发异常：' . $e->getMessage()); }
    ok(['id' => $id]);
    break;

/* ---------------------------- 认证 ---------------------------- */
case $method === 'GET' && $path === '/admin/captcha':
    // 生成图片验证码，返回 token + base64 PNG（前端 <img> 直接显示）
    try {
        [$ctoken, $cpng] = captcha_generate();
        ok([
            'token' => $ctoken,
            'image' => 'data:image/png;base64,' . base64_encode($cpng),
        ]);
    } catch (Throwable $e) {
        fail(500, '验证码生成失败：' . $e->getMessage());
    }

case $method === 'POST' && $path === '/admin/login':
    $blocked = check_rate($clientIp);
    if ($blocked) fail(429, $blocked);
    $b = read_json_body();
    $username = str_v($b['username'] ?? '', 40);
    $password = (string)($b['password'] ?? '');
    // 图片验证码校验：失败不记登录失败次数（不锁账号），但直接拒绝
    if (!captcha_verify($b['captchaToken'] ?? null, $b['captchaCode'] ?? null)) {
        fail(400, '验证码不正确或已过期，请重新输入');
    }
    $row = $pdo->query('SELECT * FROM admin WHERE id=1')->fetch();
    if (!$row) fail(500, '系统尚未初始化，请先执行 php php/migrate.php');
    if ($username !== $row['username'] || !verify_password($password, $row['password_hash'])) {
        note_failure($clientIp);
        fail(401, '账号或密码不正确');
    }
    clear_failures($clientIp);
    try { cleanup_expired_sessions(); } catch (Throwable $e) { /* 清理过期会话失败不影响登录 */ }
    $tok = create_session($username);
    $secureCookie = ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie('wz_sid', $tok, [
        'expires' => time() + SESSION_TTL, 'path' => '/',
        'httponly' => true, 'samesite' => 'Lax', 'secure' => $secureCookie,
    ]);
    ok(['username' => $username, 'name' => $row['name'] ?: '管理员']);

case $method === 'POST' && $path === '/admin/logout':
    destroy_session($token);
    $secureCookie = ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie('wz_sid', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secureCookie]);
    ok(null);

case $method === 'GET' && $path === '/admin/me':
    require_auth();
    $row = $pdo->query('SELECT name FROM admin WHERE id=1')->fetch();
    ok(['username' => $session['username'], 'name' => ($row['name'] ?? '') ?: '管理员']);

case $method === 'POST' && $path === '/admin/password':
    require_auth();
    $b = read_json_body();
    $current = (string)($b['current'] ?? '');
    $next = (string)($b['next'] ?? '');
    $row = $pdo->query('SELECT password_hash FROM admin WHERE id=1')->fetch();
    if (!verify_password($current, $row['password_hash'])) fail(400, '当前密码不正确');
    if (strlen($next) < 6) fail(400, '新密码至少 6 位');
    if (strlen($next) > 64) fail(400, '新密码过长');
    $pdo->prepare('UPDATE admin SET password_hash=?, updated_at=? WHERE id=1')
        ->execute([hash_password($next), now_sql()]);
    ok(null);

/* ---------------------------- 概览 ---------------------------- */
case $method === 'GET' && $path === '/admin/stats':
    require_auth();
    $now = time(); $day = 86400;
    $byDay = [];
    for ($i = 6; $i >= 0; $i--) {
        $start = strtotime('today') - $i * $day;
        $end = $start + $day;
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE created_at >= ? AND created_at < ?');
        $stmt->execute([date('Y-m-d H:i:s', $start), date('Y-m-d H:i:s', $end)]);
        $byDay[] = ['label' => date('n/j', $start), 'count' => (int)$stmt->fetchColumn()];
    }
    $newInq = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='new'")->fetchColumn();
    $totalInq = (int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
    $weekStmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE created_at >= ?');
    $weekStmt->execute([date('Y-m-d H:i:s', $now - 7 * $day)]);
    $weekInq = (int)$weekStmt->fetchColumn();
    $pubCases = (int)$pdo->query('SELECT COUNT(*) FROM cases WHERE published=1')->fetchColumn();
    $totCases = (int)$pdo->query('SELECT COUNT(*) FROM cases')->fetchColumn();
    $pubNews = (int)$pdo->query('SELECT COUNT(*) FROM news WHERE published=1')->fetchColumn();
    $totNews = (int)$pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();
    $recentRows = $pdo->query('SELECT * FROM inquiries ORDER BY created_at DESC LIMIT 5')->fetchAll();
    ok([
        'newInquiries' => $newInq, 'totalInquiries' => $totalInq, 'weekInquiries' => $weekInq,
        'publishedCases' => $pubCases, 'totalCases' => $totCases,
        'publishedNews' => $pubNews, 'totalNews' => $totNews,
        'byDay' => $byDay, 'recent' => array_map('inquiry_row_to_api', $recentRows),
    ]);

/* ---------------------------- 案例 ---------------------------- */
/* 单个案例（编辑页直接取整行，不依赖列表分页） */
case preg_match('#^/admin/cases/([^/]+)$#', $path, $mm) && $method === 'GET':
    require_auth();
    $one = find_row('cases', urldecode($mm[1]));
    $one ? ok(case_row_to_api($one)) : fail(404, '案例不存在');

case $method === 'GET' && $path === '/admin/cases':
    require_auth();
    $where = []; $args = [];    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    if ($q !== '') {
        $where[] = '(title LIKE ? OR tag LIKE ? OR type LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like);
    }
    if ($status === 'published') $where[] = 'published=1';
    elseif ($status === 'draft') $where[] = 'published=0';
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    if (!wants_paging()) {
        $stmt = $pdo->prepare('SELECT * FROM cases' . $wsql . ' ORDER BY sort_order ASC');
        $stmt->execute($args);
        ok(array_map('case_row_to_api', $stmt->fetchAll()));
    }
    [$page, $size] = page_params(20, 100);
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM cases' . $wsql);
    $cnt->execute($args);
    $total = (int)$cnt->fetchColumn();
    $off = ($page - 1) * $size;
    $stmt = $pdo->prepare('SELECT * FROM cases' . $wsql . ' ORDER BY sort_order ASC LIMIT ' . $size . ' OFFSET ' . $off);
    $stmt->execute($args);
    paged_ok($stmt->fetchAll(), $total, $page, $size, 'case_row_to_api');

case $method === 'POST' && $path === '/admin/cases/batch':
    require_auth();
    $b = read_json_body();
    $ids = batch_ids($b);
    $act = (string)($b['action'] ?? '');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    switch ($act) {
        case 'delete':
            $stmt = $pdo->prepare('DELETE FROM cases WHERE id IN (' . $ph . ')');
            $stmt->execute($ids);
            break;
        case 'publish':
        case 'unpublish':
            $stmt = $pdo->prepare('UPDATE cases SET published=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$act === 'publish' ? 1 : 0, now_sql()], $ids));
            break;
        case 'feature':
        case 'unfeature':
            $stmt = $pdo->prepare('UPDATE cases SET featured=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$act === 'feature' ? 1 : 0, now_sql()], $ids));
            break;
        case 'retag':
            $tag = str_v($b['tag'] ?? '', 20);
            if ($tag === '') fail(400, '请填写行业标签');
            $stmt = $pdo->prepare('UPDATE cases SET tag=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$tag, now_sql()], $ids));
            break;
        case 'recat':
            $catId = str_v($b['cat'] ?? '', 60);
            if ($catId === '' || !find_row('categories', $catId) || find_row('categories', $catId)['type'] !== 'case') fail(400, '请选择有效的案例栏目');
            $stmt = $pdo->prepare('UPDATE cases SET cat=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$catId, now_sql()], $ids));
            break;
        default:
            fail(400, '不支持的操作');
    }
    ok(['affected' => $stmt->rowCount()]);

case $method === 'POST' && $path === '/admin/cases':
    require_auth();
    $b = read_json_body();
    $item = normalize_case($b);
    if ($item['title'] === '') fail(400, '请填写标题');
    if ($item['summary'] === '') fail(400, '请填写卡片摘要');
    $id = uid_v('case');
    $order = (int)$pdo->query('SELECT COUNT(*) FROM cases')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO cases (id,nid,cat,title,mono,cover,image,tag,type,date,summary,intro,body,body_html,points,tags,seo_title,seo_description,seo_keywords,published,featured,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id,next_nid($pdo),$item['cat'],$item['title'],$item['mono'],$item['cover'],$item['image'],$item['tag'],$item['type'],$item['date'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),jencode($item['tags']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,$item['featured']?1:0,$order,now_sql(),now_sql(),
    ]);
    ok(case_row_to_api(find_row('cases', $id)));

case preg_match('#^/admin/cases/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('cases', $id);
    if (!$existing) fail(404, '案例不存在');
    $b = read_json_body();
    $item = normalize_case($b, $existing);
    if ($item['title'] === '') fail(400, '请填写标题');
    if ($item['summary'] === '') fail(400, '请填写卡片摘要');
    $stmt = $pdo->prepare('UPDATE cases SET cat=?,title=?,mono=?,cover=?,image=?,tag=?,type=?,date=?,summary=?,intro=?,body=?,body_html=?,points=?,tags=?,seo_title=?,seo_description=?,seo_keywords=?,published=?,featured=?,updated_at=? WHERE id=?');
    $stmt->execute([
        $item['cat'],$item['title'],$item['mono'],$item['cover'],$item['image'],$item['tag'],$item['type'],$item['date'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),jencode($item['tags']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,$item['featured']?1:0,now_sql(),$id,
    ]);
    ok(case_row_to_api(find_row('cases', $id)));

case preg_match('#^/admin/cases/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM cases WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '案例不存在');

/* ---------------------------- 资讯 ---------------------------- */
/* 单篇文章（编辑页直接取整行，不依赖列表分页） */
case preg_match('#^/admin/news/([^/]+)$#', $path, $mm) && $method === 'GET':
    require_auth();
    $one = find_row('news', urldecode($mm[1]));
    $one ? ok(news_row_to_api($one)) : fail(404, '文章不存在');

case $method === 'GET' && $path === '/admin/news':
    require_auth();
    $where = []; $args = [];
    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $cat = (string)($_GET['cat'] ?? '');
    if ($q !== '') {
        $where[] = '(title LIKE ? OR cat_label LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like);
    }
    if ($status === 'published') $where[] = 'published=1';
    elseif ($status === 'draft') $where[] = 'published=0';
    if ($cat !== '' && $cat !== 'all') { $where[] = 'cat=?'; $args[] = str_v($cat, 40); }
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    if (!wants_paging()) {
        $stmt = $pdo->prepare('SELECT * FROM news' . $wsql . ' ORDER BY sort_order ASC');
        $stmt->execute($args);
        ok(array_map('news_row_to_api', $stmt->fetchAll()));
    }
    [$page, $size] = page_params(20, 100);
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM news' . $wsql);
    $cnt->execute($args);
    $total = (int)$cnt->fetchColumn();
    $off = ($page - 1) * $size;
    $stmt = $pdo->prepare('SELECT * FROM news' . $wsql . ' ORDER BY sort_order ASC LIMIT ' . $size . ' OFFSET ' . $off);
    $stmt->execute($args);
    paged_ok($stmt->fetchAll(), $total, $page, $size, 'news_row_to_api');

/* 高级管理：批量保存文章的 SEO 设置（留空 = 用文章标题/摘要兜底） */
case $method === 'POST' && $path === '/admin/news/seo':
    require_auth();
    $b = read_json_body();
    $rows = isset($b['items']) && is_array($b['items']) ? $b['items'] : [];
    if (!$rows) fail(400, '没有要保存的 SEO 设置');
    $seoStmt = $pdo->prepare('UPDATE news SET seo_title=?, seo_description=?, seo_keywords=?, updated_at=? WHERE id=?');
    $saved = 0;
    foreach ($rows as $it) {
        if (!is_array($it)) continue;
        $nidv = str_v($it['id'] ?? '', 60);
        if ($nidv === '') continue;
        $seoStmt->execute([
            str_v($it['seoTitle'] ?? '', 300),
            str_v($it['seoDescription'] ?? '', 600),
            str_v($it['seoKeywords'] ?? '', 300),
            now_sql(), $nidv,
        ]);
        $saved++;
    }
    ok(['saved' => $saved]);

case $method === 'POST' && $path === '/admin/news/batch':
    require_auth();
    $b = read_json_body();
    $ids = batch_ids($b);
    $act = (string)($b['action'] ?? '');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    switch ($act) {
        case 'delete':
            $stmt = $pdo->prepare('DELETE FROM news WHERE id IN (' . $ph . ')');
            $stmt->execute($ids);
            break;
        case 'publish':
        case 'unpublish':
            $stmt = $pdo->prepare('UPDATE news SET published=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$act === 'publish' ? 1 : 0, now_sql()], $ids));
            break;
        case 'move':
            $catId = str_v($b['cat'] ?? '', 40);
            if ($catId === '') fail(400, '请选择目标栏目');
            $catRow = find_row('categories', $catId);
            if (!$catRow || $catRow['type'] !== 'news') fail(400, '目标栏目不存在');
            $stmt = $pdo->prepare('UPDATE news SET cat=?, cat_label=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$catRow['id'], $catRow['name'], now_sql()], $ids));
            break;
        default:
            fail(400, '不支持的操作');
    }
    ok(['affected' => $stmt->rowCount()]);

case $method === 'POST' && $path === '/admin/news':
    require_auth();
    $b = read_json_body();
    $item = normalize_news($b);
    if ($item['title'] === '') fail(400, '请填写标题');
    if ($item['summary'] === '') fail(400, '请填写摘要');
    $id = uid_v('news');
    $order = -1;
    $pdo->exec('UPDATE news SET sort_order = sort_order + 1');
    $stmt = $pdo->prepare('INSERT INTO news (id,nid,title,mono,image,cat,cat_label,date,summary,intro,body,body_html,points,seo_title,seo_description,seo_keywords,published,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id,next_nid($pdo),$item['title'],$item['mono'],$item['image'],$item['cat'],$item['catLabel'],$item['date'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,$order,now_sql(),now_sql(),
    ]);
    ok(news_row_to_api(find_row('news', $id)));

case preg_match('#^/admin/news/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('news', $id);
    if (!$existing) fail(404, '文章不存在');
    $b = read_json_body();
    $item = normalize_news($b, $existing);
    if ($item['title'] === '') fail(400, '请填写标题');
    if ($item['summary'] === '') fail(400, '请填写摘要');
    $stmt = $pdo->prepare('UPDATE news SET title=?,mono=?,image=?,cat=?,cat_label=?,date=?,summary=?,intro=?,body=?,body_html=?,points=?,seo_title=?,seo_description=?,seo_keywords=?,published=?,updated_at=? WHERE id=?');
    $stmt->execute([
        $item['title'],$item['mono'],$item['image'],$item['cat'],$item['catLabel'],$item['date'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,now_sql(),$id,
    ]);
    ok(news_row_to_api(find_row('news', $id)));

case preg_match('#^/admin/news/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM news WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '文章不存在');

/* ---------------------------- 产品 ---------------------------- */
/* 单个产品（编辑页直接取整行） */
case preg_match('#^/admin/products/([^/]+)$#', $path, $mm) && $method === 'GET':
    require_auth();
    $one = find_row('products', urldecode($mm[1]));
    $one ? ok(product_row_to_api($one)) : fail(404, '产品不存在');

case $method === 'GET' && $path === '/admin/products':
    require_auth();
    $where = []; $args = [];
    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $cat = (string)($_GET['cat'] ?? '');
    if ($q !== '') {
        $where[] = '(title LIKE ? OR cat_label LIKE ? OR summary LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like);
    }
    if ($status === 'published') $where[] = 'published=1';
    elseif ($status === 'draft') $where[] = 'published=0';
    if ($cat !== '' && $cat !== 'all') { $where[] = 'cat=?'; $args[] = str_v($cat, 40); }
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    if (!wants_paging()) {
        $stmt = $pdo->prepare('SELECT * FROM products' . $wsql . ' ORDER BY sort_order ASC');
        $stmt->execute($args);
        ok(array_map('product_row_to_api', $stmt->fetchAll()));
    }
    [$page, $size] = page_params(20, 100);
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM products' . $wsql);
    $cnt->execute($args);
    $total = (int)$cnt->fetchColumn();
    $off = ($page - 1) * $size;
    $stmt = $pdo->prepare('SELECT * FROM products' . $wsql . ' ORDER BY sort_order ASC LIMIT ' . $size . ' OFFSET ' . $off);
    $stmt->execute($args);
    paged_ok($stmt->fetchAll(), $total, $page, $size, 'product_row_to_api');

case $method === 'POST' && $path === '/admin/products/batch':
    require_auth();
    $b = read_json_body();
    $ids = batch_ids($b);
    $act = (string)($b['action'] ?? '');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    switch ($act) {
        case 'delete':
            $stmt = $pdo->prepare('DELETE FROM products WHERE id IN (' . $ph . ')');
            $stmt->execute($ids);
            break;
        case 'publish':
        case 'unpublish':
            $stmt = $pdo->prepare('UPDATE products SET published=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$act === 'publish' ? 1 : 0, now_sql()], $ids));
            break;
        case 'feature':
        case 'unfeature':
            $stmt = $pdo->prepare('UPDATE products SET featured=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$act === 'feature' ? 1 : 0, now_sql()], $ids));
            break;
        case 'move':
            $catId = str_v($b['cat'] ?? '', 40);
            if ($catId === '') fail(400, '请选择目标分类');
            $catRow = find_row('categories', $catId);
            if (!$catRow || $catRow['type'] !== 'product') fail(400, '目标分类不存在');
            $stmt = $pdo->prepare('UPDATE products SET cat=?, cat_label=?, updated_at=? WHERE id IN (' . $ph . ')');
            $stmt->execute(array_merge([$catRow['id'], $catRow['name'], now_sql()], $ids));
            break;
        default:
            fail(400, '不支持的操作');
    }
    ok(['affected' => $stmt->rowCount()]);

case $method === 'POST' && $path === '/admin/products':
    require_auth();
    $b = read_json_body();
    $item = normalize_product($b);
    if ($item['title'] === '') fail(400, '请填写产品名称');
    if ($item['summary'] === '') fail(400, '请填写产品简介');
    $id = uid_v('product');
    $order = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO products (id,nid,title,mono,cover,image,cat,cat_label,price,unit,summary,intro,body,body_html,points,seo_title,seo_description,seo_keywords,published,featured,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id,next_nid($pdo),$item['title'],$item['mono'],$item['cover'],$item['image'],$item['cat'],$item['catLabel'],$item['price'],$item['unit'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,$item['featured']?1:0,$order,now_sql(),now_sql(),
    ]);
    ok(product_row_to_api(find_row('products', $id)));

case preg_match('#^/admin/products/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('products', $id);
    if (!$existing) fail(404, '产品不存在');
    $b = read_json_body();
    $item = normalize_product($b, $existing);
    if ($item['title'] === '') fail(400, '请填写产品名称');
    if ($item['summary'] === '') fail(400, '请填写产品简介');
    $stmt = $pdo->prepare('UPDATE products SET title=?,mono=?,cover=?,image=?,cat=?,cat_label=?,price=?,unit=?,summary=?,intro=?,body=?,body_html=?,points=?,seo_title=?,seo_description=?,seo_keywords=?,published=?,featured=?,updated_at=? WHERE id=?');
    $stmt->execute([
        $item['title'],$item['mono'],$item['cover'],$item['image'],$item['cat'],$item['catLabel'],$item['price'],$item['unit'],
        $item['summary'],$item['intro'],jencode($item['body']),$item['bodyHtml'],jencode($item['points']),
        $item['seoTitle'],$item['seoDescription'],$item['seoKeywords'],
        $item['published']?1:0,$item['featured']?1:0,now_sql(),$id,
    ]);
    ok(product_row_to_api(find_row('products', $id)));

case preg_match('#^/admin/products/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM products WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '产品不存在');

/* ---------------------------- 询盘 ---------------------------- */
case $method === 'GET' && $path === '/admin/inquiries':
    require_auth();
    $where = []; $params = [];
    $status = $_GET['status'] ?? '';
    $q = trim((string)($_GET['q'] ?? ''));
    if (in_array($status, STATUSES, true)) { $where[] = 'status=?'; $params[] = $status; }
    // 按表单筛选：form=xxx 只看某个自定义表单的提交，form=__default__ 只看内置询盘表单
    $form = trim((string)($_GET['form'] ?? ''));
    if ($form !== '') {
        if ($form === '__default__') { $where[] = "(form_id='' OR form_id IS NULL)"; }
        else { $where[] = 'form_id=?'; $params[] = $form; }
    }
    $sql = 'SELECT * FROM inquiries';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if ($q !== '') {
        $q = mb_strtolower($q);
        $rows = array_values(array_filter($rows, function ($r) use ($q) {
            $extra = '';
            if (!empty($r['form_data'])) {
                $fd = json_decode((string)$r['form_data'], true);
                if (is_array($fd)) $extra = implode(' ', array_map('strval', $fd));
            }
            return mb_strpos(mb_strtolower($r['name'].$r['phone'].$r['type'].$r['message'].$extra), $q) !== false;
        }));
    }
    ok(array_map('inquiry_row_to_api', $rows));

case preg_match('#^/admin/inquiries/([^/]+)$#', $path, $mm) && $method === 'PATCH':
    require_auth();
    $id = urldecode($mm[1]);
    $b = read_json_body();
    $status = $b['status'] ?? '';
    if (!in_array($status, STATUSES, true)) fail(400, '状态不合法');
    $stmt = $pdo->prepare('UPDATE inquiries SET status=?, updated_at=? WHERE id=?');
    $stmt->execute([$status, now_sql(), $id]);
    if ($stmt->rowCount() > 0) ok(inquiry_row_to_api(find_row('inquiries', $id)));
    // rowCount 可能为 0（状态未变），仍需确认存在
    $row = find_row('inquiries', $id);
    $row ? ok(inquiry_row_to_api($row)) : fail(404, '询盘不存在');

case preg_match('#^/admin/inquiries/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM inquiries WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '询盘不存在');

case $method === 'GET' && $path === '/admin/inquiries-export':
    require_auth();
    $label = ['new'=>'待处理','processing'=>'跟进中','done'=>'已完成'];
    $rows = [['提交时间','姓名','电话','需求类型','预算','留言','状态','来源']];
    foreach ($pdo->query('SELECT * FROM inquiries ORDER BY created_at DESC')->fetchAll() as $i) {
        $rows[] = [
            $i['created_at'] ? date('Y/m/d H:i:s', strtotime($i['created_at'])) : '',
            $i['name'],$i['phone'],$i['type'],$i['budget'],$i['message'],
            $label[$i['status']] ?? $i['status'], $i['source'],
        ];
    }
    $csv = "\xEF\xBB\xBF";
    foreach ($rows as $r) {
        $csv .= implode(',', array_map(fn($c) => '"' . str_replace('"', '""', csv_safe($c)) . '"', $r)) . "\r\n";
    }
    http_response_code(200);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inquiries-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    echo $csv; exit;

/* ---------------------------- 自定义表单 ---------------------------- */
case $method === 'GET' && $path === '/admin/custom-forms':
    require_auth();
    $rows = $pdo->query('SELECT * FROM custom_forms ORDER BY sort_order ASC, created_at ASC')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $a = custom_form_row_to_api($r);
        $st = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE form_id=?');
        $st->execute([$r['id']]);
        $a['count'] = (int)$st->fetchColumn();
        $out[] = $a;
    }
    ok($out);

case $method === 'POST' && $path === '/admin/custom-forms':
    require_auth();
    $b = read_json_body();
    $name = str_v($b['name'] ?? '', 80);
    if ($name === '') fail(400, '请填写表单名称');
    $fields = normalize_form_fields($b['fields'] ?? []);
    if (!$fields) fail(400, '请至少添加一个表单项');
    $id = strtolower(str_v($b['id'] ?? '', 60));
    $id = preg_replace('/[^a-z0-9_-]/', '', $id);
    if ($id === '') $id = 'form-' . substr(bin2hex(random_bytes(3)), 0, 5);
    $dup = $pdo->prepare('SELECT COUNT(*) FROM custom_forms WHERE id=?');
    $dup->execute([$id]);
    if ($dup->fetchColumn() > 0) fail(400, '标识「' . $id . '」已被占用');
    $order = (int)$pdo->query('SELECT COUNT(*) FROM custom_forms')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO custom_forms (id,name,fields,notice,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $id, $name, jencode($fields),
        str_v($b['notice'] ?? '', 300),
        array_key_exists('visible', $b) ? (!empty($b['visible']) ? 1 : 0) : 1,
        $order, now_sql(), now_sql(),
    ]);
    ok(custom_form_row_to_api(find_row('custom_forms', $id)));

case preg_match('#^/admin/custom-forms/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('custom_forms', $id);
    if (!$existing) fail(404, '表单不存在');
    $b = read_json_body();
    $name = str_v($b['name'] ?? ($existing['name'] ?? ''), 80);
    if ($name === '') fail(400, '请填写表单名称');
    $fields = array_key_exists('fields', $b)
        ? normalize_form_fields($b['fields'])
        : custom_form_row_to_api($existing)['fields'];
    if (!$fields) fail(400, '请至少保留一个表单项');
    $pdo->prepare('UPDATE custom_forms SET name=?,fields=?,notice=?,visible=?,sort_order=?,updated_at=? WHERE id=?')
        ->execute([
            $name, jencode($fields),
            str_v($b['notice'] ?? ($existing['notice'] ?? ''), 300),
            array_key_exists('visible', $b) ? (!empty($b['visible']) ? 1 : 0) : (int)$existing['visible'],
            isset($b['order']) && is_numeric($b['order']) ? (int)$b['order'] : (int)($existing['sort_order'] ?? 0),
            now_sql(), $id,
        ]);
    ok(custom_form_row_to_api(find_row('custom_forms', $id)));

case preg_match('#^/admin/custom-forms/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('custom_forms', $id);
    if (!$existing) fail(404, '表单不存在');
    $st = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE form_id=?');
    $st->execute([$id]);
    $used = (int)$st->fetchColumn();
    if ($used > 0) fail(409, '该表单已收到 ' . $used . ' 条提交，请先处理或停用后再删除');
    $pdo->prepare('DELETE FROM custom_forms WHERE id=?')->execute([$id]);
    ok(null);

/* ---------------------------- 站点设置 ---------------------------- */
case $method === 'GET' && $path === '/admin/settings':
    require_auth();
    $s = settings_row_to_api(setting_all());
    if ($s['mail']) {
        $s['mail']['pass'] = $s['mail']['pass'] ? '••••••••' : '';
        $s['mail']['hasPass'] = !empty($s['mail']['pass']);
    }
    ok($s);

case $method === 'PUT' && $path === '/admin/settings':
    require_auth();
    $b = read_json_body();
    $phone = preg_replace('/[\s-]/', '', str_v($b['phone'] ?? '', 20));
    if ($phone === '') fail(400, '请填写联系电话');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) fail(400, '电话格式不正确');
    $email = str_v($b['email'] ?? '', 80);
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail(400, '邮箱格式不正确');

    $prevMail = setting_all()['mail'];
    // 模板包不能因为「没传 template」就被清空 —— 那会让整站 404。
    // 没传或传了空值，一律保留当前值；要停用模板包请显式传 template="" 且带 confirmEmptyTemplate=1。
    $prevTpl = (string)(setting_all()['template'] ?? '');
    $rawTpl = isset($b['template']) ? trim((string)$b['template']) : null;
    if ($rawTpl === null || $rawTpl === '') {
        $nextTpl = $prevTpl;
    } elseif (!empty($b['confirmEmptyTemplate'])) {
        $nextTpl = '';
    } else {
        $nextTpl = preg_match('/^[a-z0-9_-]{1,60}$/i', $rawTpl) ? $rawTpl : $prevTpl;
    }
    // 模板包必须真实存在，否则保留原值（避免写进一个不存在的包名导致 404）
    if ($nextTpl !== '' && !is_dir(dirname(__DIR__) . '/templates/' . $nextTpl)) {
        $nextTpl = $prevTpl;
    }

    $next = [
        'site_name' => str_v($b['siteName'] ?? '', 40), 'company' => str_v($b['company'] ?? '', 60),
        'phone' => $phone, 'phone_display' => str_v($b['phoneDisplay'] ?? '', 30),
        'email' => $email, 'address' => str_v($b['address'] ?? '', 120), 'icp' => str_v($b['icp'] ?? '', 60),
        'hours' => str_v($b['hours'] ?? '', 60), 'wechat' => str_v($b['wechat'] ?? '', 40),
        'logo' => image_url_value($b['logo'] ?? ''), 'seo_title' => str_v($b['seoTitle'] ?? '', 200),
        'seo_description' => str_v($b['seoDescription'] ?? '', 400),
        'keywords' => str_v($b['keywords'] ?? '', 300),
        'copyright' => str_v($b['copyright'] ?? '', 200),
        'slogan' => str_v($b['slogan'] ?? '', 120),
        'template' => $nextTpl,
        'wechat_qr' => image_url_value($b['wechatQr'] ?? ''),
        'official_qr' => image_url_value($b['officialQr'] ?? ''),
    ];
    // 自定义标签：单独校验后落库（JSON）
    $customTags = normalize_custom_tags($b['customTags'] ?? null);
    $next['custom_tags'] = $customTags ? jencode($customTags) : null;
    $mail = normalize_mail($b['mail'] ?? null, $prevMail);
    if ($mail['enabled']) {
        if (!$mail['host']) fail(400, '启用邮件通知需填写 SMTP 服务器');
        if (!$mail['user']) fail(400, '启用邮件通知需填写发件邮箱');
        if (!$mail['pass']) fail(400, '启用邮件通知需填写授权码');
        $recipients = array_values(array_filter(array_map('trim', preg_split('/[,;，；]/', $mail['to']))));
        if (!$recipients) fail(400, '启用邮件通知需填写收件邮箱');
        foreach ($recipients as $e) if (!filter_var($e, FILTER_VALIDATE_EMAIL)) fail(400, '收件邮箱格式不正确');
    }
    $next['mail'] = jencode($mail);
    $sets = implode(',', array_map(fn($c) => "`$c`=?", array_keys($next)));
    $pdo->prepare("UPDATE settings SET $sets WHERE id=1")->execute(array_values($next));

    $returned = settings_row_to_api(setting_all());
    $returned['mail']['pass'] = $mail['pass'] ? '••••••••' : '';
    $returned['mail']['hasPass'] = !empty($mail['pass']);
    ok($returned);

case $method === 'POST' && $path === '/admin/mail/test':
    require_auth();
    $mail = setting_all()['mail'];
    if (!$mail || !$mail['host'] || !$mail['user'] || !$mail['pass'] || !$mail['to']) {
        fail(400, '请先完整配置并保存邮件通知设置');
    }
    try {
        $res = send_mail([
            'host'=>$mail['host'],'port'=>$mail['port'],'secure'=>$mail['secure'],
            'user'=>$mail['user'],'pass'=>$mail['pass'],'from'=>$mail['from'] ?: '微站官网通知','timeout'=>20,
        ], [
            'to'=>$mail['to'], 'subject'=>'【测试邮件】微站官网通知配置成功',
            'html'=>'<div style="font-family:Arial,sans-serif;padding:24px;color:#1d2839"><h2 style="font-size:18px">测试邮件发送成功</h2><p style="color:#5b6b82">如果你收到这封邮件，说明官网的询盘邮件通知已配置正确。</p><p style="font-size:12px;color:#93a2b8">发送时间：' . date('Y-m-d H:i:s') . '</p></div>',
        ]);
        ok(['to' => $mail['to']]);
    } catch (Throwable $e) {
        fail(500, '发送失败：' . $e->getMessage());
    }

/* ---------------------------- 图片上传 ---------------------------- */
case $method === 'POST' && $path === '/admin/uploads':
    require_auth();
    $b = read_json_body(UPLOAD_LIMIT);   // 图片以 base64 提交，单独放宽上限
    $dataUrl = (string)($b['data'] ?? '');
    if (!preg_match('#^data:(image/(?:png|jpeg|jpg|webp|gif));base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
        fail(400, '仅支持 JPG / PNG / WebP / GIF 图片');
    }
    $mime = $m[1] === 'image/jpg' ? 'image/jpeg' : $m[1];
    $buf = base64_decode(preg_replace('/\s/', '', $m[2]), true);
    if ($buf === false || strlen($buf) > MAX_IMAGE) fail(413, '图片不能超过 4MB');
    if (!looks_like_image($buf, $mime)) fail(400, '文件内容与图片格式不符');
    $rel = date('Y') . '/' . date('m');
    $dir = UPLOAD_DIR . '/' . $rel;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'][$mime];
    $name = uid_v('img') . '.' . $ext;
    file_put_contents($dir . '/' . $name, $buf);
    $url = '/uploads/' . $rel . '/' . $name;
    ok(['url' => $url, 'size' => strlen($buf)]);

/* ---------------------------- 栏目 ---------------------------- */
case $method === 'GET' && $path === '/admin/models':
    require_auth();
    $models = [];
    foreach (MODELS as $m) $models[] = ['id'=>$m['id'], 'name'=>$m['name'], 'desc'=>$m['desc'], 'admin'=>$m['admin'], 'builtin'=>true];
    foreach (content_types_all() as $r) {
        $a = content_type_row_to_api($r);
        $models[] = ['id'=>$a['id'], 'name'=>$a['name'], 'desc'=>'自定义内容模块', 'admin'=>'contents', 'builtin'=>false];
    }
    ok($models);

case $method === 'GET' && $path === '/admin/categories':
    require_auth();
    $rows = $pdo->query("SELECT * FROM categories ORDER BY (type='news') DESC, sort_order ASC")->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $a = category_row_to_api($r);
        $a['count'] = category_usage($r);
        $out[] = $a;
    }
    ok($out);

case $method === 'POST' && $path === '/admin/categories':
    require_auth();
    $b = read_json_body();
    $cat = normalize_category($b);
    if ($cat['name'] === '') fail(400, '请填写栏目名称');
    $sameCount = count_cats_of_type($cat['type']);
    if ($sameCount >= 20) fail(400, '栏目数量已达上限（20 个）');
    // 标识全局唯一（前台地址 /{标识}/ 不能有歧义）：留空自动生成编码，重名自动加后缀
    $cat['slug'] = unique_cat_slug($cat['slug'], '');
    $id = uid_v('cat');
    $stmt = $pdo->prepare('INSERT INTO categories (id,name,slug,type,parent_id,template,list_template,detail_template,nav_id,cover,description,custom_title,custom_desc,seo_title,seo_description,seo_keywords,visible,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$id,$cat['name'],$cat['slug'],$cat['type'],$cat['parent_id'],$cat['template'],$cat['list_template'],$cat['detail_template'],$cat['nav_id'],$cat['cover'],$cat['description'],$cat['custom_title'],$cat['custom_desc'],$cat['seo_title'],$cat['seo_description'],$cat['seo_keywords'],$cat['visible']?1:0,$sameCount]);

    // 新建栏目时可同时创建后台内容管理入口（自定义内容类型）
    $newType = null;
    if (!empty($b['createModule'])) {
        $newType = create_content_type([
            'name'       => str_v($b['moduleName'] ?? '', 60),
            'titleLabel' => str_v($b['moduleTitleLabel'] ?? '', 40),
            'icon'       => str_v($b['moduleIcon'] ?? 'blocks', 40),
            'catId'      => $id,
            'fields'     => $b['moduleFields'] ?? null,
            'id'         => str_v($b['moduleId'] ?? '', 60),
        ]);
        // 让这个栏目归属到新建的内容类型，内容才能挂到它下面
        $pdo->prepare('UPDATE categories SET type=? WHERE id=?')->execute([$newType['id'], $id]);
    }
    $out = category_row_to_api(find_row('categories', $id));
    if ($newType) $out['module'] = $newType;
    ok($out);

case preg_match('#^/admin/categories/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('categories', $id);
    if (!$existing) fail(404, '栏目不存在');
    $b = read_json_body();
    $next = normalize_category($b, $existing);
    if ($next['name'] === '') fail(400, '请填写栏目名称');
    if ($next['slug'] === '') $next['slug'] = $existing['slug'] ?: $existing['id'];
    // 类型可随时修改：内容按 cat 归属，改类型只影响前台「分类入口」，不会丢数据。
    // 换类型时排序号重置到新类型末尾，避免和同类型栏目撞车。
    if ((string)$next['type'] !== (string)$existing['type']) {
        $next['sort_order'] = count_cats_of_type((string)$next['type']);
    }
    // 标识全局唯一（忽略自身），冲突自动加后缀而不是直接拒绝
    $next['slug'] = unique_cat_slug($next['slug'], $id);
    $pdo->prepare('UPDATE categories SET name=?,slug=?,type=?,parent_id=?,template=?,list_template=?,detail_template=?,nav_id=?,cover=?,description=?,custom_title=?,custom_desc=?,seo_title=?,seo_description=?,seo_keywords=?,visible=?,sort_order=? WHERE id=?')
        ->execute([$next['name'],$next['slug'],$next['type'],$next['parent_id'],$next['template'],$next['list_template'],$next['detail_template'],$next['nav_id'],$next['cover'],$next['description'],$next['custom_title'],$next['custom_desc'],$next['seo_title'],$next['seo_description'],$next['seo_keywords'],$next['visible']?1:0,$next['sort_order'],$id]);
    // 专题栏目改名/换类型时，同步专题内容的标题
    if ($next['type'] === 'page') {
        $pdo->prepare('UPDATE pages SET title=? WHERE cat=?')->execute([$next['name'], $id]);
    }
    if ($next['type'] === 'news') {
        $pdo->prepare('UPDATE news SET cat_label=? WHERE cat=?')->execute([$next['name'], $id]);
    }
    if ($next['type'] === 'product') {
        $pdo->prepare('UPDATE products SET cat_label=? WHERE cat=?')->execute([$next['name'], $id]);
    }
    if (valid_type_id($next['type']) && content_type_by_id($next['type']) !== []) {
        $pdo->prepare('UPDATE contents SET cat_label=? WHERE cat=? AND type=?')->execute([$next['name'], $id, $next['type']]);
    }
    ok(category_row_to_api(find_row('categories', $id)));

case preg_match('#^/admin/categories/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $row = find_row('categories', $id);
    if (!$row) fail(404, '栏目不存在');
    $child = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE parent_id='" . addslashes($id) . "'")->fetchColumn();
    if ($child > 0) fail(409, '该栏目下还有 ' . $child . ' 个子栏目，请先移动或删除子栏目');

    // 识别「专属内容管理入口」：栏目 type 是自定义内容类型，
    // 且该类型的 cat_id 指向本栏目、又没有其他栏目共用 —— 删除栏目时连带删除入口与其下内容，
    // 避免侧边栏残留孤儿菜单（用户删了栏目/导航但「内容管理」菜单还在）。
    $linkedType = '';
    $typeId = (string)($row['type'] ?? '');
    if (valid_type_id($typeId)) {
        $ctRow = content_type_by_id($typeId);
        if ($ctRow !== [] && (string)($ctRow['cat_id'] ?? '') === $id) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE type=? AND id<>?');
            $st->execute([$typeId, $id]);
            if ((int)$st->fetchColumn() === 0) $linkedType = $typeId;
        }
    }

    if ($linkedType !== '') {
        // 专属入口：栏目下还有内容就不让删（内容不能随着一个栏目一起静默消失）；
        // 清空内容后再删，连带把侧边栏里这个「内容管理」入口一起移除。
        $used = category_usage($row);
        if ($used > 0) fail(409, '该栏目下还有 ' . $used . ' 条内容，请先删除这些内容再删栏目');
        $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM contents WHERE type=?')->execute([$linkedType]);
        $pdo->prepare('DELETE FROM content_types WHERE id=?')->execute([$linkedType]);
        $pdo->prepare("UPDATE navs SET cat_id='', module_id='', is_module=0 WHERE cat_id=? OR module_id=?")
            ->execute([$id, $linkedType]);
        ok(null);
    }

    // 普通栏目：有内容不能删，且同类至少保留一个栏目
    $used = category_usage($row);
    if ($used > 0) fail(409, '该栏目下还有 ' . $used . ' 项内容，请先移动到其他栏目再删除');
    $cnt = count_cats_of_type($row['type']);
    if ($cnt <= 1) fail(409, '至少需要保留一个栏目');
    $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
    ok(null);

/* --------------------- 专题内容（page 模型：一栏目一篇） --------------------- */
case $method === 'GET' && $path === '/admin/pages':
    require_auth();
    $rows = $pdo->query('SELECT * FROM pages ORDER BY sort_order ASC, id ASC')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $a = page_row_to_api($r);
        $cat = find_row('categories', $r['cat']);
        $a['catName'] = $cat ? $cat['name'] : '未关联栏目';
        $a['template'] = $cat ? ($cat['template'] ?: '') : '';
        $out[] = $a;
    }
    ok($out);

case $method === 'POST' && $path === '/admin/pages':
    require_auth();
    $b = read_json_body();
    $item = normalize_page_content($b);
    if ($item['cat'] === '') fail(400, '请先选择专题栏目（类型需为「专题模型」）');
    $dup = $pdo->prepare('SELECT COUNT(*) FROM pages WHERE cat=?');
    $dup->execute([$item['cat']]);
    if ((int)$dup->fetchColumn() > 0) fail(400, '该栏目已有专题内容，请直接编辑');
    $id = uid_v('pg');
    $order = (int)$pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO pages (id,nid,cat,slug,title,subtitle,summary,content,image,date,seo_title,seo_description,keywords,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$id,next_nid($pdo),$item['cat'],$item['slug'],$item['title'],$item['subtitle'],$item['summary'],$item['content'],$item['image'],$item['date'],$item['seoTitle'],$item['seoDescription'],$item['keywords'],$item['visible']?1:0,$order,now_sql(),now_sql()]);
    ok(page_row_to_api(find_row('pages', $id)));

case preg_match('#^/admin/pages/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('pages', $id);
    if (!$existing) fail(404, '专题内容不存在');
    $b = read_json_body();
    $item = normalize_page_content($b, $existing);
    if ($item['cat'] === '') fail(400, '请先选择专题栏目');
    $dup = $pdo->prepare('SELECT COUNT(*) FROM pages WHERE cat=? AND id<>?');
    $dup->execute([$item['cat'], $id]);
    if ((int)$dup->fetchColumn() > 0) fail(400, '该栏目已有专题内容');
    $pdo->prepare('UPDATE pages SET cat=?,slug=?,title=?,subtitle=?,summary=?,content=?,image=?,date=?,seo_title=?,seo_description=?,keywords=?,visible=?,updated_at=? WHERE id=?')
        ->execute([$item['cat'],$item['slug'],$item['title'],$item['subtitle'],$item['summary'],$item['content'],$item['image'],$item['date'],$item['seoTitle'],$item['seoDescription'],$item['keywords'],$item['visible']?1:0,now_sql(),$id]);
    ok(page_row_to_api(find_row('pages', $id)));

case preg_match('#^/admin/pages/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM pages WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '专题内容不存在');

/* --------------------- 自定义内容类型（后台管理入口） --------------------- */

case $method === 'GET' && $path === '/admin/content-types':
    require_auth();
    $out = [];
    foreach (content_types_all() as $r) {
        $a = content_type_row_to_api($r);
        $st = $pdo->prepare('SELECT COUNT(*) FROM contents WHERE type=?');
        $st->execute([$r['id']]);
        $a['count'] = (int)$st->fetchColumn();
        $out[] = $a;
    }
    ok($out);

case $method === 'POST' && $path === '/admin/content-types':
    require_auth();
    $b = read_json_body();
    ok(create_content_type($b));

case preg_match('#^/admin/content-types/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = content_type_by_id($id);
    if (!$existing) fail(404, '内容类型不存在');
    $b = read_json_body();
    $name = str_v($b['name'] ?? ($existing['name'] ?? ''), 60);
    if ($name === '') fail(400, '请填写管理入口名称');
    $titleLabel = str_v($b['titleLabel'] ?? ($existing['title_label'] ?? ''), 40);
    if ($titleLabel === '') $titleLabel = $name;
    $fields = parse_ct_fields($b['fields'] ?? null);
    if (!$fields) $fields = content_type_fields($existing);
    $pdo->prepare('UPDATE content_types SET name=?,title_label=?,icon=?,cat_id=?,fields=?,sort_order=?,visible=?,updated_at=? WHERE id=?')
        ->execute([
            $name, $titleLabel,
            str_v($b['icon'] ?? ($existing['icon'] ?? 'blocks'), 40),
            str_v($b['catId'] ?? ($existing['cat_id'] ?? ''), 60),
            jencode($fields),
            isset($b['order']) && is_numeric($b['order']) ? (int)$b['order'] : (int)($existing['sort_order'] ?? 0),
            array_key_exists('visible', $b) ? (!empty($b['visible']) ? 1 : 0) : (int)$existing['visible'],
            now_sql(), $id,
        ]);
    ok(content_type_row_to_api(find_row('content_types', $id)));

case preg_match('#^/admin/content-types/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = content_type_by_id($id);
    if (!$existing) fail(404, '内容类型不存在');
    $st = $pdo->prepare('SELECT COUNT(*) FROM contents WHERE type=?');
    $st->execute([$id]);
    $used = (int)$st->fetchColumn();
    if ($used > 0) fail(409, '该模块下还有 ' . $used . ' 项内容，请先清空后再删除');
    $pdo->prepare('DELETE FROM content_types WHERE id=?')->execute([$id]);
    ok(null);

/* --------------------- 自定义内容（统一表 contents） --------------------- */
/* 单条自定义内容（编辑页直接取整行） */
case preg_match('#^/admin/contents/([^/]+)$#', $path, $mm) && $method === 'GET':
    require_auth();
    $one = find_row('contents', urldecode($mm[1]));
    $one ? ok(content_row_to_api($one)) : fail(404, '内容不存在');

case $method === 'GET' && $path === '/admin/contents':
    require_auth();
    $type = strtolower((string)($_GET['type'] ?? ''));
    if (!valid_type_id($type)) fail(400, '内容类型不合法');
    $ct = content_type_by_id($type);
    if (!$ct) fail(404, '内容类型不存在');
    $where = ['type=?']; $bind = [$type];
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(title LIKE ? OR summary LIKE ?)';
        $bind[] = '%' . $q . '%'; $bind[] = '%' . $q . '%';
    }
    $cat = trim((string)($_GET['cat'] ?? ''));
    if ($cat !== '' && $cat !== 'all') { $where[] = 'cat=?'; $bind[] = $cat; }
    $wsql = implode(' AND ', $where);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $size = (int)($_GET['pageSize'] ?? 20);
    if ($size < 1) $size = 20; if ($size > 100) $size = 100;
    if (!isset($_GET['page'])) {
        $stmt = $pdo->prepare('SELECT * FROM contents WHERE ' . $wsql . ' ORDER BY sort_order ASC, created_at DESC');
        $stmt->execute($bind);
        ok(array_map('content_row_to_api', $stmt->fetchAll()));
    }
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM contents WHERE ' . $wsql);
    $cnt->execute($bind);
    $total = (int)$cnt->fetchColumn();
    $off = ($page - 1) * $size;
    $stmt = $pdo->prepare('SELECT * FROM contents WHERE ' . $wsql . ' ORDER BY sort_order ASC, created_at DESC LIMIT ' . $size . ' OFFSET ' . $off);
    $stmt->execute($bind);
    paged_ok($stmt->fetchAll(), $total, $page, $size, 'content_row_to_api');

case $method === 'POST' && $path === '/admin/contents':
    require_auth();
    $b = read_json_body();
    $type = strtolower(str_v($b['type'] ?? '', 60));
    $ct = content_type_by_id($type);
    if (!$ct) fail(400, '内容类型不存在');
    $item = normalize_content($b, $ct);
    if ($item['title'] === '') fail(400, '请填写标题');
    $id = uid_v('ct');
    $st = $pdo->prepare('SELECT COUNT(*) FROM contents WHERE type=?');
    $st->execute([$type]);
    $order = (int)$st->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO contents (id,nid,type,title,mono,cover,image,cat,cat_label,price,unit,summary,intro,body,body_html,points,seo_title,seo_description,seo_keywords,published,featured,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$id,next_nid($pdo),$type,$item['title'],$item['mono'],$item['cover'],$item['image'],$item['cat'],$item['cat_label'],
        $item['price'],$item['unit'],$item['summary'],$item['intro'],
        jencode($item['body']),$item['body_html'],jencode($item['points']),
        $item['seo_title'],$item['seo_description'],$item['seo_keywords'],
        $item['published']?1:0,$item['featured']?1:0,$order,now_sql(),now_sql()]);
    ok(content_row_to_api(find_row('contents', $id)));

case preg_match('#^/admin/contents/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('contents', $id);
    if (!$existing) fail(404, '内容不存在');
    $ct = content_type_by_id((string)$existing['type']);
    if (!$ct) fail(400, '内容类型不存在');
    $b = read_json_body();
    $item = normalize_content($b, $ct, $existing);
    if ($item['title'] === '') fail(400, '请填写标题');
    $pdo->prepare('UPDATE contents SET title=?,mono=?,cover=?,image=?,cat=?,cat_label=?,price=?,unit=?,summary=?,intro=?,body=?,body_html=?,points=?,seo_title=?,seo_description=?,seo_keywords=?,published=?,featured=?,updated_at=? WHERE id=?')
        ->execute([$item['title'],$item['mono'],$item['cover'],$item['image'],$item['cat'],$item['cat_label'],
            $item['price'],$item['unit'],$item['summary'],$item['intro'],
            jencode($item['body']),$item['body_html'],jencode($item['points']),
            $item['seo_title'],$item['seo_description'],$item['seo_keywords'],
            $item['published']?1:0,$item['featured']?1:0,now_sql(),$id]);
    ok(content_row_to_api(find_row('contents', $id)));

case preg_match('#^/admin/contents/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $pdo->prepare('DELETE FROM contents WHERE id=?')->execute([$id]);
    $pdo->rowCount() > 0 ? ok(null) : fail(404, '内容不存在');

case $method === 'POST' && $path === '/admin/contents/batch':
    require_auth();
    $b = read_json_body();
    $ids = [];
    foreach ((array)($b['ids'] ?? []) as $v) { $v = trim((string)$v); if ($v !== '') $ids[] = $v; }
    if (!$ids) fail(400, '未选择内容');
    if (count($ids) > 200) fail(400, '单次最多操作 200 项');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $act = (string)($b['action'] ?? '');
    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM contents WHERE id IN (' . $ph . ')')->execute($ids);
    } elseif ($act === 'publish' || $act === 'unpublish') {
        $pdo->prepare('UPDATE contents SET published=?, updated_at=? WHERE id IN (' . $ph . ')')
            ->execute([$act === 'publish' ? 1 : 0, now_sql(), ...$ids]);
    } elseif ($act === 'feature' || $act === 'unfeature') {
        $pdo->prepare('UPDATE contents SET featured=?, updated_at=? WHERE id IN (' . $ph . ')')
            ->execute([$act === 'feature' ? 1 : 0, now_sql(), ...$ids]);
    } else {
        fail(400, '操作不合法');
    }
    ok(['affected' => count($ids)]);

/* ---------------------------- 友情链接 ---------------------------- */
case $method === 'GET' && $path === '/admin/links':
    require_auth();
    $rows = $pdo->query('SELECT * FROM friend_links ORDER BY sort_order ASC, name ASC')->fetchAll();
    ok(array_map('link_row_to_api', $rows));

case $method === 'POST' && $path === '/admin/links':
    require_auth();
    $b = read_json_body();
    $item = normalize_link($b);
    if ($item['name'] === '') fail(400, '请填写站点名称');
    if (!is_http_url($item['url'])) fail(400, '请填写以 http:// 或 https:// 开头的链接地址');
    $count = (int)$pdo->query('SELECT COUNT(*) FROM friend_links')->fetchColumn();
    if ($count >= 60) fail(400, '友情链接数量已达上限（60 条）');
    $id = uid_v('link');
    $stmt = $pdo->prepare('INSERT INTO friend_links (id,name,url,descr,logo,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$id,$item['name'],$item['url'],$item['descr'],$item['logo'],$item['visible']?1:0,$count,now_sql(),now_sql()]);
    ok(link_row_to_api(find_row('friend_links', $id)));

case preg_match('#^/admin/links/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('friend_links', $id);
    if (!$existing) fail(404, '友情链接不存在');
    $b = read_json_body();
    $next = normalize_link($b, $existing);
    if ($next['name'] === '') fail(400, '请填写站点名称');
    if (!is_http_url($next['url'])) fail(400, '请填写以 http:// 或 https:// 开头的链接地址');
    $pdo->prepare('UPDATE friend_links SET name=?,url=?,descr=?,logo=?,visible=?,sort_order=?,updated_at=? WHERE id=?')
        ->execute([$next['name'],$next['url'],$next['descr'],$next['logo'],$next['visible']?1:0,$next['sort_order'],now_sql(),$id]);
    ok(link_row_to_api(find_row('friend_links', $id)));

case preg_match('#^/admin/links/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    $stmt = $pdo->prepare('DELETE FROM friend_links WHERE id=?'); $stmt->execute([$id]);
    $stmt->rowCount() > 0 ? ok(null) : fail(404, '友情链接不存在');

/* ---------------------------- 导航与栏目 ---------------------------- */
case $method === 'GET' && $path === '/admin/navs':
    require_auth();
    $rows = $pdo->query('SELECT * FROM navs ORDER BY parent_id ASC, sort_order ASC, id ASC')->fetchAll();
    ok(array_map('nav_row_to_api', $rows));

case $method === 'POST' && $path === '/admin/navs':
    require_auth();
    $b = read_json_body();
    // 「＋ 新建内容模型」：先建模型，再让导航指向它（模型会出现在左侧「内容」里）
    if ((string)($b['model'] ?? '') === '__new__') {
        $b['model'] = nav_create_model($b);
    }
    $nav = normalize_nav($b);
    if ($nav['name'] === '') fail(400, '请填写名称');
    // 只有「仅链接」必须填地址；栏目型导航的地址由栏目标识自动生成 /{标识}/
    if ($nav['model'] === 'link' && $nav['url'] === '') fail(400, '请填写链接地址');
    $count = (int)$pdo->query('SELECT COUNT(*) FROM navs')->fetchColumn();
    if ($count >= 100) fail(400, '导航项已达上限（100 条）');
    $id = uid_v('nav');
    $pdo->prepare('INSERT INTO navs (id,name,url,target,parent_id,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$id, $nav['name'], $nav['url'], $nav['target'], $nav['parent'], $nav['visible'] ? 1 : 0, $count, now_sql(), now_sql()]);

    // 新建导航栏目：按内容模型自动建栏目 / 专题 / 内容入口
    $extra = nav_sync_model($id, $nav, $b);
    $out = nav_row_to_api(find_row('navs', $id));
    $out['linked'] = $extra;
    ok($out);

case preg_match('#^/admin/navs/([^/]+)$#', $path, $mm) && $method === 'PUT':
    require_auth();
    $id = urldecode($mm[1]);
    $existing = find_row('navs', $id);
    if (!$existing) fail(404, '导航项不存在');
    $b = read_json_body();
    if ((string)($b['model'] ?? '') === '__new__') {
        $b['model'] = nav_create_model($b);
    }
    $nav = normalize_nav($b, $existing);
    if ($nav['name'] === '') fail(400, '请填写名称');
    // 只有「仅链接」必须填地址；栏目型导航的地址由栏目标识自动生成 /{标识}/
    if ($nav['model'] === 'link' && $nav['url'] === '') fail(400, '请填写链接地址');
    if ($nav['parent'] === $id) $nav['parent'] = '';
    $pdo->prepare('UPDATE navs SET name=?,url=?,target=?,parent_id=?,visible=?,sort_order=?,updated_at=? WHERE id=?')
        ->execute([$nav['name'], $nav['url'], $nav['target'], $nav['parent'], $nav['visible'] ? 1 : 0, $nav['sort_order'], now_sql(), $id]);

    // 同步内容模型：改模型时清理旧关联并重建；同名模型时更新栏目 / 专题标题
    $extra = nav_sync_model($id, $nav, $b, $existing);
    if ($nav['model'] === 'page' && $extra['pageId'] !== '') {
        $pdo->prepare('UPDATE pages SET title=? WHERE id=?')->execute([$nav['name'], $extra['pageId']]);
    }
    $out = nav_row_to_api(find_row('navs', $id));
    $out['linked'] = $extra;
    ok($out);

case preg_match('#^/admin/navs/([^/]+)$#', $path, $mm) && $method === 'DELETE':
    require_auth();
    $id = urldecode($mm[1]);
    // 删父级时一并删掉它的子项，避免前台出现孤儿导航
    $kids = $pdo->prepare('SELECT id FROM navs WHERE parent_id=?');
    $kids->execute([$id]);
    $kill = array_merge([$id], $kids->fetchAll(PDO::FETCH_COLUMN));
    $in = implode(',', array_fill(0, count($kill), '?'));
    $st = $pdo->prepare('SELECT id,cat_id,model FROM navs WHERE id IN (' . $in . ')');
    $st->execute($kill);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) fail(404, '导航项不存在');

    // ① 先检测：栏目下还有内容就不让删（专题模型例外，那篇专题本就属于这条导航）
    $block = nav_delete_blockers($rows);
    if ($block !== '') fail(409, $block);

    // ② 确认没内容，才删导航，并清掉专属栏目与左侧「内容」里的入口
    $cleaned = [];
    foreach ($rows as $nr) {
        $m = (string)($nr['model'] ?? 'link');
        if ($m === '' && (string)($nr['cat_id'] ?? '') !== '') $m = 'news'; // 老数据兜底
        $one = nav_purge_linked((string)$nr['id'], (string)($nr['cat_id'] ?? ''), $m, $kill);
        if ($one !== []) $cleaned[] = $one;
    }
    $stmt = $pdo->prepare('DELETE FROM navs WHERE id IN (' . $in . ')'); $stmt->execute($kill);
    $stmt->rowCount() > 0 ? ok($cleaned) : fail(404, '导航项不存在');

/* ---------------------------- 模板包 ---------------------------- */
case $method === 'GET' && $path === '/admin/templates':
    require_auth();
    $dir = dirname(__DIR__) . '/templates';
    $list = [];
    $curFiles = [];
    $curPack = (string)(setting_all()['template'] ?? '');
    foreach ((array)@scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        $path = $dir . '/' . $name;
        if (!is_dir($path)) continue;
        $pages = array_values(array_filter((array)@scandir($path), fn($f) => str_ends_with($f, '.html')));
        // 可被栏目选用的页面模板（排除 _head/_foot 这类片段）
        $usable = array_values(array_filter($pages, fn($f) => $f[0] !== '_'));
        if ($name === $curPack) $curFiles = $usable;
        $list[] = [
            'name' => $name,
            'pages' => count($pages),
            'files' => $usable,
            'updatedAt' => date('Y-m-d H:i', (int)@filemtime($path)),
            'current' => $name === $curPack,
        ];
    }
    ok(['list' => $list, 'current' => $curPack, 'files' => $curFiles, 'cacheDir' => 'runtime/tpl']);

case $method === 'POST' && $path === '/admin/templates/switch':
    require_auth();
    $b = read_json_body();
    $name = (string)($b['name'] ?? '');
    $dir = dirname(__DIR__) . '/templates';
    if ($name !== '') {
        if (!preg_match('/^[a-z0-9_-]+$/i', $name) || !is_dir($dir . '/' . $name)) fail(400, '模板包不存在');
    }
    $pdo->prepare('UPDATE settings SET template=? WHERE id=1')->execute([$name]);
    require_once __DIR__ . '/lib/tpl.php';
    wz_clear_cache();
    ok(['template' => $name]);

case $method === 'POST' && $path === '/admin/cache/clear':
    require_auth();
    require_once __DIR__ . '/lib/tpl.php';
    $n = wz_clear_cache();
    ok(['removed' => $n]);

/* ---------------------------- 自定义标签 ---------------------------- */
case $method === 'GET' && $path === '/admin/custom-tags':
    require_auth();
    ok(['list' => custom_tags_from_row(setting_all())]);

case $method === 'PUT' && $path === '/admin/custom-tags':
    require_auth();
    $b = read_json_body();
    $tags = normalize_custom_tags($b['list'] ?? null);
    $pdo->prepare('UPDATE settings SET custom_tags=? WHERE id=1')
        ->execute([$tags ? jencode($tags) : null]);
    ok(['list' => custom_tags_from_row(setting_all())]);

default:
    fail(404, '接口不存在');
}

/* ==================================================================
 *  业务函数
 * ================================================================== */
function normalize_case(array $b, ?array $base = null): array {
    global $pdo;
    $cats = $pdo->query("SELECT id FROM categories WHERE type='case' ORDER BY sort_order ASC")->fetchAll();
    $ids = array_column($cats, 'id');
    $wanted = str_v($b['cat'] ?? '', 60);
    $cat = in_array($wanted, $ids, true) ? $wanted : ($ids[0] ?? '');
    return [
        'cat' => $cat,
        'title' => str_v($b['title'] ?? '', 120),
        'mono' => mb_strtoupper(str_v($b['mono'] ?? '', 20)),
        'cover' => in_array($b['cover'] ?? '', COVERS, true) ? $b['cover'] : 'cv-1',
        'image' => image_url_value($b['image'] ?? ''),
        'tag' => str_v($b['tag'] ?? '', 20) ?: '企业官网',
        'type' => str_v($b['type'] ?? '', 20) ?: '企业官网',
        'date' => is_date_v($b['date'] ?? '') ? $b['date'] : date('Y-m-d'),
        'summary' => str_v($b['summary'] ?? '', 200),
        'intro' => str_v($b['intro'] ?? '', 800),
        'body' => list_v($b['body'] ?? [], 20, 1200),
        'bodyHtml' => mb_substr(sanitize_rich_html($b['bodyHtml'] ?? ''), 0, 60000),
        'points' => list_v($b['points'] ?? [], 12, 160),
        'tags' => list_v($b['tags'] ?? [], 8, 20),
        'seoTitle' => str_v($b['seoTitle'] ?? ($base['seo_title'] ?? ''), 300),
        'seoDescription' => str_v($b['seoDescription'] ?? ($base['seo_description'] ?? ''), 600),
        'seoKeywords' => str_v($b['seoKeywords'] ?? ($base['seo_keywords'] ?? ''), 300),
        'published' => ($b['published'] ?? true) !== false,
        'featured' => !empty($b['featured']),
    ];
}
function normalize_news(array $b, ?array $base = null): array {
    global $pdo;
    $cats = $pdo->query("SELECT id,name FROM categories WHERE type='news' ORDER BY sort_order ASC")->fetchAll();
    $wanted = str_v($b['cat'] ?? '', 30);
    $found = false;
    foreach ($cats as $c) if ($c['id'] === $wanted) $found = true;
    if ($found) $cat = $wanted;
    elseif ($cats) $cat = $cats[0]['id'];
    else $cat = $base['cat'] ?? 'dongtai';
    $catLabel = $base['cat_label'] ?? CATS[$cat] ?? '微站动态';
    foreach ($cats as $c) if ($c['id'] === $cat) { $catLabel = $c['name']; break; }
    return [
        'title' => str_v($b['title'] ?? '', 120),
        'mono' => mb_strtoupper(str_v($b['mono'] ?? '', 20)),
        'image' => image_url_value($b['image'] ?? ''),
        'cat' => $cat, 'catLabel' => $catLabel,
        'date' => is_date_v($b['date'] ?? '') ? $b['date'] : date('Y-m-d'),
        'summary' => str_v($b['summary'] ?? '', 200),
        'intro' => str_v($b['intro'] ?? '', 800),
        'body' => list_v($b['body'] ?? [], 30, 1500),
        'bodyHtml' => mb_substr(sanitize_rich_html($b['bodyHtml'] ?? ''), 0, 60000),
        'points' => list_v($b['points'] ?? [], 12, 200),
        'seoTitle' => str_v($b['seoTitle'] ?? ($base['seo_title'] ?? ''), 300),
        'seoDescription' => str_v($b['seoDescription'] ?? ($base['seo_description'] ?? ''), 600),
        'seoKeywords' => str_v($b['seoKeywords'] ?? ($base['seo_keywords'] ?? ''), 300),
        'published' => ($b['published'] ?? true) !== false,
    ];
}
function normalize_product(array $b, ?array $base = null): array {
    global $pdo;
    $cats = $pdo->query("SELECT id,name FROM categories WHERE type='product' ORDER BY sort_order ASC")->fetchAll();
    $wanted = str_v($b['cat'] ?? '', 30);
    $found = false;
    foreach ($cats as $c) if ($c['id'] === $wanted) $found = true;
    if ($found) $cat = $wanted;
    elseif ($cats) $cat = $cats[0]['id'];
    else $cat = $base['cat'] ?? '';
    $catLabel = $base['cat_label'] ?? '';
    foreach ($cats as $c) if ($c['id'] === $cat) { $catLabel = $c['name']; break; }
    return [
        'title' => str_v($b['title'] ?? '', 120),
        'mono' => mb_strtoupper(str_v($b['mono'] ?? '', 20)),
        'cover' => in_array($b['cover'] ?? '', COVERS, true) ? $b['cover'] : ($base['cover'] ?? 'cv-1'),
        'image' => image_url_value($b['image'] ?? ''),
        'cat' => $cat, 'catLabel' => $catLabel,
        'price' => str_v($b['price'] ?? '', 40),
        'unit' => str_v($b['unit'] ?? '', 20),
        'summary' => str_v($b['summary'] ?? '', 200),
        'intro' => str_v($b['intro'] ?? '', 800),
        'body' => list_v($b['body'] ?? [], 30, 1500),
        'bodyHtml' => mb_substr(sanitize_rich_html($b['bodyHtml'] ?? ''), 0, 60000),
        'points' => list_v($b['points'] ?? [], 12, 200),
        'seoTitle' => str_v($b['seoTitle'] ?? ($base['seo_title'] ?? ''), 300),
        'seoDescription' => str_v($b['seoDescription'] ?? ($base['seo_description'] ?? ''), 600),
        'seoKeywords' => str_v($b['seoKeywords'] ?? ($base['seo_keywords'] ?? ''), 300),
        'published' => ($b['published'] ?? true) !== false,
        'featured' => array_key_exists('featured', $b) ? !empty($b['featured']) : (bool)($base['featured'] ?? false),
    ];
}
function normalize_mail($v, ?array $existing): array {
    $src = is_array($v) ? $v : [];
    $prev = is_array($existing) ? $existing : [];
    $submitted = str_v($src['pass'] ?? '', 200);
    $pass = ($submitted === '' || $submitted === '••••••••') ? str_v($prev['pass'] ?? '', 200) : $submitted;
    $port = (int)($src['port'] ?? 0) ?: 465;
    $secure = in_array($src['secure'] ?? '', ['ssl','starttls','none'], true) ? $src['secure'] : 'ssl';
    return [
        'enabled' => !empty($src['enabled']),
        'host' => str_v($src['host'] ?? '', 120),
        'port' => ($port > 0 && $port <= 65535) ? $port : 465,
        'secure' => $secure,
        'user' => str_v($src['user'] ?? '', 120),
        'pass' => $pass,
        'from' => str_v($src['from'] ?? '', 60) ?: '微站官网通知',
        'to' => str_v($src['to'] ?? '', 300),
        'onNewOnly' => !isset($src['onNewOnly']) ? true : !empty($src['onNewOnly']),
    ];
}
function category_usage(array $cat): int {
    global $pdo;
    if ($cat['type'] === 'news') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM news WHERE cat=?');
        $stmt->execute([$cat['id']]);
        return (int)$stmt->fetchColumn();
    }
    if ($cat['type'] === 'product') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE cat=?');
        $stmt->execute([$cat['id']]);
        return (int)$stmt->fetchColumn();
    }
    // 自定义内容类型：统计 contents 表
    if (valid_type_id((string)$cat['type']) && content_type_by_id((string)$cat['type']) !== []) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM contents WHERE cat=? AND type=?');
        $stmt->execute([$cat['id'], $cat['type']]);
        return (int)$stmt->fetchColumn();
    }
    // 专题模型：一个栏目一篇，统计 pages 表
    if ($cat['type'] === 'page') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM pages WHERE cat=?');
        $stmt->execute([$cat['id']]);
        return (int)$stmt->fetchColumn();
    }
    // 案例分类：统计 cases 表
    if ($cat['type'] === 'case') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM cases WHERE cat=?');
        $stmt->execute([$cat['id']]);
        return (int)$stmt->fetchColumn();
    }
    return 0;
}
/** 模板文件名是否可用：必须存在于当前启用的模板包内，防目录穿越与拼错 */
function tpl_file_ok(string $f): bool {
    if ($f === '' || !preg_match('/^[a-z0-9_\-]+\.html$/i', $f)) return false;
    $pack = (string)(setting_all()['template'] ?? '');
    if ($pack === '') return false;
    return is_file(dirname(__DIR__) . '/templates/' . $pack . '/' . $f);
}

function normalize_category(array $b, ?array $base = null): array {
    $c = $base ?: [];
    $c['name'] = str_v($b['name'] ?? '', 20);
    if (!$base || in_array($b['type'] ?? '', CAT_TYPES, true) || valid_type_id((string)($b['type'] ?? ''))) {
        $want = (string)($b['type'] ?? '');
        // 内置类型（news / case / product）或已登记的自定义内容类型都允许
        $ok = in_array($want, CAT_TYPES, true)
            || (valid_type_id($want) && content_type_by_id($want) !== []);
        $c['type'] = $ok ? $want : ($base['type'] ?? 'news');
    }
    $slug = strtolower(str_v($b['slug'] ?? '', 30));
    $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
    $c['slug'] = $slug ?: ($base['slug'] ?? ($base['id'] ?? ''));
    // 父栏目：禁止把自身或不存在/非法的栏目设为父级
    $parent = str_v($b['parentId'] ?? ($base['parent_id'] ?? ''), 60);
    if ($parent !== '' && ($parent === ($base['id'] ?? '') || find_row('categories', $parent) === [])) $parent = '';
    $c['parent_id'] = $parent;
    // 前台模板：专题模板 template、列表页模板 list_template、详情页模板 detail_template
    // 三者都只允许模板包内已存在的 html 文件名，防目录穿越
    foreach (['template' => 'template', 'list_template' => 'listTemplate', 'detail_template' => 'detailTemplate'] as $col => $key) {
        $tpl = str_v($b[$key] ?? ($base[$col] ?? ''), 80);
        $c[$col] = tpl_file_ok($tpl) ? $tpl : '';
    }
    $c['cover'] = in_array($b['cover'] ?? '', COVERS, true) ? $b['cover'] : ($base['cover'] ?? 'cv-1');
    $c['description'] = str_v($b['description'] ?? ($base['description'] ?? ''), 200);
    // 栏目自定义标题 / 描述：只给前台通用模板输出用，不参与 SEO
    $c['custom_title'] = str_v($b['customTitle'] ?? ($base['custom_title'] ?? ''), 200);
    $c['custom_desc'] = str_v($b['customDesc'] ?? ($base['custom_desc'] ?? ''), 600);
    // 栏目独立 SEO：留空表示跟随栏目名 / 简介
    $c['seo_title'] = str_v($b['seoTitle'] ?? ($base['seo_title'] ?? ''), 300);
    $c['seo_description'] = str_v($b['seoDescription'] ?? ($base['seo_description'] ?? ''), 600);
    $c['seo_keywords'] = str_v($b['seoKeywords'] ?? ($base['seo_keywords'] ?? ''), 300);
    $c['visible'] = ($b['visible'] ?? true) !== false;
    // 关联的前台导航（导航与栏目打通）
    $navId = str_v($b['navId'] ?? ($base['nav_id'] ?? ''), 60);
    if ($navId !== '' && find_row('navs', $navId) === []) $navId = '';
    $c['nav_id'] = $navId;
    if (isset($b['order']) && is_numeric($b['order'])) $c['sort_order'] = (int)$b['order'];
    return $c;
}
/** 友链地址校验：只放行 http/https，并拒绝 https://good.com@evil.com 这类钓鱼写法 */
function is_http_url(string $url): bool {
    if ($url === '' || strlen($url) > 300) return false;
    if (!preg_match('#^https?://#i', $url)) return false;
    $p = parse_url($url);
    if (!$p || empty($p['host'])) return false;
    if (isset($p['user']) || isset($p['pass'])) return false;
    if (!preg_match('#^[a-z0-9]([a-z0-9.-]*[a-z0-9])?\.[a-z]{2,}$#i', $p['host'])) return false;
    return in_array(strtolower((string)($p['scheme'] ?? '')), ['http', 'https'], true);
}
function normalize_link(array $b, ?array $base = null): array {
    $out = $base ?: [];
    $out['name'] = str_v($b['name'] ?? '', 40);
    $url = str_v($b['url'] ?? '', 300);
    // 只填域名时自动补 https://，避免后台存下相对地址
    if ($url !== '' && !preg_match('#^https?://#i', $url) && preg_match('~^[\w.-]+\.[a-z]{2,}([/?#].*)?$~i', $url)) {
        $url = 'https://' . $url;
    }
    $out['url'] = $url;
    $out['descr'] = str_v($b['desc'] ?? $b['descr'] ?? '', 100);
    $out['logo'] = image_url_value($b['logo'] ?? '');
    $out['visible'] = ($b['visible'] ?? true) !== false;
    if (isset($b['order']) && is_numeric($b['order'])) $out['sort_order'] = (int)$b['order'];
    return $out;
}
/** 导航项：只允许站内相对地址或 http(s)/mailto/tel/锚点，杜绝 javascript: 伪协议 */
function normalize_nav(array $b, ?array $base = null): array {
    $out = $base ?: [];
    $out['name'] = str_v($b['name'] ?? '', 30);
    $url = str_v($b['url'] ?? '', 300);
    if ($url !== '' && preg_match('/^\s*(javascript|data|vbscript):/i', $url)) $url = '';
    $out['url'] = $url;
    $out['target'] = ($b['target'] ?? '') === '_blank' ? '_blank' : '_self';
    $out['parent'] = str_v($b['parent'] ?? '', 60);
    // 内容模型：仅链接 link / news / case / product / page / 自定义内容类型 id
    $out['model'] = strtolower(str_v($b['model'] ?? ($out['model'] ?? 'link'), 60));
    if ($out['model'] === '') $out['model'] = 'link';
    $out['slug'] = strtolower(preg_replace('/[^a-z0-9-]/', '', str_v($b['slug'] ?? ($out['slug'] ?? ''), 60)));
    // 栏目独立 SEO（跟着导航一起编辑，落库到关联的 categories 行）
    $out['seo_title'] = str_v($b['seoTitle'] ?? ($out['seo_title'] ?? ''), 300);
    $out['seo_description'] = str_v($b['seoDescription'] ?? ($out['seo_description'] ?? ''), 600);
    $out['seo_keywords'] = str_v($b['seoKeywords'] ?? ($out['seo_keywords'] ?? ''), 300);
    // 栏目自定义标题 / 描述（前台通用模板输出用，与 SEO 分开）
    $out['custom_title'] = str_v($b['customTitle'] ?? ($out['custom_title'] ?? ''), 200);
    $out['custom_desc'] = str_v($b['customDesc'] ?? ($out['custom_desc'] ?? ''), 600);
    // 前台模板：专题模板 / 列表页模板 / 详情页模板（留空=跟随模型默认）
    foreach (['template' => 'template', 'list_template' => 'listTemplate', 'detail_template' => 'detailTemplate'] as $col => $key) {
        $v = str_v($b[$key] ?? ($out[$col] ?? ''), 80);
        $out[$col] = tpl_file_ok($v) ? $v : '';
    }
    $out['visible'] = ($b['visible'] ?? true) !== false;
    if (isset($b['order']) && is_numeric($b['order'])) $out['sort_order'] = (int)$b['order'];
    elseif (!$base) $out['sort_order'] = 0;
    return $out;
}

/**
 * 删除导航前的体检：栏目下还有内容就返回一句人话，返回 '' 表示可以删。
 * 专题模型（page）不检查——一个栏目就一篇专题，它跟着导航一起走。
 */
function nav_delete_blockers(array $rows): string {
    $hits = [];
    foreach ($rows as $nr) {
        $model = (string)($nr['model'] ?? 'link');
        $catId = (string)($nr['cat_id'] ?? '');
        if ($model === '' && $catId !== '') $model = 'news'; // 老数据兜底
        if ($model === 'link' || $model === 'page' || $catId === '') continue;
        $cat = find_row('categories', $catId);
        if (!$cat) continue;
        $n = category_usage($cat);
        if ($n > 0) $hits[] = '「' . (string)$cat['name'] . '」下还有 ' . $n . ' 条内容';
    }
    if (!$hits) return '';
    return implode('；', $hits) . '，不能删除。请先到左侧「内容」里删除这些内容（或把它们移动到其他栏目），再来删这个栏目。';
}

/**
 * 删除导航时联动清理它专属的栏目 / 内容入口。
 * 调用前必须已确认栏目下没有内容（nav_delete_blockers）。
 * 若还有别的导航指着同一个栏目，只脱钩不删（避免把别人的栏目一起带走）。
 * @return array 清理说明，[ 'catName'=>..., 'model'=>..., 'action'=>'deleted|unhook' ]；无关联返回 []
 */
function nav_purge_linked(string $navId, string $catId, string $model, array $killNavIds): array {
    global $pdo;
    if ($catId === '') return [];
    $cat = find_row('categories', $catId);
    if (!$cat) return [];
    $info = ['catName' => (string)$cat['name'], 'model' => $model];

    // 除本次要删的导航外，还有别的导航指着这个栏目 → 只脱钩，栏目留给它
    $in = implode(',', array_fill(0, count($killNavIds), '?'));
    $st = $pdo->prepare('SELECT COUNT(*) FROM navs WHERE cat_id=? AND id NOT IN (' . $in . ')');
    $st->execute(array_merge([$catId], $killNavIds));
    if ((int)$st->fetchColumn() > 0) {
        $pdo->prepare("UPDATE categories SET nav_id='' WHERE id=?")->execute([$catId]);
        $info['action'] = 'unhook';
        return $info;
    }

    $typeId = (string)($cat['type'] ?? '');
    // 专题模型：那篇专题是这条导航生成的，跟着一起删
    if ($model === 'page' || $typeId === 'page') {
        $pdo->prepare('DELETE FROM pages WHERE cat=?')->execute([$catId]);
    }
    // 子栏目上提为一级，别留孤儿栏目（前台栏目树会丢节点）
    $pdo->prepare("UPDATE categories SET parent_id='' WHERE parent_id=?")->execute([$catId]);
    $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$catId]);

    // 自定义内容模型：已经没有栏目在用它了 → 连左侧「内容」里的入口一起删
    if (valid_type_id($typeId) && content_type_by_id($typeId) !== []) {
        $left = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE type=?');
        $left->execute([$typeId]);
        $usedByNav = $pdo->prepare('SELECT COUNT(*) FROM navs WHERE model=? AND id NOT IN (' . $in . ')');
        $usedByNav->execute(array_merge([$typeId], $killNavIds));
        if ((int)$left->fetchColumn() === 0 && (int)$usedByNav->fetchColumn() === 0) {
            $pdo->prepare('DELETE FROM contents WHERE type=?')->execute([$typeId]);
            $pdo->prepare('DELETE FROM content_types WHERE id=?')->execute([$typeId]);
        } else {
            // 还有栏目/导航在用：只把指向本栏目的关联清掉
            $pdo->prepare("UPDATE content_types SET cat_id='' WHERE id=? AND cat_id=?")->execute([$typeId, $catId]);
        }
    }
    $info['action'] = 'deleted';
    return $info;
}

/**
 * 编辑导航换了内容模型时，清理旧栏目关联。
 * 只在「该栏目确由本导航创建、且无其它栏目共用同一模型」时联动清理，避免误删共享数据；
 * 旧栏目里还有内容时一律只脱钩（内容不能因为改了个下拉框就消失）。
 */
function nav_drop_linked(int|string $navId, string $catId, string $model): void {
    global $pdo;
    if ($catId === '') return;
    $cat = find_row('categories', $catId);
    if (!$cat || (string)($cat['nav_id'] ?? '') !== (string)$navId) return;

    // 栏目里已经有内容（典型：编辑老导航时复用了库里原有的栏目）→ 只脱钩，保留栏目与内容。
    // 专题模型例外：那篇专题本来就是这条导航生成的，跟着一起删。
    if ($model !== 'page' && category_usage($cat) > 0) {
        $pdo->prepare("UPDATE categories SET nav_id='' WHERE id=?")->execute([$catId]);
        return;
    }

    $shared = false;
    if (valid_type_id($model)) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE type=? AND id<>?');
        $st->execute([$model, $catId]);
        $shared = (int)$st->fetchColumn() > 0;
    }

    if ($model === 'page') {
        $pdo->prepare('DELETE FROM pages WHERE cat=?')->execute([$catId]);
    }
    if ($shared) {
        // 模型仍被别的栏目使用：只删本栏目，保留模型与内容入口
        $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$catId]);
        return;
    }
    if (valid_type_id($model) && content_type_by_id($model) !== []) {
        $pdo->prepare('DELETE FROM contents WHERE type=?')->execute([$model]);
        $pdo->prepare('DELETE FROM content_types WHERE id=?')->execute([$model]);
    }
    $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$catId]);
}

/**
 * 新建导航栏目时顺手新建一个内容模型（即后台「内容」里的管理入口）。
 * 返回新模型的 type 标识，调用方直接把它当作 nav.model 使用。
 */
function nav_create_model(array $b): string {
    global $pdo;
    $name = str_v($b['newModelName'] ?? '', 60);
    if ($name === '') fail(400, '请填写新内容模型的名称');
    // 标识：优先用用户填的英文标识，否则从名称生成（中文名会得到 ctXXXXX）
    $want = strtolower(preg_replace('/[^a-zA-Z0-9-]/', '', (string)($b['newModelId'] ?? '')));
    $id = ($want !== '' && valid_type_id($want)) ? $want : slugify_type($name);
    if (!valid_type_id($id)) $id = 'ct' . substr(bin2hex(random_bytes(3)), 0, 5);
    // 标识去重：已存在就加数字后缀
    $base = $id;
    for ($n = 2; ; $n++) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM content_types WHERE id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() === 0) break;
        $id = substr($base, 0, 30) . '-' . $n;
    }
    $icon = str_v($b['newModelIcon'] ?? 'blocks', 40);
    if ($icon === '') $icon = 'blocks';
    $fields = parse_ct_fields($b['newModelFields'] ?? null);
    if (!$fields) $fields = ['summary', 'intro', 'body', 'points', 'image'];
    $order = (int)$pdo->query('SELECT COUNT(*) FROM content_types')->fetchColumn();
    $pdo->prepare('INSERT INTO content_types (id,name,title_label,icon,cat_id,fields,sort_order,visible,created_at,updated_at) VALUES (?,?,?,?,?,?,?,1,?,?)')
        ->execute([$id, $name, $name, $icon, '', jencode($fields), $order, now_sql(), now_sql()]);
    return $id;
}

/**
 * 统一同步导航栏目与其关联的栏目 / 专题 / 内容入口。
 * 新建与编辑共用：根据 $nav['model'] 建或改栏目，模型变化时清理旧关联。
 * model: link | news | case | product | page | 自定义内容类型 id
 * @return array ['catId'=>..., 'pageId'=>..., 'model'=>...]
 */
function nav_sync_model(string $navId, array $nav, array $b, ?array $existing = null): array {
    global $pdo;
    $model = (string)($nav['model'] ?? 'link');
    $builtin = in_array($model, CAT_TYPES, true);
    $customValid = valid_type_id($model) && content_type_by_id($model) !== [];
    if ($model !== 'link' && !$builtin && !$customValid) $model = 'link';

    $oldCatId   = (string)($existing['cat_id'] ?? '');
    $oldModel   = (string)($existing['model'] ?? 'link');
    if ($oldModel === '' && $oldCatId !== '') $oldModel = 'news'; // 老数据回填前的兜底

    // 模型变了：先清理旧关联（若由本导航专属创建）
    if ($oldCatId !== '' && $oldModel !== $model) {
        nav_drop_linked($navId, $oldCatId, $oldModel);
        $oldCatId = '';
    }

    if ($model === 'link') {
        $pdo->prepare('UPDATE navs SET model=?,cat_id=?,is_module=0,module_id=? WHERE id=?')
            ->execute(['link', '', '', $navId]);
        return ['catId' => '', 'pageId' => '', 'model' => 'link'];
    }

    $name = (string)($nav['name'] ?? '');
    $template = (string)($nav['template'] ?? '');
    $listTpl = (string)($nav['list_template'] ?? '');
    $detailTpl = (string)($nav['detail_template'] ?? '');
    $slug = (string)($nav['slug'] ?? '');

    if ($oldCatId !== '') {
        // 模型未变：更新已有栏目
        $cat = find_row('categories', $oldCatId);
        if ($cat) {
            $finalSlug = unique_cat_slug($slug !== '' ? $slug : (string)$cat['slug'], $oldCatId);
            $pdo->prepare('UPDATE categories SET name=?,template=?,list_template=?,detail_template=?,slug=?,custom_title=?,custom_desc=?,seo_title=?,seo_description=?,seo_keywords=?,visible=? WHERE id=?')
                ->execute([$name, $template, $listTpl, $detailTpl, $finalSlug,
                    (string)($nav['custom_title'] ?? ''), (string)($nav['custom_desc'] ?? ''),
                    (string)($nav['seo_title'] ?? ''), (string)($nav['seo_description'] ?? ''), (string)($nav['seo_keywords'] ?? ''),
                    $nav['visible'] ? 1 : 0, $oldCatId]);
            $slug = $finalSlug;
        }
        $catId = $oldCatId;
    } else {
        // 新建栏目：先尝试复用同一模型下「同 slug / 同名」且未被其它导航占用的栏目。
        // 老导航（只有 url、没绑 cat_id）第一次设内容模型时，若库里已有同名栏目就复用它，
        // 否则会多出一个同名的空栏目，前台栏目筛选项就重复了。
        $reuse = false;
        if ($slug !== '') {
            $st = $pdo->prepare("SELECT * FROM categories WHERE type=? AND slug=? AND (nav_id='' OR nav_id=?) LIMIT 1");
            $st->execute([$model, $slug, $navId]);
            $reuse = $st->fetch(PDO::FETCH_ASSOC);
        }
        if (!$reuse && $name !== '') {
            $st = $pdo->prepare("SELECT * FROM categories WHERE type=? AND name=? AND (nav_id='' OR nav_id=?) ORDER BY sort_order ASC LIMIT 1");
            $st->execute([$model, $name, $navId]);
            $reuse = $st->fetch(PDO::FETCH_ASSOC);
        }
        if ($reuse) {
            $catId = (string)$reuse['id'];
            // SEO 三列与自定义标题 / 描述：导航里没填就保留栏目原有配置（COALESCE + NULLIF）
            $pdo->prepare('UPDATE categories SET nav_id=?, template=?, list_template=?, detail_template=?,'
                . ' seo_title=COALESCE(NULLIF(?,""),seo_title), seo_description=COALESCE(NULLIF(?,""),seo_description),'
                . ' seo_keywords=COALESCE(NULLIF(?,""),seo_keywords),'
                . ' custom_title=COALESCE(NULLIF(?,""),custom_title), custom_desc=COALESCE(NULLIF(?,""),custom_desc),'
                . ' visible=? WHERE id=?')
                ->execute([
                    $navId,
                    $template !== '' ? $template : (string)($reuse['template'] ?? ''),
                    $listTpl !== '' ? $listTpl : (string)($reuse['list_template'] ?? ''),
                    $detailTpl !== '' ? $detailTpl : (string)($reuse['detail_template'] ?? ''),
                    (string)($nav['seo_title'] ?? ''),
                    (string)($nav['seo_description'] ?? ''),
                    (string)($nav['seo_keywords'] ?? ''),
                    (string)($nav['custom_title'] ?? ''),
                    (string)($nav['custom_desc'] ?? ''),
                    $nav['visible'] ? 1 : 0,
                    $catId,
                ]);
            $slug = (string)$reuse['slug'];
        } else {
            $slug = unique_cat_slug($slug, '');
            $catId = uid_v('cat');
            $sameCount = count_cats_of_type($model);
            $pdo->prepare('INSERT INTO categories (id,name,slug,type,parent_id,template,list_template,detail_template,nav_id,cover,description,custom_title,custom_desc,seo_title,seo_description,seo_keywords,visible,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$catId, $name, $slug, $model, '', $template, $listTpl, $detailTpl, $navId, 'cv-1', '',
                    (string)($nav['custom_title'] ?? ''), (string)($nav['custom_desc'] ?? ''),
                    (string)($nav['seo_title'] ?? ''), (string)($nav['seo_description'] ?? ''), (string)($nav['seo_keywords'] ?? ''),
                    $nav['visible'] ? 1 : 0, $sameCount]);
        }
    }

    // 专题模型：确保有一篇专题内容（新建导航即创建，随后到「专题内容」里编辑细节）
    $pageId = '';
    if ($model === 'page') {
        $st = $pdo->prepare('SELECT id FROM pages WHERE cat=? LIMIT 1');
        $st->execute([$catId]);
        $pageId = (string)$st->fetchColumn();
        if ($pageId === '') {
            $pageId = uid_v('pg');
            $order = (int)$pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
            $pdo->prepare('INSERT INTO pages (id,nid,cat,slug,title,subtitle,summary,content,image,date,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$pageId, next_nid($pdo), $catId, $slug, $name, '', '', '', '', date('Y-m-d'), $nav['visible'] ? 1 : 0, $order, now_sql(), now_sql()]);
        }
    }

    // 自定义内容类型：把入口的 cat_id 绑定到本栏目（已绑定其它栏目时不抢占）
    if ($customValid) {
        $pdo->prepare("UPDATE content_types SET cat_id=? WHERE id=? AND (cat_id='' OR cat_id=?)")
            ->execute([$catId, $model, $catId]);
    }

    // 栏目型导航的地址就是栏目前台地址：/{标识}/，不用用户手填
    $catUrl = $slug !== '' ? '/' . $slug . '/' : (string)($nav['url'] ?? '');
    $pdo->prepare('UPDATE navs SET model=?,cat_id=?,is_module=?,module_id=?,url=? WHERE id=?')
        ->execute([$model, $catId, $customValid ? 1 : 0, $customValid ? $model : '', $catUrl, $navId]);

    return ['catId' => $catId, 'pageId' => $pageId, 'model' => $model];
}

function notify_inquiry(array $q): void {    $mail = setting_all()['mail'];
    if (!$mail || empty($mail['enabled']) || !$mail['host'] || !$mail['user'] || !$mail['pass'] || !$mail['to']) return;
    if (!empty($mail['onNewOnly']) && $q['status'] !== 'new') return;
    $subject = '【新询盘】' . $q['name'] . ' · ' . $q['type'] . ' · ' . $q['phone'];
    $rows = [
        ['姓名',$q['name']], ['手机号',$q['phone']], ['咨询类型',$q['type']],
        ['预算范围',$q['budget']], ['留言内容',$q['message']],
        ['来源页面',$q['source'] ?? ''], ['提交时间',date('Y-m-d H:i:s')],
    ];
    $trs = '';
    foreach ($rows as $r) {
        $trs .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #eef1f6;color:#5b6b82;font-size:13px">' . esc_html_v($r[0]) . '</td>'
              . '<td style="padding:10px 14px;border-bottom:1px solid #eef1f6;color:#1d2839;font-size:14px">' . nl2br(esc_html_v($r[1] ?: '未填写')) . '</td></tr>';
    }
    $html = '<div style="padding:24px 0;font-family:Arial,sans-serif;background:#f4f7fb"><div style="max-width:600px;margin:auto;background:#fff;border:1px solid #e6ebf2;border-radius:12px;overflow:hidden">'
          . '<div style="padding:20px 24px;background:#0a1224;color:#fff;font-size:18px;font-weight:700">收到一条新询盘<div style="font-size:12px;color:#9fb2cf;margin-top:4px">编号 ' . esc_html_v($q['id']) . '</div></div>'
          . '<table style="width:100%;border-collapse:collapse">' . $trs . '</table>'
          . '<div style="padding:16px 24px;color:#93a2b8;font-size:12px">本邮件由官网询盘通知自动发送，请勿直接回复。</div></div></div>';
    send_mail([
        'host'=>$mail['host'],'port'=>$mail['port'],'secure'=>$mail['secure'],
        'user'=>$mail['user'],'pass'=>$mail['pass'],'from'=>$mail['from'] ?: '微站官网通知','timeout'=>20,
    ], ['to'=>$mail['to'],'subject'=>$subject,'html'=>$html]);
    error_log('[邮件通知] 已发送：' . $q['id'] . ' → ' . $mail['to']);
}
