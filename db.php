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
    file TEXT DEFAULT NULL,
    FOREIGN KEY (parent_id) REFERENCES messages(id)
);
");

// 檢查並添加新欄位（為現有數據庫提供向後兼容性）
try {
    $pdo->query("SELECT parent_id FROM messages LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE messages ADD COLUMN parent_id INTEGER DEFAULT NULL");
}

try {
    $pdo->query("SELECT file FROM messages LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE messages ADD COLUMN file TEXT DEFAULT NULL");
}

try {
    $pdo->query("SELECT updated_at FROM messages LIMIT 1");
} catch (PDOException $e) {
    $pdo->exec("ALTER TABLE messages ADD COLUMN updated_at TEXT DEFAULT NULL");
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function autolink(string $text): string {
    $pattern = '/(?<!href=")(?<!src=")(https?:\/\/[^\s<>"\']+)/i';
    return preg_replace($pattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary">$1</a>', $text);
}

function getFileIcon(string $filename): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    switch ($ext) {
        case 'pdf':
            return '📄';
        case 'zip':
        case 'rar':
        case '7z':
            return '📦';
        case 'doc':
        case 'docx':
            return '📝';
        case 'xls':
        case 'xlsx':
            return '📊';
        case 'ppt':
        case 'pptx':
            return '📋';
        case 'txt':
            return '📃';
        default:
            return '📁';
    }
}

function formatFileSize(int $bytes): string {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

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
