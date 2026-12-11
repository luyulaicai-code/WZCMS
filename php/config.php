<?php
/**
 * 数据库配置
 *
 * 优先级：环境变量 > 这里的默认值。
 *   DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASS
 *
 * 安全提醒：仓库里**不保存任何可用口令**。
 *   - DB_PASS 默认为空，必须由你自己填写（或用环境变量注入）
 *   - 环境变量示例（推荐，密码不进代码库）：
 *       export DB_NAME=wzcms DB_USER=wzcms DB_PASS='你的数据库密码'
 */
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'wzcms');
define('DB_USER', getenv('DB_USER') ?: 'wzcms');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('SESSION_TTL', 8 * 3600);      // 会话有效期 8 小时
define('BODY_LIMIT', 512 * 1024);     // 普通请求体上限
define('UPLOAD_LIMIT', 8 * 1024 * 1024);
define('MAX_IMAGE', 4 * 1024 * 1024);
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');

// 公开询盘限流：同一 IP 在窗口期内最多提交次数（防止刷单与邮件轰炸）
define('INQUIRY_MAX', (int)(getenv('INQUIRY_MAX') ?: 5));
define('INQUIRY_WINDOW', 600);        // 秒

// SMTP 证书校验。默认关闭以兼容没有 CA 证书包的 Windows 环境；
// 生产环境建议配置 php.ini 的 openssl.cafile，然后把 SMTP_VERIFY_PEER 设为 1。
define('SMTP_VERIFY_PEER', filter_var(getenv('SMTP_VERIFY_PEER') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('SMTP_CAFILE', (string)(getenv('SMTP_CAFILE') ?: ''));

function db_connect(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
