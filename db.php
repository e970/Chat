<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Taipei'); // UTC+8
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_PATH = __DIR__ . '/data/guestbook.sqlite';
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}
$pdo = new PDO('sqlite:' . $DB_PATH);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room INTEGER NOT NULL DEFAULT 1,
    name TEXT NOT NULL,
    content TEXT,
    image TEXT,
    created_at TEXT NOT NULL,
    ip TEXT,
    ua TEXT,
    parent_id INTEGER DEFAULT NULL,
    FOREIGN KEY (parent_id) REFERENCES messages(id)
);
");

// 檢查是否需要添加 parent_id 字段（向後兼容）
try {
    $result = $pdo->query("PRAGMA table_info(messages)");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    $hasParentId = false;
    
    foreach ($columns as $column) {
        if ($column['name'] === 'parent_id') {
            $hasParentId = true;
            break;
        }
    }
    
    if (!$hasParentId) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN parent_id INTEGER DEFAULT NULL");
    }
} catch (Exception $e) {
    // 如果出錯，可能是因為表格還不存在，這沒關係
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tk = $_POST['csrf'] ?? '';
        if (!$tk || !hash_equals($_SESSION['csrf'] ?? '', $tk)) {
            http_response_code(400); exit('CSRF 驗證失敗');
        }
    }
}
