<?php
/**
 * 网站文件完整性校验（防篡改 / 防挂马）
 *
 * 用法（命令行）：
 *   php php/tools/integrity.php init    生成基线（首次部署或确认改动后执行）
 *   php php/tools/integrity.php check   比对当前文件与基线（默认）
 *   php php/tools/integrity.php list    列出纳入校验的文件
 *
 * 判定：新增、被修改、消失 三类，任一出现即认为站点文件被改动过。
 * 退出码：0 = 与基线一致；1 = 发现变更；2 = 执行错误（如基线不存在）。
 *
 * 建议：上线后执行一次 init 建立基线，之后定期 check。
 * 若被入侵，攻击者通常会新增/修改 php、js、html 文件，check 会立刻暴露。
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {            // 仅允许命令行执行
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__, 2);                       // 站点根目录
$baselineFile = $root . '/backup/integrity-baseline.json';

// 纳入校验的文件类型（代码与页面为主，图片一并纳入以便发现被替换）
$exts = ['html', 'php', 'js', 'css', 'xml', 'txt', 'json', 'htaccess', 'htpasswd',
         'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'woff2', 'woff'];

// 不参与校验的目录（用户内容、备份、日志、依赖）
$skipDirs = ['uploads', 'backup', 'deploy', '_backup_pages', '_待删除', '.workbuddy', '.git', 'logs', 'node_modules'];

$mode = $argv[1] ?? 'check';
if (!in_array($mode, ['init', 'check', 'list'], true)) {
    fwrite(STDERR, "用法: php integrity.php [init|check|list]\n");
    exit(2);
}

/* ---------------- 收集文件 -> [相对路径 => sha256] ---------------- */
function scan_files(string $root, array $exts, array $skipDirs): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $path => $info) {
        $rel = str_replace('\\', '/', substr($path, strlen($root) + 1));
        $top = explode('/', $rel)[0];
        // uploads 目录默认跳过（用户图片会正常增加），但其中的 .htaccess 是安全策略文件，必须纳入校验
        if ($rel === 'uploads/.htaccess') {
            $h = @hash_file('sha256', $path);
            if ($h !== false) $out[$rel] = $h;
            continue;
        }
        if (in_array($top, $skipDirs, true)) continue;
        if ($info->isDir()) continue;
        if ($info->isLink()) continue;
        $name = $info->getFilename();
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === '' && $name[0] === '.') $ext = strtolower(ltrim($name, '.'));
        if (!in_array($ext, $exts, true)) continue;
        $hash = @hash_file('sha256', $path);
        if ($hash === false) continue;
        $out[$rel] = $hash;
    }
    ksort($out);
    return $out;
}

function load_baseline(string $file): ?array
{
    if (!is_file($file)) return null;
    $d = json_decode((string)file_get_contents($file), true);
    return is_array($d) && isset($d['files']) && is_array($d['files']) ? $d : null;
}

$current = scan_files($root, $exts, $skipDirs);

if ($mode === 'list') {
    echo "纳入校验的文件（" . count($current) . " 个）：\n";
    foreach (array_keys($current) as $f) echo '  ' . $f . "\n";
    exit(0);
}

if ($mode === 'init') {
    $dir = dirname($baselineFile);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $data = [
        'createdAt' => date('Y-m-d H:i:s'),
        'host'      => php_uname('n'),
        'count'     => count($current),
        'files'     => $current,
    ];
    file_put_contents($baselineFile, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "基线已生成：{$baselineFile}\n";
    echo "文件数：" . count($current) . "\n";
    echo "请把 backup/integrity-baseline.json 一并纳入备份，它是判断是否被篡改的依据。\n";
    exit(0);
}

/* ---------------- check ---------------- */
$base = load_baseline($baselineFile);
if ($base === null) {
    fwrite(STDERR, "未找到基线：{$baselineFile}\n请先执行：php php/tools/integrity.php init\n");
    exit(2);
}

$old = $base['files'];
$added = array_diff_key($current, $old);
$removed = array_diff_key($old, $current);
$modified = [];
foreach ($current as $f => $h) {
    if (isset($old[$f]) && $old[$f] !== $h) $modified[$f] = true;
}

$total = count($added) + count($removed) + count($modified);
echo "基线时间：" . ($base['createdAt'] ?? '未知') . "   基线文件数：" . count($old) . "   当前文件数：" . count($current) . "\n";

if ($total === 0) {
    echo "✓ 校验通过：代码与页面文件与基线完全一致，未发现被篡改。\n";
    exit(0);
}

echo "⚠ 发现 {$total} 处文件变化：\n";
function dump_list(string $title, array $items, int $max = 60): void
{
    if (!$items) return;
    echo "\n【{$title}】共 " . count($items) . " 个\n";
    $i = 0;
    foreach ($items as $f) {
        echo '  ' . $f . "\n";
        if (++$i >= $max) { echo "  …（其余 " . (count($items) - $max) . " 项省略）\n"; break; }
    }
}
dump_list('被修改（重点排查）', array_keys($modified));
dump_list('新增（可能被放入木马）', array_keys($added));
dump_list('消失（可能被删除）', array_keys($removed));

echo "\n处置建议：\n";
echo "  1. 先确认这些改动是否是你自己或维护方做的；\n";
echo "  2. 非本人改动：立即备份现场（保留证据），检查 uploads/ 与后台账号，修改所有密码；\n";
echo "  3. 确认安全后，用 php php/tools/integrity.php init 重新建立基线。\n";
exit(1);
