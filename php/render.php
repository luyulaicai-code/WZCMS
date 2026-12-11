<?php
/**
 * wzCMS · 页面渲染入口
 * ------------------------------------------------------------------
 * 由 router.php（本地开发）或 nginx rewrite（生产）调用。
 *
 * 页面解析顺序：
 *   1. 模板包 templates/<包名>/<页面>.html 存在 → 用标签引擎渲染
 *   2. 否则回退站点根目录同名 .html（老页面，PHP 直接执行）
 *
 * 这样同一套后台可以：老站保持原样、新站只放模板包。
 */

require_once __DIR__ . '/lib/tpl.php';
require_once __DIR__ . '/lib/tags.php';

/** 初始化模板包：?tpl= 预览优先，其次读站点设置 */
function wz_boot_tpl(): string {
    $tpl = '';
    if (isset($_GET['tpl']) && preg_match('/^[a-z0-9_-]+$/i', (string)$_GET['tpl'])) {
        $tpl = (string)$_GET['tpl'];
    }
    wz_tpl_set($tpl !== '' ? $tpl : null);
    return wz_tpl_name();
}

/**
 * 渲染一个模板包页面。
 * @return bool true=已渲染，false=模板包里没有这个页面，调用方应回退
 */
function wz_render_page(string $page, array $ctx = []): bool {
    $pack = wz_boot_tpl();
    $file = wz_tpl_path($page);
    if ($file === '') return false;

    $ctx = array_merge([
        'page' => pathinfo($page, PATHINFO_FILENAME),
        'type' => '',
        'cat' => (string)($_GET['cat'] ?? ''),
        'id' => '',
        'slug' => '',
        'title' => '',
        'desc' => '',
        'keywords' => '',
    ], $ctx);

    // 标题：栏目自带 SEO 时已在 ctx 里；否则留空，交给模板 {wzcms:set … fallback="1"}
    // 和 {wzcms:title} 的兜底链（栏目名 → 站点默认标题）。
    // page_name 始终要有值：面包屑最后一级用它。
    $auto = (string)$ctx['title'] !== '' ? (string)$ctx['title'] : wz_page_title(basename($page), (string)($ctx['cat'] ?? ''));
    if ((string)($ctx['page_name'] ?? '') === '') $ctx['page_name'] = $auto;
    wz_set_ctx($ctx);

    security_headers();
    header('Content-Type: text/html; charset=utf-8');
    echo wz_render($page, ['wz_tpl' => $pack]);
    return true;
}

/**
 * 栏目 SEO 上下文：栏目自己配了就用，没配回退「栏目名 / 栏目简介」。
 * 返回的键直接喂给 wz_render_page / wz_set_ctx，前台模板用
 * {wzcms:title} {wzcms:seo_description} {wzcms:keywords} 即可。
 */
function wz_cat_seo_ctx(array $cat): array {
    $name = (string)($cat['name'] ?? '');
    $seoTitle = trim((string)($cat['seo_title'] ?? ''));
    $seoDesc  = trim((string)($cat['seo_description'] ?? ''));
    $seoKeys  = trim((string)($cat['seo_keywords'] ?? ''));
    return [
        // 栏目没配 SEO 时留空，让模板里的 {wzcms:set … fallback="1"} 顶上来；
        // 模板也没写，{wzcms:title} 会依次回退栏目名 → 站点默认标题。
        'title'    => $seoTitle,
        'desc'     => $seoDesc,
        'keywords' => $seoKeys,
        'page_name' => $name,
        'cat_name' => $name,
        'cat_desc' => (string)($cat['description'] ?? ''),
        // 栏目自定义标题 / 描述（前台正文用，与 SEO 分开）
        'cat_custom_title' => (string)($cat['custom_title'] ?? ''),
        'cat_custom_desc' => (string)($cat['custom_desc'] ?? ''),
        'cat_seo_title' => $seoTitle,
        'cat_seo_description' => $seoDesc,
        'cat_seo_keywords' => $seoKeys,
    ];
}

/**
 * 栏目独立列表页。
 * @param string $catKey 栏目 ID 或栏目标识（slug）
 */
function wz_render_category_list(string $catKey): bool {
    try {
        $st = db_connect()->prepare('SELECT * FROM categories WHERE (id=? OR slug=?) AND visible=1 LIMIT 1');
        $st->execute([$catKey, $catKey]);
        $cat = $st->fetch();
    } catch (Throwable $e) {
        $cat = null;
    }
    if (!$cat) return false;

    $type = strtolower((string)$cat['type']);
    $pack = wz_boot_tpl();

    // 专题栏目没有列表页：有模板就走模板页，没有就跳到它的文章地址
    if ($type === 'page') {
        $catSlug = (string)($cat['slug'] ?? '');
        $catSeo  = wz_cat_seo_ctx($cat);
        $tpl = (string)($cat['template'] ?? '');
        if ($tpl !== '' && wz_tpl_path($tpl) !== '') {
            return wz_render_page($tpl, [
                'page'     => pathinfo($tpl, PATHINFO_FILENAME),
                'type'     => 'page',
                'cat'      => (string)$cat['id'],
                'cat_slug' => $catSlug,
                'slug'     => (string)($cat['slug'] ?? ''),
            ] + $catSeo);
        }
        try {
            $st = db_connect()->prepare('SELECT nid FROM pages WHERE cat=? LIMIT 1');
            $st->execute([(string)$cat['id']]);
            $nid = (int)$st->fetchColumn();
        } catch (Throwable $e) {
            $nid = 0;
        }
        if ($nid > 0 && $catSlug !== '') return wz_render_article($catSlug, $nid);
        return false;
    }

    // 候选模板：栏目指定 → 模型默认 → 通用兜底
    $candidates = [];
    $want = (string)($cat['list_template'] ?? '');
    if ($want !== '') $candidates[] = $want;
    $defaults = [
        'news'    => ['news.html'],
        'case'    => ['cases.html'],
        'product' => ['products.html'],
    ];
    foreach ($defaults[$type] ?? [] as $d) $candidates[] = $d;
    if (!isset($defaults[$type])) $candidates[] = $type . '.html';
    $candidates[] = 'list.html';
    $candidates[] = 'content-list.html';

    $page = '';
    foreach (array_unique($candidates) as $c) {
        if (wz_tpl_path($c) !== '') { $page = $c; break; }
    }
    if ($page === '') return false;

    $catId = (string)$cat['id'];
    $catSlug = (string)($cat['slug'] ?? '');
    $ctx = [
        'page'     => 'list',
        'type'     => $type,
        'cat'      => $catId,
        'cat_slug' => $catSlug,
        'id'       => '',
        'slug'     => $catSlug,
        // 分页链接基于本页地址（新规则 /{栏目标识}/）
        'list_url' => wz_url_category($catSlug),
    ] + wz_cat_seo_ctx($cat);
    wz_set_ctx($ctx);

    security_headers();
    header('Content-Type: text/html; charset=utf-8');
    echo wz_render($page, ['wz_tpl' => $pack]);
    return true;
}

/**
 * 渲染内容详情页。
 * @param string $type news|case|product|<自定义类型标识>
 * @param string $id   内容 ID
 */
function wz_render_detail(string $type, string $id): bool {
    $type = strtolower($type) === 'case' ? 'case' : $type;
    $custom = !in_array($type, ['news', 'case', 'product'], true);

    $row = null;
    try {
        if ($custom) {
            $stmt = db_connect()->prepare('SELECT * FROM contents WHERE id=? AND type=? AND published=1');
            $stmt->execute([$id, $type]);
        } else {
            $table = $type === 'news' ? 'news' : ($type === 'case' ? 'cases' : 'products');
            $stmt = db_connect()->prepare('SELECT * FROM `' . $table . '` WHERE id=? AND published=1');
            $stmt->execute([$id]);
        }
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        $row = null;
    }
    if (!$row) return false;

    return wz_render_detail_row($type, $row);
}

/**
 * 用一行内容渲染详情页（两种入口共用：按文章编号 / 按旧 ID）。
 */
function wz_render_detail_row(string $type, array $row): bool {
    $type = strtolower($type) === 'case' ? 'case' : $type;
    $custom = !in_array($type, ['news', 'case', 'product'], true);

    $pack = wz_boot_tpl();
    // 栏目可以单独指定详情页模板（如某栏目用 case-detail.html、另一栏目用 news-detail.html）
    $detailTpl = '';
    if (!empty($row['cat'])) {
        try {
            $st = db_connect()->prepare('SELECT detail_template FROM categories WHERE id=?');
            $st->execute([(string)$row['cat']]);
            $detailTpl = (string)$st->fetchColumn();
        } catch (Throwable $e) {
            $detailTpl = '';
        }
    }
    if ($custom) {
        // 自定义类型优先用 {类型标识}-detail.html，其次通用 show.html
        $candidates = [$type . '-detail.html', 'show.html', 'content-detail.html', 'detail.html'];
    } else {
        $candidates = $type === 'news'
            ? ['news-detail.html', 'show.html', 'detail.html']
            : ['case-detail.html', 'show.html', 'detail.html'];
    }
    if ($detailTpl !== '') array_unshift($candidates, $detailTpl);
    $page = '';
    foreach ($candidates as $c) {
        if (wz_tpl_path($c) !== '') { $page = $c; break; }
    }
    if ($page === '') return false;

    $catName = (string)($row['cat_label'] ?? '');
    $catId = (string)($row['cat'] ?? '');
    // 文章独立 SEO：配了就用，留空回退到标题 / 摘要 / 标签
    $seoTitle = trim((string)($row['seo_title'] ?? ''));
    $seoDesc  = trim((string)($row['seo_description'] ?? ''));
    $seoKeys  = trim((string)($row['seo_keywords'] ?? ''));
    wz_set_ctx([
        'page' => $custom ? $type : ($type === 'news' ? 'news' : 'cases'),
        'type' => $type,
        'id' => (string)$row['id'],
        'nid' => (int)($row['nid'] ?? 0),
        'cat' => $catId,
        'cat_slug' => cat_slug_of($catId),
        'canonical' => article_url_of($catId, $row['nid'] ?? 0),
        'cat_name' => $catName,
        'title' => $seoTitle !== '' ? $seoTitle : (string)$row['title'],
        'desc' => $seoDesc !== '' ? $seoDesc : (string)($row['summary'] ?? ''),
        'keywords' => $seoKeys !== '' ? $seoKeys : (string)($row['tag'] ?? ''),
    ]);

    security_headers();
    header('Content-Type: text/html; charset=utf-8');
    echo wz_render($page, ['wz_tpl' => $pack]);
    return true;
}

/** 301 永久跳转（改栏目、改地址后保住老链接的权重） */
function wz_redirect_301(string $path): void {
    http_response_code(301);
    header('Location: ' . $path);
    header_remove('X-Powered-By');
}

/** 按内容模型取表名 */
function wz_type_table(string $type): string {
    return $type === 'case' ? 'cases' : ($type === 'product' ? 'products' : 'news');
}

/**
 * 按文章编号查一行内容。
 * 专题（page）查 pages，自定义模型查 contents，其余按模型查对应表。
 */
function wz_article_row(string $type, int $nid): ?array {
    if ($nid <= 0) return null;
    $type = strtolower($type);
    try {
        if ($type === 'page') {
            $st = db_connect()->prepare('SELECT * FROM pages WHERE nid=? AND visible=1');
            $st->execute([$nid]);
            return $st->fetch() ?: null;
        }
        if (!in_array($type, ['news', 'case', 'product'], true)) {
            $st = db_connect()->prepare('SELECT * FROM contents WHERE nid=? AND type=? AND published=1');
            $st->execute([$nid, $type]);
            return $st->fetch() ?: null;
        }
        $st = db_connect()->prepare('SELECT * FROM `' . wz_type_table($type) . '` WHERE nid=? AND published=1');
        $st->execute([$nid]);
        return $st->fetch() ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * 全局按编号找内容（不知道模型时用）。
 * @return array{type:string,row:array}|null
 */
function wz_article_any(int $nid): ?array {
    foreach (['news', 'case', 'product'] as $t) {
        $row = wz_article_row($t, $nid);
        if ($row) return ['type' => $t, 'row' => $row];
    }
    foreach (['contents', 'pages'] as $table) {
        try {
            $st = db_connect()->prepare("SELECT * FROM `$table` WHERE nid=? LIMIT 1");
            $st->execute([$nid]);
            $row = $st->fetch();
            if ($row) {
                $type = $table === 'pages' ? 'page' : (string)($row['type'] ?? '');
                return ['type' => $type, 'row' => $row];
            }
        } catch (Throwable $e) {
            continue;
        }
    }
    return null;
}

/**
 * 统一文章地址：/{栏目标识}/{文章编号}
 * 栏目对不上时 301 到文章当前所属栏目，编号不存在返回 false（交给 404）。
 */
function wz_render_article(string $slug, int $nid): bool {
    $slug = trim($slug);
    if ($slug === '' || $nid <= 0) return false;

    try {
        // 栏目隐藏（visible=0）只是不在导航/列表里露出，文章本身仍可通过地址访问
        $st = db_connect()->prepare('SELECT * FROM categories WHERE slug=? LIMIT 1');
        $st->execute([$slug]);
        $cat = $st->fetch();
    } catch (Throwable $e) {
        $cat = null;
    }
    if (!$cat) return false;

    $type = strtolower((string)$cat['type']);
    $row = wz_article_row($type, $nid);

    if (!$row) {
        // 内容可能被移动到别的栏目，或者编号属于别的模型 → 找到真实位置再 301
        $found = wz_article_any($nid);
        if ($found) {
            $realSlug = cat_slug_of((string)($found['row']['cat'] ?? ''));
            $realNid = (int)($found['row']['nid'] ?? 0);
            if ($realSlug !== '' && $realNid > 0) {
                wz_redirect_301(wz_base() . '/' . rawurlencode($realSlug) . '/' . $realNid);
                return true;
            }
        }
        return false;
    }

    $rowCat = (string)($row['cat'] ?? '');
    if ($rowCat !== '' && $rowCat !== (string)$cat['id']) {
        $realSlug = cat_slug_of($rowCat);
        if ($realSlug !== '' && $realSlug !== $slug) {
            wz_redirect_301(wz_base() . '/' . rawurlencode($realSlug) . '/' . $nid);
            return true;
        }
    }

    // 专题：一个栏目一篇，用栏目指定的模板页渲染
    if ($type === 'page') {
        $tpl = (string)($cat['template'] ?? '');
        if ($tpl === '' || wz_tpl_path($tpl) === '') return false;
        return wz_render_page($tpl, [
            'page'     => pathinfo($tpl, PATHINFO_FILENAME),
            'type'     => 'page',
            'cat'      => (string)$cat['id'],
            'cat_slug' => (string)$cat['slug'],
            'slug'     => (string)($row['slug'] ?? ''),
            'id'       => (string)($row['id'] ?? ''),
            'nid'      => $nid,
            'canonical' => '/' . rawurlencode((string)$cat['slug']) . '/' . $nid,
        ]);
    }

    return wz_render_detail_row($type, $row);
}

/**
 * 旧地址 301：/{type}/{旧ID}.html → /{栏目标识}/{编号}
 * 用于已经存在的 SEO 链接，避免改版后出现大量 404。
 */
function wz_legacy_detail_redirect(string $type, string $id): bool {
    $type = strtolower($type) === 'cases' ? 'case' : strtolower($type);
    $row = null;
    try {
        if (in_array($type, ['news', 'case', 'product'], true)) {
            $st = db_connect()->prepare('SELECT * FROM `' . wz_type_table($type) . '` WHERE id=? LIMIT 1');
        } elseif ($type === 'page') {
            $st = db_connect()->prepare('SELECT * FROM pages WHERE id=? LIMIT 1');
        } else {
            $st = db_connect()->prepare('SELECT * FROM contents WHERE id=? LIMIT 1');
        }
        $st->execute([$id]);
        $row = $st->fetch();
    } catch (Throwable $e) {
        $row = null;
    }
    if (!$row) return false;

    $slug = cat_slug_of((string)($row['cat'] ?? ''));
    $nid = (int)($row['nid'] ?? 0);
    if ($slug === '' || $nid <= 0) return false;

    wz_redirect_301(wz_base() . '/' . rawurlencode($slug) . '/' . $nid);
    return true;
}

/** 旧栏目列表页 301：/list/{栏目ID}.html → /{栏目标识}/ */
function wz_legacy_list_redirect(string $catKey): bool {
    try {
        $st = db_connect()->prepare('SELECT slug, type, template FROM categories WHERE id=? OR slug=? LIMIT 1');
        $st->execute([$catKey, $catKey]);
        $cat = $st->fetch();
    } catch (Throwable $e) {
        $cat = null;
    }
    if (!$cat) return false;
    if ((string)$cat['type'] === 'page' && (string)$cat['template'] !== '') {
        wz_redirect_301(wz_base() . '/' . rawurlencode((string)$cat['template']));
        return true;
    }
    if ((string)$cat['slug'] === '') return false;
    wz_redirect_301(wz_url_category((string)$cat['slug']));
    return true;
}

/** 输出 404（模板包里有 404.html 就用它） */
function wz_render_404(): void {
    http_response_code(404);
    if (wz_render_page('404.html', ['page' => '404'])) return;
    security_headers();
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>404 页面不存在</title>'
       . '<p style="font:16px/1.8 system-ui;padding:80px;text-align:center">404 · 页面不存在</p>';
}
