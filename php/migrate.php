<?php
/**
 * 数据迁移：把原 Node 版 server/data/db.json 导入 MySQL。
 * 用法：php php/migrate.php [path/to/db.json]
 * 可重复执行（先清空相关表再导入），不会改动源 JSON 文件。
 */
require __DIR__ . '/config.php';

// 安全守卫：本脚本会清空并重建数据表，只允许命令行执行。
// 即使服务器漏配了目录禁访规则，通过浏览器访问也只会得到 404。
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$jsonPath = $argv[1] ?? dirname(__DIR__) . '/server/data/db.json';
if (!is_file($jsonPath)) {
    fwrite(STDERR, "找不到数据文件：$jsonPath\n");
    exit(1);
}
$db = json_decode(file_get_contents($jsonPath), true);
if (!is_array($db)) {
    fwrite(STDERR, "数据文件解析失败\n");
    exit(1);
}

$pdo = db_connect();
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
foreach (['sessions', 'login_attempts', 'admin', 'settings', 'cases', 'news', 'inquiries', 'categories'] as $t) {
    $pdo->exec("DELETE FROM `$t`");
}
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

function j($v) { return $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function d($v) {
    if (!$v) return null;
    $ts = strtotime($v);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}
function ins($table, $row) {
    global $pdo;
    $cols = array_keys($row);
    $sql = "INSERT INTO `$table` (" . implode(',', array_map(fn($c) => "`$c`", $cols)) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")";
    $pdo->prepare($sql)->execute(array_values($row));
}

// admin
if (!empty($db['admin'])) {
    ins('admin', [
        'id' => 1,
        'username' => $db['admin']['username'] ?? 'admin',
        'name' => $db['admin']['name'] ?? '管理员',
        'password_hash' => $db['admin']['passwordHash'] ?? '',
        'updated_at' => d($db['admin']['updatedAt'] ?? null),
    ]);
}
// settings
if (!empty($db['settings'])) {
    $s = $db['settings'];
    ins('settings', [
        'id' => 1,
        'site_name' => $s['siteName'] ?? '',
        'company' => $s['company'] ?? '',
        'phone' => $s['phone'] ?? '',
        'phone_display' => $s['phoneDisplay'] ?? '',
        'email' => $s['email'] ?? '',
        'address' => $s['address'] ?? '',
        'icp' => $s['icp'] ?? '',
        'hours' => $s['hours'] ?? '',
        'wechat' => $s['wechat'] ?? '',
        'logo' => $s['logo'] ?? '',
        'seo_title' => $s['seoTitle'] ?? '',
        'seo_description' => $s['seoDescription'] ?? '',
        'mail' => isset($s['mail']) ? j($s['mail']) : null,
    ]);
}
// cases
foreach ($db['cases'] ?? [] as $c) {
    ins('cases', [
        'id' => $c['id'], 'title' => $c['title'] ?? '', 'mono' => $c['mono'] ?? '',
        'cover' => $c['cover'] ?? 'cv-1', 'image' => $c['image'] ?? '',
        'tag' => $c['tag'] ?? '', 'type' => $c['type'] ?? '', 'date' => $c['date'] ?? '',
        'summary' => $c['summary'] ?? '', 'intro' => $c['intro'] ?? '',
        'body' => j($c['body'] ?? []), 'body_html' => $c['bodyHtml'] ?? '',
        'points' => j($c['points'] ?? []), 'tags' => j($c['tags'] ?? []),
        'published' => !empty($c['published']) ? 1 : 0, 'featured' => !empty($c['featured']) ? 1 : 0,
        'sort_order' => $c['order'] ?? 0, 'created_at' => d($c['createdAt'] ?? null), 'updated_at' => d($c['updatedAt'] ?? null),
    ]);
}
// news
foreach ($db['news'] ?? [] as $n) {
    ins('news', [
        'id' => $n['id'], 'title' => $n['title'] ?? '', 'mono' => $n['mono'] ?? '',
        'image' => $n['image'] ?? '', 'cat' => $n['cat'] ?? '', 'cat_label' => $n['catLabel'] ?? '',
        'date' => $n['date'] ?? '', 'summary' => $n['summary'] ?? '', 'intro' => $n['intro'] ?? '',
        'body' => j($n['body'] ?? []), 'body_html' => $n['bodyHtml'] ?? '',
        'points' => j($n['points'] ?? []),
        'published' => !empty($n['published']) ? 1 : 0,
        'sort_order' => $n['order'] ?? 0, 'created_at' => d($n['createdAt'] ?? null), 'updated_at' => d($n['updatedAt'] ?? null),
    ]);
}
// inquiries
foreach ($db['inquiries'] ?? [] as $q) {
    ins('inquiries', [
        'id' => $q['id'], 'name' => $q['name'] ?? '', 'phone' => $q['phone'] ?? '',
        'type' => $q['type'] ?? '', 'budget' => $q['budget'] ?? '', 'message' => $q['message'] ?? '',
        'status' => $q['status'] ?? 'new', 'source' => $q['source'] ?? '',
        'created_at' => d($q['createdAt'] ?? null), 'updated_at' => d($q['updatedAt'] ?? null),
    ]);
}
// categories
foreach ($db['categories'] ?? [] as $c) {
    ins('categories', [
        'id' => $c['id'], 'name' => $c['name'] ?? '', 'slug' => $c['slug'] ?? '',
        'type' => $c['type'] ?? 'news', 'cover' => $c['cover'] ?? 'cv-1',
        'description' => $c['description'] ?? '', 'visible' => isset($c['visible']) && !$c['visible'] ? 0 : 1,
        'sort_order' => $c['order'] ?? 0,
    ]);
}
$counts = [];
foreach (['admin', 'settings', 'cases', 'news', 'inquiries', 'categories'] as $t) {
    $counts[$t] = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
}
echo "迁移完成：" . json_encode($counts, JSON_UNESCAPED_UNICODE) . "\n";
