<?php
/**
 * PHP 内置开发服务器路由：php -S 127.0.0.1:3000 php/router.php
 * - /api/*      交给 php/api.php
 * - 其他路径    作为静态文件返回（前台 HTML/CSS/JS/uploads）
 */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$uri = rawurldecode($uri);
$root = dirname(__DIR__);
require_once __DIR__ . '/lib/helpers.php';

// 统一拒绝响应
$forbidden = function () {
    http_response_code(403);
    header_remove('X-Powered-By');
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo '403 Forbidden';
    return true;
};

// 路径穿越防护
if (str_contains($uri, '..')) return $forbidden();

if (str_starts_with($uri, '/api/')) {
    require __DIR__ . '/api.php';
    return true;
}

// 静态资源只接受 GET/HEAD，拒绝 TRACE/DELETE 等（TRACE 可被用于跨站追踪）
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'GET' && $method !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    header_remove('X-Powered-By');
    header('Content-Type: text/plain; charset=utf-8');
    echo '405 Method Not Allowed';
    return true;
}

// 敏感资源禁止公网直接访问：
// 后端源码 / 模板 / 编译缓存 / 数据备份 / 部署与迁移脚本 / 项目内部数据
$denyPrefixes = [
    '/php/', '/template/', '/runtime/', '/docs/', '/backup/', '/deploy/', '/.workbuddy/',
];
foreach ($denyPrefixes as $prefix) {
    if (str_starts_with($uri, $prefix)) return $forbidden();
}

// 模板包只放行 assets 下的静态资源（css/js/图片/字体），模板源码本身不外泄
if (str_starts_with($uri, '/templates/')) {
    $ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
    $okExt = ['css', 'js', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico', 'woff', 'woff2', 'ttf'];
    if (!str_contains($uri, '/assets/') || !in_array($ext, $okExt, true)) return $forbidden();
}
// 点文件（.env / .htaccess / .git* 等）与脚本、数据类后缀
if (str_starts_with(basename($uri), '.')) return $forbidden();
if (in_array(strtolower(pathinfo($uri, PATHINFO_EXTENSION)),
             ['sql', 'bat', 'ini', 'log', 'sh', 'ps1', 'md'], true)) return $forbidden();

/* ---------- 旧地址 301：/{type}/{id}.html → /{栏目标识}/{文章编号} ---------- */
if (preg_match('#^/(news|case|product)/([A-Za-z0-9_-]+)\.html$#', $uri, $m)) {
    require_once __DIR__ . '/render.php';
    if (wz_legacy_detail_redirect($m[1], $m[2])) return true;
    wz_render_404();
    return true;
}

/* ---------- 旧栏目列表页 301：/list/{栏目ID}.html → /{栏目标识}/ ---------- */
if (preg_match('#^/list/([A-Za-z0-9_-]+)\.html$#', $uri, $m)) {
    require_once __DIR__ . '/render.php';
    if (wz_legacy_list_redirect($m[1])) return true;
    wz_render_404();
    return true;
}

/* ---------- 自定义内容类型旧详情页：/{类型标识}/{id}.html（301 到新地址） ---------- */
if (preg_match('#^/([a-z][a-z0-9-]{1,39})/([A-Za-z0-9_-]+)\.html$#', $uri, $m)) {
    require_once __DIR__ . '/lib/tags.php';
    if (wz_content_type_exists($m[1])) {
        require_once __DIR__ . '/render.php';
        if (wz_legacy_detail_redirect($m[1], $m[2])) return true;
        wz_render_404();
        return true;
    }
}

/* ---------- 统一文章地址：/{栏目标识}/{文章编号} ---------- */
// 保留路径（admin / api / 静态目录等）不参与栏目解析，避免把后台或资源当栏目
$reservedSeg = ['admin', 'api', 'uploads', 'templates', 'assets', 'runtime', 'php', 'docs', 'deploy', 'backup', 'template', 'preview', 'well-known'];
if (preg_match('#^/([a-z0-9][a-z0-9-]{0,59})/(\d{1,10})/?$#', $uri, $m) && !in_array($m[1], $reservedSeg, true)) {
    require_once __DIR__ . '/render.php';
    if (wz_render_article($m[1], (int)$m[2])) return true;
    wz_render_404();
    return true;
}

/* ---------- 栏目首页：/{栏目标识}/ 与 /{栏目标识} ---------- */
if (preg_match('#^/([a-z0-9][a-z0-9-]{0,59})/?$#', $uri, $m) && !in_array($m[1], $reservedSeg, true)) {
    require_once __DIR__ . '/render.php';
    if (wz_render_category_list($m[1])) return true;
    // 栏目不存在就当普通 404
    wz_render_404();
    return true;
}

/* ---------- 旧地址 301 重定向（栏目合并 / 更名） ---------- */
$redirects = [
    '/operations.html' => '/ai-operations.html',
    '/ai.html'         => '/ai-operations.html',
    '/ecommerce.html'  => '/website.html',
];
if (isset($redirects[$uri])) {
    http_response_code(301);
    header('Location: ' . $redirects[$uri]);
    header_remove('X-Powered-By');
    return true;
}

/* ---------- 根目录 .html：模板包优先，模板包没这个页面才回退老页面 ---------- */
// 这样启用模板包后可以直接删掉根目录的老 .html，路由不会 404。
if ($uri === '/') $uri = '/index.html';
if (preg_match('#^/([A-Za-z0-9_-]+)\.html$#', $uri, $m)) {
    $is404 = $m[1] === '404';
    $is404Preview = $is404 && isset($_GET['preview']);
    if ($is404 && !$is404Preview) http_response_code(404);
    require_once __DIR__ . '/render.php';
    if (wz_render_page($m[1] . '.html', ['page' => $m[1]])) {
        if ($is404Preview) header('X-Robots-Tag: noindex');
        return true;
    }
}

// 静态文件：目录补 index.html
$file = $root . $uri;
if (is_dir($file)) $file = rtrim($file, '/') . '/index.html';
if (is_file($file)) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    // HTML 页面走 PHP 解析：支持 template/head.php、foot.php 公共头尾
    // 网址仍是 .html，对 SEO 与既有链接零影响
    if ($ext === 'html') {
        // 直接访问 404 页同样返回 404 状态（避免被搜索引擎当正常页收录）；
        // 本地看样式时加 ?preview=1 可临时以 200 输出，仅开发环境使用。
        $is404Preview = $uri === '/404.html' && isset($_GET['preview']);
        if ($uri === '/404.html' && !$is404Preview) http_response_code(404);

        // 模板包只接管站点根目录的页面（index.html、news.html…），
        // 不碰 /admin/、/preview/ 等子目录，避免后台被模板覆盖。
        $isRootPage = rtrim(str_replace('\\', '/', dirname($file)), '/') === rtrim(str_replace('\\', '/', $root), '/');
        if ($isRootPage) {
            require_once __DIR__ . '/render.php';
            if (wz_render_page(basename($file), ['page' => pathinfo($file, PATHINFO_FILENAME)])) {
                return true;
            }
        }

        security_headers();
        header('Content-Type: text/html; charset=utf-8');
        if ($is404Preview) header('X-Robots-Tag: noindex');
        // 在页面自身目录执行，保证 __DIR__/相对 include 正确
        $cwd = getcwd();
        chdir(dirname($file));
        try {
            include $file;
        } finally {
            chdir($cwd);
        }
        return true;
    }

    // 根目录的 .php 入口（detail.php）由 PHP 执行；其余一律不通过 readfile 暴露源码
    if ($ext === 'php') {
        if ($uri !== '/detail.php') return $forbidden();
        security_headers();
        $cwd = getcwd();
        chdir(dirname($file));
        try {
            include $file;
        } finally {
            chdir($cwd);
        }
        return true;
    }

    $mime = [
        'html'=>'text/html; charset=utf-8','css'=>'text/css; charset=utf-8',
        'js'=>'text/javascript; charset=utf-8','json'=>'application/json; charset=utf-8',
        'svg'=>'image/svg+xml','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg',
        'webp'=>'image/webp','gif'=>'image/gif','ico'=>'image/x-icon','woff2'=>'font/woff2',
        'txt'=>'text/plain; charset=utf-8','xml'=>'application/xml; charset=utf-8',
        'csv'=>'text/csv; charset=utf-8',
    ][$ext] ?? 'application/octet-stream';
    security_headers();
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($file));
    readfile($file);
    return true;
}

// 404：统一返回设计好的 404 页面（内含公共头尾），并保持 404 状态码
http_response_code(404);
require_once __DIR__ . '/render.php';
if (wz_render_page('404.html', ['page' => '404'])) return true;

security_headers();
header('Content-Type: text/html; charset=utf-8');
$notFound = $root . '/404.html';
if (is_file($notFound)) {
    $cwd = getcwd();
    chdir($root);
    try {
        include $notFound;
    } finally {
        chdir($cwd);
    }
} else {
    echo '<!doctype html><meta charset="utf-8"><title>404</title>'
       . '<p style="font:16px/1.8 system-ui;padding:80px;text-align:center">404 · 页面不存在</p>';
}
return true;
