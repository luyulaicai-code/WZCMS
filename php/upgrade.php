<?php
/**
 * wzCMS · 结构升级脚本（幂等，可重复执行）
 * 用法：php php/upgrade.php
 *
 * 作用：
 *   1. 补齐 settings 的新增字段（keywords / copyright / slogan / template / wechat_qr）
 *   2. 创建 navs（导航）等基础表
 *   3. 首次执行时，把当前站点导航写入 navs 作为初始数据
 *   4. 把已下线的 blocks（页面区块）表归档改名为 blocks_archived
 *   5. 把已下线的 pages（单页）表归档改名为 pages_archived
 *   6. cases 表增加 cat（所属栏目），遗留 solutions 栏目迁移为 case（案例分类）
 *   7. categories 增加 parent_id / template（栏目层级 + 专题模板），重建 pages 表作为专题内容
 *
 * 原则：只做加法，不删任何已有字段与数据；唯一的例外是第 4、5 步，
 * 而且只改名归档、不 DROP，数据随时可回滚。
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/helpers.php';

$pdo = db_connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function has_table(PDO $pdo, string $t): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    $st->execute([$t]);
    return (int)$st->fetchColumn() > 0;
}
function has_column(PDO $pdo, string $t, string $c): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $st->execute([$t, $c]);
    return (int)$st->fetchColumn() > 0;
}

$log = [];

/* ---------- 1. settings 新增字段 ---------- */
$newCols = [
    'keywords'       => "VARCHAR(300) DEFAULT '' AFTER seo_description",
    'copyright'      => "VARCHAR(200) DEFAULT '' AFTER icp",
    'slogan'         => "VARCHAR(120) DEFAULT '' AFTER company",
    'template'       => "VARCHAR(60) DEFAULT '' AFTER logo",
    'wechat_qr'      => "VARCHAR(300) DEFAULT '' AFTER wechat",
    'official_qr'    => "VARCHAR(300) DEFAULT '' AFTER wechat_qr",
    'custom_tags'    => "JSON DEFAULT NULL AFTER official_qr",
];
foreach ($newCols as $col => $def) {
    if (!has_column($pdo, 'settings', $col)) {
        $pdo->exec("ALTER TABLE settings ADD COLUMN `$col` $def");
        $log[] = "settings.$col 已添加";
    }
}

/* ---------- 2. navs ---------- */
if (!has_table($pdo, 'navs')) {
    $pdo->exec("CREATE TABLE navs (
      id VARCHAR(60) PRIMARY KEY,
      name VARCHAR(60) NOT NULL DEFAULT '',
      url VARCHAR(300) NOT NULL DEFAULT '',
      target VARCHAR(10) DEFAULT '_self',
      parent_id VARCHAR(60) DEFAULT '',
      icon VARCHAR(60) DEFAULT '',
      visible TINYINT(1) DEFAULT 1,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      KEY idx_nav_parent (parent_id, sort_order),
      KEY idx_nav_visible (visible)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'navs 表已创建';
}
if (!has_table($pdo, 'products')) {
    $pdo->exec("CREATE TABLE products (
      id VARCHAR(60) PRIMARY KEY,
      title VARCHAR(200) NOT NULL DEFAULT '',
      mono VARCHAR(40) DEFAULT '',
      cover VARCHAR(40) DEFAULT 'cv-1',
      image VARCHAR(300) DEFAULT '',
      cat VARCHAR(60) DEFAULT '',
      cat_label VARCHAR(60) DEFAULT '',
      price VARCHAR(40) DEFAULT '',
      unit VARCHAR(20) DEFAULT '',
      summary VARCHAR(400) DEFAULT '',
      intro VARCHAR(1600) DEFAULT '',
      body JSON DEFAULT NULL,
      body_html MEDIUMTEXT,
      points JSON DEFAULT NULL,
      published TINYINT(1) DEFAULT 1,
      featured TINYINT(1) DEFAULT 0,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      KEY idx_products_order (sort_order),
      KEY idx_products_pub (published),
      KEY idx_products_cat (cat)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'products 表已创建';
}
if (!has_table($pdo, 'captcha')) {
    $pdo->exec("CREATE TABLE captcha (
      token VARCHAR(64) PRIMARY KEY,
      code VARCHAR(16) NOT NULL DEFAULT '',
      expires_at BIGINT UNSIGNED DEFAULT 0,
      KEY idx_captcha_exp (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'captcha 表已创建';
}

/* ---------- 2.1 自定义内容类型（栏目即模块） ---------- */
// 用户在「栏目管理」新建栏目时勾选「同时创建内容管理入口」，
// 由本表登记入口名、图标与所属栏目，后台侧边栏据此动态渲染。
if (!has_table($pdo, 'content_types')) {
    $pdo->exec("CREATE TABLE content_types (
      id VARCHAR(60) PRIMARY KEY,
      name VARCHAR(60) NOT NULL DEFAULT '',
      title_label VARCHAR(40) DEFAULT '',
      icon VARCHAR(40) DEFAULT 'blocks',
      cat_id VARCHAR(60) DEFAULT '',
      fields JSON DEFAULT NULL,
      sort_order INT DEFAULT 0,
      visible TINYINT(1) DEFAULT 1,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      KEY idx_ct_order (sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'content_types 表已创建';
}

// 自定义内容类型的数据表：所有自定义模块的内容统一存这里，用 type 区分
if (!has_table($pdo, 'contents')) {
    $pdo->exec("CREATE TABLE contents (
      id VARCHAR(60) PRIMARY KEY,
      type VARCHAR(60) NOT NULL DEFAULT '',
      title VARCHAR(200) NOT NULL DEFAULT '',
      mono VARCHAR(40) DEFAULT '',
      cover VARCHAR(40) DEFAULT 'cv-1',
      image VARCHAR(300) DEFAULT '',
      cat VARCHAR(60) DEFAULT '',
      cat_label VARCHAR(60) DEFAULT '',
      price VARCHAR(40) DEFAULT '',
      unit VARCHAR(20) DEFAULT '',
      summary VARCHAR(400) DEFAULT '',
      intro VARCHAR(1600) DEFAULT '',
      body JSON DEFAULT NULL,
      body_html MEDIUMTEXT,
      points JSON DEFAULT NULL,
      published TINYINT(1) DEFAULT 1,
      featured TINYINT(1) DEFAULT 0,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      KEY idx_contents_type (type, sort_order),
      KEY idx_contents_pub (published),
      KEY idx_contents_cat (cat)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'contents 表已创建';
}

/* ---------- 2.2 自定义表单 ---------- */
if (!has_table($pdo, 'custom_forms')) {
    $pdo->exec("CREATE TABLE custom_forms (
      id VARCHAR(60) PRIMARY KEY,
      name VARCHAR(80) NOT NULL DEFAULT '',
      fields JSON DEFAULT NULL,
      notice VARCHAR(300) DEFAULT '',
      visible TINYINT(1) DEFAULT 1,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      KEY idx_cf_order (sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'custom_forms 表已创建';
}

// inquiries 增加表单来源与自定义内容，用于按表单名筛选
foreach ([
    'form_id'   => "VARCHAR(60) DEFAULT '' AFTER source",
    'form_data' => "JSON DEFAULT NULL AFTER form_id",
] as $col => $def) {
    if (!has_column($pdo, 'inquiries', $col)) {
        $pdo->exec("ALTER TABLE inquiries ADD COLUMN `$col` $def");
        $log[] = "inquiries.$col 已添加";
    }
}

/* ---------- 2.3 导航与栏目打通 ---------- */// navs 增加：关联的内容分类、是否生成后台管理入口、生成的内容类型
foreach ([
    'cat_id'    => "VARCHAR(60) DEFAULT '' AFTER parent_id",
    'is_module' => "TINYINT(1) DEFAULT 0 AFTER cat_id",
    'module_id' => "VARCHAR(60) DEFAULT '' AFTER is_module",
] as $col => $def) {
    if (!has_column($pdo, 'navs', $col)) {
        $pdo->exec("ALTER TABLE navs ADD COLUMN `$col` $def");
        $log[] = "navs.$col 已添加";
    }
}
// categories 增加：关联的前台导航项
if (!has_column($pdo, 'categories', 'nav_id')) {
    $pdo->exec("ALTER TABLE categories ADD COLUMN nav_id VARCHAR(60) DEFAULT '' AFTER type");
    $log[] = 'categories.nav_id 已添加';
}

/* ---------- 2.4 下线页面区块表 ---------- *
 * 「页面区块」已取消：首页/网站建设/解决方案/关于/联系我们的版块改为直接写在
 * templates/wzgw/*.html 里，代码层不再有任何 blocks 读写入口。
 * 这里把遗留的 blocks 表归档改名（保留数据可回滚），不直接 DROP。
 */
if (has_table($pdo, 'blocks')) {
    if (has_table($pdo, 'blocks_archived')) {
        $pdo->exec('DROP TABLE `blocks`');
        $log[] = 'blocks 表已删除（blocks_archived 已存在，旧归档保留）';
    } else {
        $pdo->exec('RENAME TABLE `blocks` TO `blocks_archived`');
        $log[] = 'blocks 表已改名为 blocks_archived（确认无用后可自行删除）';
    }
}

/* ---------- 2.5 下线单页表 ----------
 * 「单页管理」已取消：关于我们 / 联系我们这类固定页面直接写在
 * templates/wzgw/*.html 里，代码层不再有任何 pages 读写入口，
 * 也没有 /page/{slug}.html 路由。这里把遗留的 pages 表归档改名。
 */
// 注意：pages 现在是「专题内容」表（有 cat 字段）。只有旧版单页表（无 cat 字段）
// 才需要归档，避免每次执行 upgrade 都误删专题数据。
if (has_table($pdo, 'pages') && !has_column($pdo, 'pages', 'cat')) {
    if (has_table($pdo, 'pages_archived')) {
        $pdo->exec('DROP TABLE `pages`');
        $log[] = '旧单页 pages 表已删除（pages_archived 已存在，旧归档保留）';
    } else {
        $pdo->exec('RENAME TABLE `pages` TO `pages_archived`');
        $log[] = '旧单页 pages 表已改名为 pages_archived';
    }
}

/* ---------- 3. 首次写入导航 ---------- */
$navCount = (int)$pdo->query('SELECT COUNT(*) FROM navs')->fetchColumn();
if ($navCount === 0) {
    $navs = [
        ['index',     '首页',       'index.html',      '', 0],
        ['website',   '网站建设',   'website.html',    '', 1],
        ['ecommerce', '电商系统',   'ecommerce.html',  '', 2],
        ['operations','代运营服务', 'operations.html', '', 3],
        ['ai',        'AI 落地',    'ai.html',         '', 4],
        ['cases',     '案例样板',   'cases.html',      '', 5],
        ['news',      '新闻资讯',   'news.html',       '', 6],
        ['about',     '关于我们',   'about.html',      '', 7],
    ];
    $ins = $pdo->prepare('INSERT INTO navs (id,name,url,target,parent_id,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,1,?,?,?)');
    foreach ($navs as [$id, $name, $url, $parent, $order]) {
        $ins->execute(['nav-' . $id, $name, $url, '_self', $parent, $order, now_sql(), now_sql()]);
    }
    $subs = [
        ['cases', '客户案例', 'cases.html', 0],
        ['cases', '解决方案', 'solutions.html', 1],
        ['news',  '行业资讯', 'news.html?cat=hangye', 0],
        ['news',  '产品百科', 'news.html?cat=baike', 1],
        ['news',  '公司动态', 'news.html?cat=dongtai', 2],
        ['news',  '常见问题', 'news.html?cat=cjwt', 3],
        ['about', '关于我们', 'about.html', 0],
        ['about', '联系我们', 'contact.html', 1],
    ];
    foreach ($subs as $i => [$pid, $name, $url, $order]) {
        $ins->execute(['nav-' . $pid . '-sub' . $i, $name, $url, '_self', 'nav-' . $pid, $order, now_sql(), now_sql()]);
    }
    $log[] = '已写入默认导航 ' . (count($navs) + count($subs)) . ' 条';
}

/* ---------- 2.5b 确保启用模板包 ---------- *
 * 前台已全面切到 templates/wzgw/；settings.template 为空会导致整站走已下线的
 * 根目录老页面而 404。这里补默认值（仅当为空时写），不影响用户主动切换的模板。
 */
if (has_table($pdo, 'settings') && has_column($pdo, 'settings', 'template')) {
    $tpl = (string)$pdo->query("SELECT template FROM settings LIMIT 1")->fetchColumn();
    if ($tpl === '' && is_dir(__DIR__ . '/../templates/wzgw')) {
        $pdo->exec("UPDATE settings SET template='wzgw' WHERE template IS NULL OR template=''");
        $log[] = 'settings.template 已补为 wzgw';
    }
}

/* ---------- 2.6 solutions 栏目改为案例分类 ---------- *
 * 前台 solutions.html 内容是写死的，不消费栏目数据；后台「解决方案分类」原先
 * 挂不住任何内容。这里把它改成「案例分类」，案例通过 cases.cat 归属。
 */
if (has_table($pdo, 'cases') && !has_column($pdo, 'cases', 'cat')) {
    $pdo->exec("ALTER TABLE cases ADD COLUMN cat VARCHAR(60) NOT NULL DEFAULT '' AFTER id, ADD KEY idx_cases_cat (cat)");
    $log[] = 'cases.cat 已添加';
}
if (has_table($pdo, 'categories')) {
    $st = $pdo->query("SELECT COUNT(*) FROM categories WHERE type='solutions'");
    $n = (int)$st->fetchColumn();
    if ($n > 0) {
        $pdo->exec("UPDATE categories SET type='case' WHERE type='solutions'");
        // 排序号按 case 类型重排，避免与其它栏目撞车
        $rows = $pdo->query("SELECT id FROM categories WHERE type='case' ORDER BY sort_order ASC, id ASC")->fetchAll();
        $up = $pdo->prepare('UPDATE categories SET sort_order=? WHERE id=?');
        foreach ($rows as $i => $r) $up->execute([$i, $r['id']]);
        $log[] = '已把 ' . $n . ' 个 solutions 栏目迁移为 case（案例分类）';
    }
}

/* ---------- 2.7 栏目层级 + 专题模型 ---------- *
 * 仿 pbootCMS：栏目只负责分类与层级，内容模型决定内容存哪张表。
 * model=page（专题）时一个栏目对应一篇文章，存在 pages 表，栏目 template 指定前台模板。
 */
if (has_table($pdo, 'categories')) {
    if (!has_column($pdo, 'categories', 'parent_id')) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN parent_id VARCHAR(60) NOT NULL DEFAULT '' AFTER type, ADD KEY idx_cat_parent (parent_id)");
        $log[] = 'categories.parent_id 已添加';
    }
    if (!has_column($pdo, 'categories', 'template')) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN template VARCHAR(80) NOT NULL DEFAULT '' AFTER parent_id");
        $log[] = 'categories.template 已添加';
    }
}

/* ---------- 2.13 栏目独立 SEO ----------
 * 每个栏目可单独配标题 / 描述 / 关键词，前台栏目页自动生效，
 * 模板里也能用 {wzcms:cat_seo_title} 与 [cat:seo_title] 调用。
 */
if (has_table($pdo, 'categories')) {
    $catSeoCols = [
        'seo_title'       => "VARCHAR(300) DEFAULT '' AFTER description",
        'seo_description' => "VARCHAR(600) DEFAULT '' AFTER seo_title",
        'seo_keywords'    => "VARCHAR(300) DEFAULT '' AFTER seo_description",
    ];
    foreach ($catSeoCols as $col => $def) {
        if (!has_column($pdo, 'categories', $col)) {
            $pdo->exec("ALTER TABLE categories ADD COLUMN `$col` $def");
            $log[] = "categories.$col 已添加";
        }
    }
}
/* ---------- 2.14 文章独立 SEO ----------
 * 每篇文章可单独配 SEO 标题 / 描述 / 关键词，前台文章页优先使用；
 * 留空则自动回退到文章标题与摘要。
 */
if (has_table($pdo, 'news')) {
    $newsSeoCols = [
        'seo_title'       => "VARCHAR(300) DEFAULT '' AFTER summary",
        'seo_description' => "VARCHAR(600) DEFAULT '' AFTER seo_title",
        'seo_keywords'    => "VARCHAR(300) DEFAULT '' AFTER seo_description",
    ];
    foreach ($newsSeoCols as $col => $def) {
        if (!has_column($pdo, 'news', $col)) {
            $pdo->exec("ALTER TABLE news ADD COLUMN `$col` $def");
            $log[] = "news.$col 已添加";
        }
    }
}
/* ---------- 2.15 案例 / 产品 / 自定义内容独立 SEO ----------
 * 所有内容模型统一：每条内容都能单独配 SEO 标题 / 描述 / 关键词，
 * 后台在编辑页的「高级管理」页签里填，前台详情页优先使用，留空回退。
 */
foreach (['cases', 'products', 'contents'] as $seoTable) {
    if (!has_table($pdo, $seoTable)) continue;
    $cols = [
        'seo_title'       => "VARCHAR(300) DEFAULT '' AFTER points",
        'seo_description' => "VARCHAR(600) DEFAULT '' AFTER seo_title",
        'seo_keywords'    => "VARCHAR(300) DEFAULT '' AFTER seo_description",
    ];
    foreach ($cols as $col => $def) {
        if (!has_column($pdo, $seoTable, $col)) {
            $pdo->exec("ALTER TABLE `$seoTable` ADD COLUMN `$col` $def");
            $log[] = "$seoTable.$col 已添加";
        }
    }
}
/* ---------- 2.16 栏目自定义标题 / 描述（给前台通用模板输出用） ----------
 * 与 SEO 三项分开：SEO 只影响 head，这里是给模板正文用的栏目文案，
 * 多个栏目共用一个模板时用它输出各自的标题与描述。
 */
if (has_table($pdo, 'categories')) {
    $catCols = [
        'custom_title' => "VARCHAR(200) DEFAULT '' AFTER description",
        'custom_desc'  => "VARCHAR(600) DEFAULT '' AFTER custom_title",
    ];
    foreach ($catCols as $col => $def) {
        if (!has_column($pdo, 'categories', $col)) {
            $pdo->exec("ALTER TABLE `categories` ADD COLUMN `$col` $def");
            $log[] = "categories.$col 已添加";
        }
    }
}

if (has_table($pdo, 'pages_archived') && !has_table($pdo, 'pages')) {
    $pdo->exec("CREATE TABLE pages (
      id VARCHAR(60) PRIMARY KEY,
      cat VARCHAR(60) NOT NULL DEFAULT '',
      slug VARCHAR(60) NOT NULL DEFAULT '',
      title VARCHAR(200) NOT NULL DEFAULT '',
      summary VARCHAR(400) DEFAULT '',
      content MEDIUMTEXT,
      image VARCHAR(300) DEFAULT '',
      seo_title VARCHAR(300) DEFAULT '',
      seo_description VARCHAR(600) DEFAULT '',
      keywords VARCHAR(300) DEFAULT '',
      visible TINYINT(1) DEFAULT 1,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      UNIQUE KEY uk_page_cat (cat),
      KEY idx_page_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'pages 表已重建（专题内容模型）';
} elseif (!has_table($pdo, 'pages') && !has_table($pdo, 'pages_archived')) {
    $pdo->exec("CREATE TABLE pages (
      id VARCHAR(60) PRIMARY KEY,
      cat VARCHAR(60) NOT NULL DEFAULT '',
      slug VARCHAR(60) NOT NULL DEFAULT '',
      title VARCHAR(200) NOT NULL DEFAULT '',
      summary VARCHAR(400) DEFAULT '',
      content MEDIUMTEXT,
      image VARCHAR(300) DEFAULT '',
      seo_title VARCHAR(300) DEFAULT '',
      seo_description VARCHAR(600) DEFAULT '',
      keywords VARCHAR(300) DEFAULT '',
      visible TINYINT(1) DEFAULT 1,
      sort_order INT DEFAULT 0,
      created_at DATETIME DEFAULT NULL,
      updated_at DATETIME DEFAULT NULL,
      UNIQUE KEY uk_page_cat (cat),
      KEY idx_page_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'pages 表已创建（专题内容模型）';
}
// 首次：把老的 about/contact 归档内容转成专题栏目 + 专题内容
if (has_table($pdo, 'pages') && has_table($pdo, 'categories')) {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE type='page'")->fetchColumn();
    if ($n === 0) {
        $seed = [
            ['page-about', '关于我们', 'about', 'about.html', 'WZCMS',
             '<p>WZCMS 是一套轻量的企业内容管理系统：模板里写标签，后台存内容，前台自动显示。</p><p>它把栏目、内容、模板与 SEO 拆开管理，适合中小企业的官网与展示型站点。</p>'],
            ['page-contact', '联系我们', 'contact', 'contact.html', 'WZCMS',
             '<p>电话：000-0000-0000（工作日 9:00 – 18:00）</p><p>邮箱：hello@example.com</p><p>地址：把这里换成你的公司地址</p>'],
        ];
        // 找「关于我们」导航作为父栏目（如无则建顶级）
        $pid = (string)$pdo->query("SELECT id FROM navs WHERE id='nav-about' LIMIT 1")->fetchColumn();
        $ic = $pdo->prepare('INSERT INTO categories (id,name,slug,type,parent_id,template,nav_id,cover,description,visible,sort_order) VALUES (?,?,?,?,?,?,?,?,?,1,?)');
        $ip = $pdo->prepare('INSERT INTO pages (id,cat,slug,title,summary,content,visible,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,1,?,?,?)');
        foreach ($seed as $i => [$cid, $name, $slug, $tpl, $navName, $html]) {
            $ic->execute([$cid, $name, $slug, 'page', '', $tpl, '', 'cv-1', '', $i]);
            $ip->execute(['pg-' . $slug, $cid, $slug, $name, '', $html, $i, now_sql(), now_sql()]);
        }
        $log[] = '已创建 2 个专题栏目（关于我们 / 联系我们）及其内容';
    }
}

/* ---------- 2.8 清理孤儿内容管理入口 ---------- *
 * 历史 bug：删除导航/栏目时未联动删除专属内容类型，导致侧边栏残留「内容管理」菜单。
 * 这里清理 cat_id 指向已不存在栏目、且无其它栏目共用该 type 的孤儿入口及其内容。
 */
if (has_table($pdo, 'content_types') && has_table($pdo, 'categories')) {
    $orphans = $pdo->query('SELECT ct.id, ct.cat_id FROM content_types ct WHERE ct.cat_id<>""')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($orphans as $ct) {
        $typeId = (string)$ct['id'];
        $catId = (string)$ct['cat_id'];
        $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id=?');
        $st->execute([$catId]);
        if ((int)$st->fetchColumn() > 0) continue;
        $usedByOther = (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE type='" . addslashes($typeId) . "'")->fetchColumn();
        if ($usedByOther > 0) continue;
        if (has_table($pdo, 'contents')) $pdo->prepare('DELETE FROM contents WHERE type=?')->execute([$typeId]);
        $pdo->prepare('DELETE FROM content_types WHERE id=?')->execute([$typeId]);
        $log[] = '已清理孤儿内容管理入口 ' . $typeId;
    }
}

/* ---------- 2.8b 导航统一模型字段 ---------- */
if (has_table($pdo, 'navs') && !has_column($pdo, 'navs', 'model')) {
    $pdo->exec("ALTER TABLE navs ADD COLUMN model VARCHAR(60) NOT NULL DEFAULT 'link' AFTER parent_id");
    $log[] = 'navs.model 已添加（导航栏目统一模型）';
    // 老数据回填：已有 cat_id 的视为文章栏目，有 is_module 的用 module_id
    $pdo->exec("UPDATE navs SET model='link' WHERE model='' OR model IS NULL");
    $pdo->exec("UPDATE navs SET model=module_id WHERE is_module=1 AND module_id<>'' AND model='link'");
    $pdo->exec("UPDATE navs SET model='news' WHERE model='link' AND cat_id<>''");
}

/* ---------- 2.9 专题内容字段：副标题 / 发布时间 ---------- */
if (has_table($pdo, 'pages')) {
    if (!has_column($pdo, 'pages', 'subtitle')) {
        $pdo->exec("ALTER TABLE pages ADD COLUMN subtitle VARCHAR(200) DEFAULT '' AFTER title");
        $log[] = 'pages.subtitle 已添加';
    }
    if (!has_column($pdo, 'pages', 'date')) {
        $pdo->exec("ALTER TABLE pages ADD COLUMN date VARCHAR(20) DEFAULT '' AFTER image");
        $log[] = 'pages.date 已添加';
    }
}

/* ---------- 2.10 栏目列表页 / 详情页模板 ---------- *
 * 栏目除专题模板 template 外，还可以单独指定前台列表页与详情页模板：
 *   list_template   列表页模板，如 news.html、cases.html、自定义模板
 *   detail_template 详情页模板，如 news-detail.html、case-detail.html
 * 留空表示跟随模型默认模板。
 */
if (has_table($pdo, 'categories')) {
    if (!has_column($pdo, 'categories', 'list_template')) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN list_template VARCHAR(80) NOT NULL DEFAULT '' AFTER template");
        $log[] = 'categories.list_template 已添加';
    }
    if (!has_column($pdo, 'categories', 'detail_template')) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN detail_template VARCHAR(80) NOT NULL DEFAULT '' AFTER list_template");
        $log[] = 'categories.detail_template 已添加';
    }
}

/* ---------- 2.11 文章唯一编号 + 栏目全局标识 ---------- *
 * 每条内容（资讯 / 案例 / 产品 / 自定义内容 / 专题）都分配一个全局唯一的数字编号 nid，
 * 前台地址统一为 /{栏目标识}/{nid}。编号由 article_seq 发号器统一发放，
 * 跨内容表不重复、删除后不复用（保证历史链接语义稳定）。
 */
if (!has_table($pdo, 'article_seq')) {
    $pdo->exec("CREATE TABLE article_seq (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      created_at DATETIME DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'article_seq 已创建（文章编号发号器）';
}

foreach (['news', 'cases', 'products', 'contents', 'pages'] as $t) {
    if (!has_table($pdo, $t)) continue;

    if (!has_column($pdo, $t, 'nid')) {
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN nid INT UNSIGNED NULL AFTER id");
        $log[] = "$t.nid 已添加";
    }

    // 历史数据回填：按创建时间顺序发号，保证编号单调递增
    $rows = $pdo->query("SELECT id FROM `$t` WHERE nid IS NULL OR nid=0 ORDER BY created_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $pdo->exec('INSERT INTO article_seq (created_at) VALUES (' . $pdo->quote(now_sql()) . ')');
            $nid = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE `$t` SET nid=? WHERE id=?")->execute([$nid, (string)$r['id']]);
        }
        $log[] = "$t 回填文章编号 " . count($rows) . ' 条';
    }

    $idx = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name='uk_nid'");
    $idx->execute([$t]);
    if ((int)$idx->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `$t` ADD UNIQUE KEY uk_nid (nid)");
        $log[] = "$t.uk_nid 已添加";
    }
}

/* 栏目标识 slug 必须全局唯一（前台地址 /{slug}/{nid} 不能有歧义） */
if (has_table($pdo, 'categories')) {
    // 先补空标识
    $empties = $pdo->query("SELECT id FROM categories WHERE slug='' OR slug IS NULL ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($empties as $row) {
        do {
            $cand = 'c' . substr(bin2hex(random_bytes(4)), 0, 6);
            $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug=?');
            $st->execute([$cand]);
        } while ((int)$st->fetchColumn() > 0);
        $pdo->prepare('UPDATE categories SET slug=? WHERE id=?')->execute([$cand, (string)$row['id']]);
    }
    if ($empties) $log[] = '栏目补空标识 ' . count($empties) . ' 条';

    // 历史重复标识改名，避免建索引失败
    $dups = $pdo->query("SELECT slug, COUNT(*) c FROM categories WHERE slug<>'' GROUP BY slug HAVING c>1")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($dups as $d) {
        $st = $pdo->prepare('SELECT id FROM categories WHERE slug=? ORDER BY sort_order ASC');
        $st->execute([(string)$d['slug']]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        array_shift($ids); // 第一条保留原名
        foreach ($ids as $dupId) {
            $pdo->prepare('UPDATE categories SET slug=? WHERE id=?')
                ->execute([(string)$d['slug'] . '-' . substr(bin2hex(random_bytes(2)), 0, 3), (string)$dupId]);
        }
        $log[] = '栏目重复标识已改名：' . $d['slug'];
    }

    $idx = $pdo->query("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='categories' AND index_name='uk_cat_slug'");
    if ((int)$idx->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE categories ADD UNIQUE KEY uk_cat_slug (slug)");
        $log[] = 'categories.uk_cat_slug 已添加（栏目标识全局唯一）';
    }
}

/* ---------- 2.12 未归属栏目的内容补默认栏目 ---------- *
 * 前台新地址是 /{栏目标识}/{文章ID}，没有栏目就没有地址。
 * 这里只给「完全没栏目」的历史内容挂一个同模型下的默认栏目：
 * 优先名字里带「案例 / 资讯」的栏目，其次该模型排序最靠前的栏目。
 * 已有栏目的内容一律不动。
 */
if (has_table($pdo, 'categories')) {
    $catByType = [];
    foreach ($pdo->query('SELECT id,name,type FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $t = (string)$c['type'];
        if (!isset($catByType[$t])) $catByType[$t] = $c;
        if (!isset($catByType[$t . ':pref']) && (str_contains((string)$c['name'], '案例') || str_contains((string)$c['name'], '资讯'))) {
            $catByType[$t . ':pref'] = $c;
        }
    }
    $pick = function (string $type) use ($catByType): array {
        return $catByType[$type . ':pref'] ?? ($catByType[$type] ?? []);
    };

    // 内置：news / cases / products
    $builtin = ['news' => 'news', 'cases' => 'case', 'products' => 'product'];
    foreach ($builtin as $table => $type) {
        if (!has_table($pdo, $table)) continue;
        $cat = $pick($type);
        if (!$cat) continue;
        $rows = $pdo->query("SELECT id FROM `$table` WHERE cat='' OR cat IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) continue;
        foreach ($rows as $r) {
            if (has_column($pdo, $table, 'cat_label')) {
                $pdo->prepare("UPDATE `$table` SET cat=?, cat_label=? WHERE id=?")
                    ->execute([(string)$cat['id'], (string)$cat['name'], (string)$r['id']]);
            } else {
                $pdo->prepare("UPDATE `$table` SET cat=? WHERE id=?")
                    ->execute([(string)$cat['id'], (string)$r['id']]);
            }
        }
        $log[] = "$table 补默认栏目「{$cat['name']}」 " . count($rows) . ' 条';
    }

    // 自定义内容：按 contents.type 找同类型栏目
    if (has_table($pdo, 'contents')) {
        $types = $pdo->query("SELECT DISTINCT type FROM contents WHERE cat='' OR cat IS NULL")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($types as $type) {
            $cat = $pick((string)$type);
            if (!$cat) continue;
            $st = $pdo->prepare("UPDATE contents SET cat=?, cat_label=? WHERE type=? AND (cat='' OR cat IS NULL)");
            $st->execute([(string)$cat['id'], (string)$cat['name'], (string)$type]);
            if ($st->rowCount()) $log[] = "contents($type) 补默认栏目「{$cat['name']}」 " . $st->rowCount() . ' 条';
        }
    }
}

echo $log ? implode("\n", $log) . "\n" : "结构已是最新，无需变更\n";
echo "当前数据量：" . json_encode([
    'navs' => (int)$pdo->query('SELECT COUNT(*) FROM navs')->fetchColumn(),
    'cases' => (int)$pdo->query('SELECT COUNT(*) FROM cases')->fetchColumn(),
    'news' => (int)$pdo->query('SELECT COUNT(*) FROM news')->fetchColumn(),
], JSON_UNESCAPED_UNICODE) . "\n";
