<?php
declare(strict_types=1);

// PDF 檢視器處理器 - 解決 Safari PDF 預覽問題
$file = $_GET['file'] ?? '';

if (!$file) {
    http_response_code(400);
    exit('Invalid file parameter');
}

// 安全檢查：確保檔案在 uploads 目錄內
$basePath = __DIR__ . '/data/uploads/';
$fileName = basename($file);
$filePath = $basePath . $fileName;

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    exit('PDF file not found');
}

// 檢查是否為 PDF 檔案
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if ($ext !== 'pdf') {
    http_response_code(400);
    exit('Not a PDF file');
}

// 設定正確的 PDF MIME 類型
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . addslashes($fileName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: public, max-age=3600');
header('Accept-Ranges: bytes');

// 輸出 PDF 內容
readfile($filePath);
exit;
?>