<?php
declare(strict_types=1);

// 檔案下載處理器 - 解決 Safari 兼容性問題
$file = $_GET['file'] ?? '';
$name = $_GET['name'] ?? '';

if (!$file || !$name) {
    http_response_code(400);
    exit('Invalid parameters');
}

// 安全檢查：確保檔案在 uploads 目錄內
$basePath = __DIR__ . '/data/uploads/';
$filePath = $basePath . basename($file);

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    exit('File not found');
}

// 根據副檔名設定正確的 MIME 類型
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$mimeTypes = [
    'pdf' => 'application/pdf',
    'zip' => 'application/zip',
    'rar' => 'application/x-rar-compressed',
    '7z' => 'application/x-7z-compressed',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'txt' => 'text/plain',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp'
];

$mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';

// 設定下載標頭
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . addslashes($name) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: must-revalidate');
header('Pragma: public');

// 輸出檔案內容
readfile($filePath);
exit;
?>