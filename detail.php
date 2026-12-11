<?php
/**
 * 内容详情 / 模板页入口（Apache、Nginx 用）
 * ------------------------------------------------------------------
 * 伪静态把地址重写到本文件：
 *   /{栏目标识}/{文章编号}  → detail.php?article={栏目标识}&nid={编号}
 *   /{栏目标识}/            → detail.php?cat={栏目标识}
 *   /news/{id}.html         → detail.php?type=news&id={id}   （301 到新地址）
 *   /{name}.html            → detail.php?page={name}         （模板包接管根目录页面时用）
 *
 * 本地开发用 php -S 时由 php/router.php 直接处理，不经过这里。
 */
require_once __DIR__ . '/php/render.php';

$type    = strtolower((string)($_GET['type'] ?? ''));
$id      = (string)($_GET['id'] ?? '');
/*
 * 模板名与分页号都用过 page 这个名字，必须拆开：
 *   - pt / tpl ：nginx 传进来的模板名（新写法）
 *   - page     ：只有当它不是纯数字时才当模板名（兼容老链接 /news.html）
 *   - 分页号    ：统一走 p（老的 ?page=2 由 tags.php 里的兜底逻辑处理）
 */
$page    = (string)($_GET['pt'] ?? $_GET['tpl'] ?? '');
if ($page === '') {
    $raw = (string)($_GET['page'] ?? '');
    if ($raw !== '' && !ctype_digit($raw)) $page = $raw;
}
$list    = (string)($_GET['list'] ?? '');
$article = (string)($_GET['article'] ?? '');
$nid     = (int)($_GET['nid'] ?? 0);
$catKey  = (string)($_GET['cat'] ?? '');

// 旧地址 301 重定向（栏目合并 / 更名）
$redirects = [
    'operations' => 'ai-operations',
    'ai'         => 'ai-operations',
    'ecommerce'  => 'website',
];
if ($page !== '' && isset($redirects[$page])) {
    http_response_code(301);
    header('Location: /' . $redirects[$page] . '.html');
    exit;
}

// 根目录页面：模板包里有同名模板就渲染（老页面被删掉后仍可访问）
if ($page !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $page)) {
    if ($page === '404') http_response_code(404);
    if (wz_render_page($page . '.html', ['page' => $page])) exit;

    // 模板包没有这个页面 → 回退根目录老页面（未启用模板包时用）
    $legacy = __DIR__ . '/' . $page . '.html';
    if (is_file($legacy)) {
        security_headers();
        header('Content-Type: text/html; charset=utf-8');
        $cwd = getcwd();
        chdir(dirname($legacy));
        try { include $legacy; } finally { chdir($cwd); }
        exit;
    }
}

// 统一文章地址：/栏目标识/文章编号
if ($article !== '' && $nid > 0 && preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', $article)) {
    if (wz_render_article($article, $nid)) exit;
    wz_render_404();
    exit;
}

// 栏目首页：/栏目标识/
if ($catKey !== '' && preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', $catKey)) {
    if (wz_render_category_list($catKey)) exit;
    wz_render_404();
    exit;
}

// 栏目独立列表页：/list/{栏目ID}.html（301 到新地址）
if ($list !== '' && preg_match('/^[A-Za-z0-9_-]{1,60}$/', $list)) {
    if (wz_legacy_list_redirect($list)) exit;
    wz_render_404();
    exit;
}

// 内容详情（旧地址）：news / case / product / 自定义内容类型 → 301 到新地址
if ($id !== '' && preg_match('/^[a-z][a-z0-9-]{1,39}$/', $type)) {
    if (wz_legacy_detail_redirect($type, $id)) exit;
    wz_render_404();
    exit;
}

wz_render_404();
