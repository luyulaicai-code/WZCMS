<?php
/**
 * 修改后台管理员口令
 *
 * 用法：
 *   php php/tools/set_admin_password.php 你的新口令
 *   php php/tools/set_admin_password.php "带 空格的 口令"
 *
 * 说明：
 *   - 口令只写入数据库，不落盘到任何文件；
 *   - 请在部署目录执行，或先 cd 到项目根目录；
 *   - 数据库连接读取 php/config.php（或同名环境变量）。
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);
$pass = $argv[1] ?? '';
if ($pass === '' && $argc > 2) {
    $pass = implode(' ', array_slice($argv, 1));
}
if ($pass === '') {
    fwrite(STDERR, "用法：php php/tools/set_admin_password.php 你的新口令\n");
    exit(1);
}
if (strlen($pass) < 8) {
    fwrite(STDERR, "口令至少 8 位。\n");
    exit(1);
}

require_once $root . '/php/config.php';

try {
    $pdo = db_connect();
    $row = $pdo->query('SELECT id, username FROM admin ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        fwrite(STDERR, "admin 表里没有账号，请先导入 database.sql。\n");
        exit(1);
    }
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $st = $pdo->prepare('UPDATE admin SET password_hash=?, updated_at=NOW() WHERE id=?');
    $st->execute([$hash, (int)$row['id']]);
    echo "已更新账号「{$row['username']}」的口令。\n";
    echo "提示：数据库连接用的是 php/config.php 里的 DB_* 配置。\n";
} catch (Throwable $e) {
    fwrite(STDERR, '修改失败：' . $e->getMessage() . "\n");
    exit(1);
}
